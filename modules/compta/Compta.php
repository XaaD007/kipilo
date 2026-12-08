<?php
declare(strict_types=1);

namespace Kipilo\Module\Compta;

use Kipilo\Core\Audit;
use Kipilo\Core\Database;
use Kipilo\Core\Montant;
use Kipilo\Core\Validation;
use Kipilo\Module\Asbl\Exercices;
use Kipilo\Module\Membres\Depot as MembresDepot;

/**
 * Comptabilité simplifiée (petites ASBL) : journal des recettes et dépenses par compte financier,
 * catégories reliées au plan comptable (codes indicatifs), soldes, clôture d'exercice.
 * Un exercice clôturé ne peut plus être modifié.
 */
final class Compta
{
    public const TYPES_COMPTE = ['banque', 'epargne', 'caisse'];
    public const SENS = ['recette', 'depense', 'transfert'];

    /** Catégories proposées à l'activation (code = classe du plan comptable, modifiable). */
    public const CATEGORIES_DEFAUT = [
        ['recette', 'Cotisations', '730'],
        ['recette', 'Dons', '73'],
        ['recette', 'Subsides', '733'],
        ['recette', 'Ventes et prestations (activités, bar, entrées)', '70'],
        ['recette', 'Intérêts bancaires', '75'],
        ['recette', 'Autres recettes', '74'],
        ['depense', 'Achats (marchandises, boissons…)', '60'],
        ['depense', 'Loyer et charges', '61'],
        ['depense', 'Assurances', '61'],
        ['depense', 'Frais d\'activités', '61'],
        ['depense', 'Fournitures et petit matériel', '61'],
        ['depense', 'Rémunérations et défraiements', '62'],
        ['depense', 'Frais bancaires', '65'],
        ['depense', 'Autres dépenses', '64'],
    ];

    /** À la première ouverture du module : catégories par défaut. */
    public static function assurerParametres(int $asblId): void
    {
        if (Database::valeur('SELECT 1 FROM categories_compta WHERE asbl_id = ? LIMIT 1', [$asblId]) === null) {
            foreach (self::CATEGORIES_DEFAUT as [$sens, $libelle, $code]) {
                Depot::creerCategorie($asblId, $sens, $libelle, $code);
            }
        }
    }

    // ---- Comptes financiers ---------------------------------------------------------------

    /** @return ?string clé d'erreur */
    public static function enregistrerCompte(int $asblId, ?int $id, array $in): ?string
    {
        $type = (string) ($in['type'] ?? '');
        $libelle = Validation::texte($in['libelle'] ?? '', 100);
        $ibanSaisi = trim((string) ($in['iban'] ?? ''));
        $iban = $ibanSaisi === '' ? null : Validation::iban($ibanSaisi);
        if (!in_array($type, self::TYPES_COMPTE, true) || $libelle === null) {
            return 'champ.obligatoire';
        }
        if ($ibanSaisi !== '' && $iban === null) {
            return 'asbl.erreur.iban';
        }
        if (Depot::compteParLibelle($asblId, $libelle, $id ?? 0) !== null) {
            return 'compta.erreur.compte_existe';
        }
        if ($id === null) {
            $id = Depot::creerCompte($asblId, $type, $libelle, $iban);
            Audit::journaliser('compta.compte_cree', 'comptes_financiers', $id, ['libelle' => $libelle], $asblId);
            return null;
        }
        if (Depot::compte($asblId, $id) === null) {
            return 'erreur.introuvable';
        }
        Depot::modifierCompte($asblId, $id, $type, $libelle, $iban, !empty($in['actif']));
        Audit::journaliser('compta.compte_modifie', 'comptes_financiers', $id, ['libelle' => $libelle, 'actif' => !empty($in['actif'])], $asblId);
        return null;
    }

