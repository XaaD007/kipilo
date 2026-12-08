<?php
declare(strict_types=1);

namespace Kipilo\Module\Membres;

use Kipilo\Core\Audit;
use Kipilo\Core\Database;
use Kipilo\Core\Validation;

/**
 * Règles métier des membres et du registre (CSA art. 9:3) :
 * - registre : nom, prénom, domicile (personne morale : dénomination, forme légale, siège) ;
 * - admissions, démissions, exclusions inscrites (date d'inscription au registre conservée) ;
 * - pas de suppression : une sortie est enregistrée, l'historique est conservé.
 */
final class Membres
{
    public const MOTIFS_SORTIE = ['demission', 'exclusion', 'deces', 'demission_reputee', 'autre'];

    public static function creerCategoriesParDefaut(int $asblId): void
    {
        Depot::creerCategorie($asblId, 'Membre effectif', true);
        Depot::creerCategorie($asblId, 'Membre adhérent', false);
    }

    /** @return array{0: array, 1: array<string,string>} */
    public static function validerPersonne(array $in): array
    {
        $e = [];
        $type = ($in['type'] ?? 'physique') === 'morale' ? 'morale' : 'physique';
        $p = [
            'type'           => $type,
            'nom'            => Validation::texte($in['nom'] ?? '', 100),
            'prenom'         => Validation::texte($in['prenom'] ?? '', 100),
            'denomination'   => Validation::texte($in['denomination'] ?? '', 200),
            'forme_legale'   => Validation::texte($in['forme_legale'] ?? '', 50),
            'rue'            => Validation::texte($in['rue'] ?? '', 200),
            'code_postal'    => Validation::texte($in['code_postal'] ?? '', 10),
            'localite'       => Validation::texte($in['localite'] ?? '', 100),
            'pays'           => strtoupper(Validation::texte($in['pays'] ?? '', 2) ?? 'BE'),
            'email'          => null,
            'telephone'      => Validation::texte($in['telephone'] ?? '', 30),
            'date_naissance' => null,
            'notes'          => Validation::texte($in['notes'] ?? '', 2000),
        ];
        if ($type === 'physique') {
            $p['denomination'] = $p['forme_legale'] = null;
            if ($p['nom'] === null) {
                $e['nom'] = t('champ.obligatoire');
            }
            if ($p['prenom'] === null) {
                $e['prenom'] = t('champ.obligatoire');
            }
        } else {
            $p['nom'] = $p['prenom'] = null;
            if ($p['denomination'] === null) {
                $e['denomination'] = t('champ.obligatoire');
            }
        }
        if (!preg_match('/^[A-Z]{2}$/', $p['pays'])) {
            $e['pays'] = t('membres.erreur.pays');
        }
        if ($p['code_postal'] !== null && $p['pays'] === 'BE' && !preg_match('/^\d{4}$/', $p['code_postal'])) {
            $e['code_postal'] = t('asbl.erreur.code_postal');
        }
        $email = trim((string) ($in['email'] ?? ''));
        if ($email !== '') {
            $p['email'] = Validation::email($email);
            if ($p['email'] === null) {
                $e['email'] = t('champ.email_invalide');
            }
        }
        $naissance = trim((string) ($in['date_naissance'] ?? ''));
        if ($naissance !== '' && $type === 'physique') {
            $p['date_naissance'] = Validation::date($naissance);
            if ($p['date_naissance'] === null || $p['date_naissance'] > date('Y-m-d')) {
                $e['date_naissance'] = t('champ.date_invalide');
            }
        }
        return [$p, $e];
    }

    /** @return array{0: ?int, 1: ?string, 2: array} [categorie_id, date_admission, erreurs] */
    private static function validerAdhesion(int $asblId, array $in, int $categorieActuelle = 0): array
    {
        $e = [];
        $cat = Depot::categorie($asblId, (int) ($in['categorie_id'] ?? 0));
        // Une catégorie désactivée reste acceptée pour un membre qui y est déjà.
        if ($cat === null || ((int) $cat['actif'] !== 1 && (int) $cat['id'] !== $categorieActuelle)) {
            $e['categorie_id'] = t('champ.obligatoire');
        }
        $date = Validation::date((string) ($in['date_admission'] ?? ''));
        if ($date === null || $date > date('Y-m-d')) {
            $e['date_admission'] = t('membres.erreur.date_admission');
        }
        return [$cat ? (int) $cat['id'] : null, $date, $e];
    }

    /** @return array{0: ?int, 1: array<string,string>} [id du membre, erreurs] */
    public static function creer(int $asblId, array $in): array
    {
        [$p, $e1] = self::validerPersonne($in);
        [$categorieId, $date, $e2] = self::validerAdhesion($asblId, $in);
        $erreurs = $e1 + $e2;
        if ($erreurs !== []) {
            return [null, $erreurs];
        }
        $id = Database::transaction(static function () use ($asblId, $p, $categorieId, $date): int {
            $personneId = Depot::creerPersonne($asblId, $p);
            return Depot::creerMembre($asblId, $personneId, (int) $categorieId, (string) $date);
        });
        Audit::journaliser('membres.admission', 'membres', $id, ['nom' => nom_personne($p), 'date' => $date], $asblId);
        return [$id, []];
    }