    /** @return ?string clé d'erreur */
    public static function definirSoldeOuverture(int $asblId, int $compteId, int $exerciceId, string $saisie): ?string
    {
        $ex = MembresDepot::exercice($asblId, $exerciceId);
        if (Depot::compte($asblId, $compteId) === null || $ex === null) {
            return 'erreur.introuvable';
        }
        if ((int) $ex['cloture'] === 1) {
            return 'compta.erreur.cloture';
        }
        $montant = Montant::lire($saisie === '' ? '0' : $saisie, true);
        if ($montant === null) {
            return 'montant.invalide';
        }
        Depot::definirSoldeOuverture($compteId, $exerciceId, $montant);
        Audit::journaliser('compta.solde_ouverture', 'comptes_financiers', $compteId, ['exercice' => $ex['libelle'], 'montant' => $montant], $asblId);
        return null;
    }

    // ---- Catégories ---------------------------------------------------------------------------

    /** @return ?string clé d'erreur */
    public static function enregistrerCategorie(int $asblId, ?int $id, array $in): ?string
    {
        $libelle = Validation::texte($in['libelle'] ?? '', 100);
        $code = Validation::texte($in['code_mar'] ?? '', 10);
        if ($libelle === null) {
            return 'champ.obligatoire';
        }
        if ($code !== null && !preg_match('/^\d{2,6}$/', $code)) {
            return 'compta.erreur.code';
        }
        if ($id === null) {
            $sens = (string) ($in['sens'] ?? '');
            if (!in_array($sens, ['recette', 'depense'], true)) {
                return 'champ.obligatoire';
            }
            if (Depot::categorieParLibelle($asblId, $sens, $libelle) !== null) {
                return 'compta.erreur.categorie_existe';
            }
            $id = Depot::creerCategorie($asblId, $sens, $libelle, $code);
            Audit::journaliser('compta.categorie_creee', 'categories_compta', $id, ['libelle' => $libelle], $asblId);
            return null;
        }
        $cat = Depot::categorie($asblId, $id);
        if ($cat === null) {
            return 'erreur.introuvable';
        }
        if (Depot::categorieParLibelle($asblId, $cat['sens'], $libelle, $id) !== null) {
            return 'compta.erreur.categorie_existe';
        }
        Depot::modifierCategorie($asblId, $id, $libelle, $code, !empty($in['actif']));
        Audit::journaliser('compta.categorie_modifiee', 'categories_compta', $id, ['libelle' => $libelle, 'code' => $code], $asblId);
        return null;
    }

    // ---- Opérations ---------------------------------------------------------------------------

    public static function empreinte(int $compteId, string $date, string $montant, string $sens, string $libelle): string
    {
        $l = mb_strtolower(preg_replace('/\s+/', ' ', trim($libelle)) ?? '');
        return hash('sha256', implode('|', [$compteId, $date, Montant::depuisCentimes(Montant::centimes($montant)), $sens, $l]));
    }

    /** @return array{0: array, 1: array<string,string>} [opération normalisée, erreurs] */
    public static function validerOperation(int $asblId, array $in, ?array $existante = null): array
    {
        $e = [];
        $o = [
            'asbl_id' => $asblId, 'exercice_id' => null, 'date_operation' => null, 'sens' => (string) ($in['sens'] ?? ''),
            'compte_id' => (int) ($in['compte_id'] ?? 0), 'compte_destination_id' => null, 'montant' => null, 'categorie_id' => null,
            'libelle' => Validation::texte($in['libelle'] ?? '', 255), 'tiers' => Validation::texte($in['tiers'] ?? '', 200),
            'reference_banque' => Validation::texte($in['reference_banque'] ?? '', 100),
        ];

        $o['date_operation'] = Validation::date((string) ($in['date_operation'] ?? ''));
        if ($o['date_operation'] === null) {
            $e['date_operation'] = t('champ.date_invalide');
        } elseif ($o['date_operation'] < '1990-01-01' || $o['date_operation'] > date('Y-m-d', strtotime('+1 year'))) {
            $e['date_operation'] = t('compta.erreur.date_lointaine');
            $o['date_operation'] = null;
        } else {
            Exercices::assurerDate($asblId, $o['date_operation']);
            $ex = Database::ligne(
                'SELECT * FROM exercices WHERE asbl_id = ? AND date_debut <= ? AND date_fin >= ?',
                [$asblId, $o['date_operation'], $o['date_operation']]
            );
            if ($ex === null) {
                $e['date_operation'] = t('compta.erreur.hors_exercice');
            } elseif ((int) $ex['cloture'] === 1) {
                $e['date_operation'] = t('compta.erreur.cloture');
            } else {
                $o['exercice_id'] = (int) $ex['id'];
            }
        }

        if (!in_array($o['sens'], self::SENS, true)) {
            $e['sens'] = t('champ.obligatoire');
        }

        $compte = Depot::compte($asblId, $o['compte_id']);
        $compteActuel = $existante !== null && (int) $existante['compte_id'] === $o['compte_id'];
        if ($compte === null || ((int) $compte['actif'] !== 1 && !$compteActuel)) {
            $e['compte_id'] = t('champ.obligatoire');
        }

        $o['montant'] = Montant::lire((string) ($in['montant'] ?? ''));
        if ($o['montant'] === null || Montant::centimes($o['montant']) === 0) {
            $e['montant'] = t('compta.erreur.montant');
        }

        if ($o['sens'] === 'transfert') {
            $dest = Depot::compte($asblId, (int) ($in['compte_destination_id'] ?? 0));
            if ($dest === null || (int) $dest['id'] === $o['compte_id']) {
                $e['compte_destination_id'] = t('compta.erreur.destination');
            } else {
                $o['compte_destination_id'] = (int) $dest['id'];
            }
            $o['libelle'] ??= t('compta.transfert');
        } elseif (in_array($o['sens'], ['recette', 'depense'], true)) {
            $cat = Depot::categorie($asblId, (int) ($in['categorie_id'] ?? 0));
            $catActuelle = $existante !== null && (int) $existante['categorie_id'] === (int) ($cat['id'] ?? 0);
            if ($cat === null || $cat['sens'] !== $o['sens'] || ((int) $cat['actif'] !== 1 && !$catActuelle)) {
                $e['categorie_id'] = t('compta.erreur.categorie');
            } else {
                $o['categorie_id'] = (int) $cat['id'];
            }
        }

        if ($o['libelle'] === null) {
            $e['libelle'] = t('champ.obligatoire');
        }

        if ($e === []) {
            $o['empreinte_doublon'] = self::empreinte($o['compte_id'], $o['date_operation'], $o['montant'], $o['sens'], $o['libelle']);
        }
        return [$o, $e];
    }

    /**
     * @return array{0: ?int, 1: array<string,string>, 2: ?array} [id, erreurs, doublon probable déjà existant]
     */
    public static function creerOperation(int $asblId, array $in, ?int $utilisateurId, ?int $importId = null): array
    {
        [$o, $e] = self::validerOperation($asblId, $in);
        if ($e !== []) {
            return [null, $e, null];
        }
        $doublon = Depot::doublon($asblId, $o['empreinte_doublon'], $o['reference_banque']);
        $o['created_by'] = $utilisateurId;
        $o['import_id'] = $importId;

        // Numérotation séquentielle par exercice ; la clé unique protège contre deux saisies simultanées.
        for ($essai = 0; ; $essai++) {
            try {
                $o['numero_piece'] = Depot::prochainNumero($o['exercice_id']);
                $id = Depot::creerOperation($o);
                break;
            } catch (\PDOException $ex) {
                if ($essai >= 2 || $ex->getCode() !== '23000') {
                    throw $ex;
                }
            }
        }
        Audit::journaliser('compta.operation_creee', 'operations', $id, [
            'numero' => $o['numero_piece'], 'date' => $o['date_operation'], 'sens' => $o['sens'], 'montant' => $o['montant'], 'libelle' => $o['libelle'],
        ], $asblId, $utilisateurId);
        return [$id, [], $doublon];
    }