    /** @return array<string,string> erreurs */
    public static function modifier(int $asblId, int $membreId, array $in): array
    {
        $m = Depot::membre($asblId, $membreId);
        if ($m === null) {
            return ['general' => t('erreur.introuvable')];
        }
        [$p, $e1] = self::validerPersonne($in);
        [$categorieId, $date, $e2] = self::validerAdhesion($asblId, $in + ['categorie_id' => $m['categorie_id']], (int) $m['categorie_id']);
        $erreurs = $e1 + $e2;
        if ($date !== null && $m['date_sortie'] !== null && $date > $m['date_sortie']) {
            $erreurs['date_admission'] = t('membres.erreur.admission_apres_sortie');
        }
        if ($erreurs !== []) {
            return $erreurs;
        }
        Database::transaction(static function () use ($asblId, $m, $membreId, $p, $categorieId, $date): void {
            Depot::modifierPersonne($asblId, (int) $m['personne_id'], $p);
            Depot::modifierAdhesion($asblId, $membreId, (int) $categorieId, (string) $date);
        });

        $changements = [];
        foreach (Depot::CHAMPS_PERSONNE as $c) {
            if ((string) $m[$c] !== (string) $p[$c]) {
                $changements[$c] = ['avant' => $m[$c], 'apres' => $p[$c]];
            }
        }
        if ((int) $m['categorie_id'] !== $categorieId) {
            $changements['categorie_id'] = ['avant' => (int) $m['categorie_id'], 'apres' => $categorieId];
        }
        if ($m['date_admission'] !== $date) {
            $changements['date_admission'] = ['avant' => $m['date_admission'], 'apres' => $date];
        }
        if ($changements !== []) {
            Audit::journaliser('membres.modification', 'membres', $membreId, $changements, $asblId);
        }
        return [];
    }

    /** @return ?string clé d'erreur */
    public static function sortie(int $asblId, int $membreId, string $date, string $motif): ?string
    {
        $m = Depot::membre($asblId, $membreId);
        if ($m === null) {
            return 'erreur.introuvable';
        }
        if ($m['date_sortie'] !== null) {
            return 'membres.erreur.deja_sorti';
        }
        $date = Validation::date($date);
        if ($date === null || $date < $m['date_admission']) {
            return 'membres.erreur.date_sortie';
        }
        if (!in_array($motif, self::MOTIFS_SORTIE, true)) {
            return 'membres.erreur.motif';
        }
        Depot::enregistrerSortie($asblId, $membreId, $date, $motif);
        Audit::journaliser('membres.sortie', 'membres', $membreId, ['date' => $date, 'motif' => $motif], $asblId);
        return null;
    }

    /** Correction d'une sortie enregistrée par erreur. */
    public static function annulerSortie(int $asblId, int $membreId): bool
    {
        $m = Depot::membre($asblId, $membreId);
        if ($m === null || $m['date_sortie'] === null) {
            return false;
        }
        foreach (Depot::adhesionsDe($asblId, (int) $m['personne_id']) as $a) {
            if ((int) $a['id'] !== $membreId && $a['date_sortie'] === null) {
                return false;   // la personne a déjà une nouvelle adhésion
            }
        }
        Depot::enregistrerSortie($asblId, $membreId, null, null);
        Audit::journaliser('membres.sortie_annulee', 'membres', $membreId, ['date' => $m['date_sortie'], 'motif' => $m['motif_sortie']], $asblId);
        return true;
    }

    /** Nouvelle adhésion d'un ancien membre (même fiche personne). @return array{0: ?int, 1: ?string} */
    public static function readhesion(int $asblId, int $ancienMembreId, array $in): array
    {
        $m = Depot::membre($asblId, $ancienMembreId);
        if ($m === null) {
            return [null, 'erreur.introuvable'];
        }
        foreach (Depot::adhesionsDe($asblId, (int) $m['personne_id']) as $a) {
            if ($a['date_sortie'] === null) {
                return [null, 'membres.erreur.deja_membre'];
            }
        }
        [$categorieId, $date, $e] = self::validerAdhesion($asblId, $in);
        if ($e !== []) {
            return [null, 'membres.erreur.readhesion'];
        }
        if ($date <= $m['date_sortie']) {
            return [null, 'membres.erreur.readhesion_date'];
        }
        $id = Depot::creerMembre($asblId, (int) $m['personne_id'], (int) $categorieId, (string) $date);
        Audit::journaliser('membres.admission', 'membres', $id, ['nom' => nom_personne($m), 'date' => $date, 'readhesion' => true], $asblId);
        return [$id, null];
    }

    // ---- Catégories -----------------------------------------------------------------------

    /** @return ?string clé d'erreur */
    public static function enregistrerCategorie(int $asblId, ?int $id, string $libelle, bool $effectif, bool $actif = true): ?string
    {
        $libelle = Validation::texte($libelle, 100);
        if ($libelle === null) {
            return 'champ.obligatoire';
        }
        if (Depot::categorieParLibelle($asblId, $libelle, $id ?? 0) !== null) {
            return 'membres.erreur.categorie_existe';
        }
        if ($id === null) {
            $id = Depot::creerCategorie($asblId, $libelle, $effectif);
            Audit::journaliser('membres.categorie_creee', 'categories_membre', $id, ['libelle' => $libelle, 'effectif' => $effectif], $asblId);
            return null;
        }
        $avant = Depot::categorie($asblId, $id);
        if ($avant === null) {
            return 'erreur.introuvable';
        }
        Depot::modifierCategorie($asblId, $id, $libelle, $effectif, $actif);
        Audit::journaliser('membres.categorie_modifiee', 'categories_membre', $id, [
            'avant' => ['libelle' => $avant['libelle'], 'effectif' => (bool) $avant['membre_effectif'], 'actif' => (bool) $avant['actif']],
            'apres' => ['libelle' => $libelle, 'effectif' => $effectif, 'actif' => $actif],
        ], $asblId);
        return null;
    }
}