    /** @return array<string,string> erreurs */
    public static function modifierOperation(int $asblId, int $id, array $in): array
    {
        $avant = Depot::operation($asblId, $id);
        if ($avant === null) {
            return ['general' => t('erreur.introuvable')];
        }
        if ((int) $avant['cloture'] === 1) {
            return ['general' => t('compta.erreur.cloture')];
        }
        [$o, $e] = self::validerOperation($asblId, $in, $avant);
        if ($e !== []) {
            return $e;
        }
        $o['numero_piece'] = (int) $o['exercice_id'] === (int) $avant['exercice_id']
            ? (int) $avant['numero_piece']
            : Depot::prochainNumero($o['exercice_id']);
        Depot::modifierOperation($asblId, $id, $o);

        $changements = [];
        foreach (['date_operation', 'sens', 'compte_id', 'compte_destination_id', 'montant', 'categorie_id', 'libelle', 'tiers', 'reference_banque'] as $c) {
            if ((string) $avant[$c] !== (string) $o[$c]) {
                $changements[$c] = ['avant' => $avant[$c], 'apres' => $o[$c]];
            }
        }
        if ($changements !== []) {
            Audit::journaliser('compta.operation_modifiee', 'operations', $id, $changements, $asblId);
        }
        return [];
    }

    /** @return ?string clé d'erreur */
    public static function supprimerOperation(int $asblId, int $id): ?string
    {
        $o = Depot::operation($asblId, $id);
        if ($o === null) {
            return 'erreur.introuvable';
        }
        if ((int) $o['cloture'] === 1) {
            return 'compta.erreur.cloture';
        }
        Depot::supprimerOperation($asblId, $id);
        Audit::journaliser('compta.operation_supprimee', 'operations', $id, array_intersect_key($o, array_flip([
            'exercice', 'numero_piece', 'date_operation', 'sens', 'compte', 'montant', 'categorie', 'libelle', 'tiers', 'reference_banque',
        ])), $asblId);
        return null;
    }

    // ---- Soldes, rapport, clôture --------------------------------------------------------------

    /**
     * Soldes par compte pour un exercice (à une date incluse, ou à la fin de l'exercice).
     * @return array<int, array{compte: array, ouverture: string, entrees: string, sorties: string, solde: string}>
     */
    public static function soldes(int $asblId, array $exercice, ?string $aLaDate = null): array
    {
        $ouvertures = Depot::soldesOuverture($asblId, (int) $exercice['id']);
        $mouvements = Depot::mouvementsParCompte($asblId, (int) $exercice['id'], $aLaDate);
        $soldes = [];
        foreach (Depot::comptes($asblId) as $c) {
            $id = (int) $c['id'];
            $ouv = $ouvertures[$id] ?? '0.00';
            $ent = $mouvements[$id]['entrees'] ?? '0.00';
            $sor = $mouvements[$id]['sorties'] ?? '0.00';
            if ((int) $c['actif'] !== 1 && Montant::centimes($ouv) === 0 && !isset($mouvements[$id])) {
                continue;
            }
            $soldes[$id] = [
                'compte' => $c, 'ouverture' => Montant::depuisCentimes(Montant::centimes($ouv)),
                'entrees' => Montant::depuisCentimes(Montant::centimes($ent)), 'sorties' => Montant::depuisCentimes(Montant::centimes($sor)),
                'solde'  => Montant::depuisCentimes(Montant::centimes($ouv) + Montant::centimes($ent) - Montant::centimes($sor)),
            ];
        }
        return $soldes;
    }

    /** État des recettes et dépenses de l'exercice. */
    public static function rapport(int $asblId, array $exercice): array
    {
        $recettes = [];
        $depenses = [];
        $totalR = 0;
        $totalD = 0;
        foreach (Depot::totauxParCategorie($asblId, (int) $exercice['id']) as $l) {
            if ($l['sens'] === 'recette') {
                $recettes[] = $l;
                $totalR += Montant::centimes($l['total']);
            } else {
                $depenses[] = $l;
                $totalD += Montant::centimes($l['total']);
            }
        }
        $soldes = self::soldes($asblId, $exercice);
        $ouv = 0;
        $fin = 0;
        foreach ($soldes as $s) {
            $ouv += Montant::centimes($s['ouverture']);
            $fin += Montant::centimes($s['solde']);
        }
        return [
            'recettes' => $recettes, 'depenses' => $depenses,
            'total_recettes' => Montant::depuisCentimes($totalR), 'total_depenses' => Montant::depuisCentimes($totalD),
            'resultat' => Montant::depuisCentimes($totalR - $totalD),
            'soldes' => $soldes, 'total_ouverture' => Montant::depuisCentimes($ouv), 'total_cloture' => Montant::depuisCentimes($fin),
        ];
    }

    /**
     * Clôture : l'exercice doit être terminé. Les soldes de fin deviennent les soldes d'ouverture
     * de l'exercice suivant (créé si besoin). @return ?string clé d'erreur
     */
    public static function cloturer(int $asblId, int $exerciceId, ?string $aujourdhui = null): ?string
    {
        $aujourdhui ??= date('Y-m-d');
        $ex = MembresDepot::exercice($asblId, $exerciceId);
        if ($ex === null) {
            return 'erreur.introuvable';
        }
        if ((int) $ex['cloture'] === 1) {
            return 'compta.erreur.deja_cloture';
        }
        if ($ex['date_fin'] >= $aujourdhui) {
            return 'compta.erreur.pas_termine';
        }
        $precedentOuvert = Database::valeur(
            'SELECT id FROM exercices WHERE asbl_id = ? AND date_fin < ? AND cloture = 0 AND EXISTS (SELECT 1 FROM operations o WHERE o.exercice_id = exercices.id) LIMIT 1',
            [$asblId, $ex['date_debut']]
        );
        if ($precedentOuvert !== null) {
            return 'compta.erreur.precedent_ouvert';
        }
        Database::transaction(static function () use ($asblId, $ex): void {
            $soldes = self::soldes($asblId, $ex);
            $lendemain = date('Y-m-d', strtotime($ex['date_fin'] . ' +1 day'));
            Exercices::assurerJusqua($asblId, $lendemain);
            $suivant = Database::ligne('SELECT * FROM exercices WHERE asbl_id = ? AND date_debut = ?', [$asblId, $lendemain]);
            foreach ($soldes as $compteId => $s) {
                Depot::definirSoldeOuverture($compteId, (int) $suivant['id'], $s['solde']);
            }
            Depot::cloturerExercice($asblId, (int) $ex['id'], true);
        });
        Audit::journaliser('compta.exercice_cloture', 'exercices', $exerciceId, ['exercice' => $ex['libelle']], $asblId);
        return null;
    }

    /** Réouverture (administrateur), seulement si l'exercice suivant n'est pas clôturé. @return ?string */
    public static function rouvrir(int $asblId, int $exerciceId): ?string
    {
        $ex = MembresDepot::exercice($asblId, $exerciceId);
        if ($ex === null || (int) $ex['cloture'] !== 1) {
            return 'erreur.introuvable';
        }
        $suivantClos = Database::valeur('SELECT 1 FROM exercices WHERE asbl_id = ? AND date_debut > ? AND cloture = 1', [$asblId, $ex['date_debut']]);
        if ($suivantClos !== null) {
            return 'compta.erreur.suivant_cloture';
        }
        Depot::cloturerExercice($asblId, $exerciceId, false);
        Audit::journaliser('compta.exercice_rouvert', 'exercices', $exerciceId, ['exercice' => $ex['libelle']], $asblId);
        return null;
    }

    // ---- Lien avec les cotisations -------------------------------------------------------------

    /** Crée la recette correspondant à un paiement de cotisation et la relie. @return array{0: ?int, 1: array} */
    public static function recetteCotisation(int $asblId, int $cotisationId, int $compteId, string $montant, string $date, ?int $utilisateurId): array
    {
        $co = MembresDepot::cotisation($asblId, $cotisationId);
        if ($co === null) {
            return [null, ['general' => t('erreur.introuvable')]];
        }
        self::assurerParametres($asblId);
        $cat = Depot::categorieParCode($asblId, 'recette', '730') ?? (Depot::categories($asblId, 'recette', true)[0] ?? null);
        [$id, $e] = self::creerOperation($asblId, [
            'date_operation' => $date, 'sens' => 'recette', 'compte_id' => $compteId, 'montant' => $montant,
            'categorie_id' => $cat['id'] ?? 0, 'libelle' => t('compta.libelle_cotisation', ['exercice' => $co['exercice']]),
            'tiers' => nom_personne($co),
        ], $utilisateurId);
        if ($id !== null) {
            Depot::lierCotisation($asblId, $cotisationId, $id);
        }
        return [$id, $e];
    }
}
