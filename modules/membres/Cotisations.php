<?php
declare(strict_types=1);

namespace Kipilo\Module\Membres;

use Kipilo\Core\Audit;
use Kipilo\Core\Montant;
use Kipilo\Core\Validation;

/** Cotisations par exercice : tarifs par catégorie, génération, paiements. */
final class Cotisations
{
    public const MODES = ['virement', 'especes', 'bancontact', 'autre'];

    /** 'paye', 'partiel', 'impaye' ou 'exempte' (montant dû = 0). */
    public static function statut(string|int|null $du, string|int|null $paye): string
    {
        $d = Montant::centimes($du);
        $p = Montant::centimes($paye);
        if ($d === 0) {
            return 'exempte';
        }
        return $p >= $d ? 'paye' : ($p > 0 ? 'partiel' : 'impaye');
    }

    /**
     * @param array<int|string,string> $saisies categorie_id => montant saisi ('' = pas de tarif)
     * @return array<int,string> erreurs par categorie_id
     */
    public static function definirTarifs(int $asblId, int $exerciceId, array $saisies): array
    {
        if (Depot::exercice($asblId, $exerciceId) === null) {
            return [0 => t('erreur.introuvable')];
        }
        $categories = array_column(Depot::categories($asblId), null, 'id');
        $erreurs = [];
        $valeurs = [];
        foreach ($saisies as $catId => $saisie) {
            $catId = (int) $catId;
            if (!isset($categories[$catId])) {
                continue;
            }
            $saisie = trim((string) $saisie);
            $montant = $saisie === '' ? null : Montant::lire($saisie);
            if ($saisie !== '' && $montant === null) {
                $erreurs[$catId] = t('montant.invalide');
            }
            $valeurs[$catId] = $montant;
        }
        if ($erreurs !== []) {
            return $erreurs;
        }
        foreach ($valeurs as $catId => $montant) {
            Depot::definirTarif($asblId, $exerciceId, $catId, $montant);
        }
        Audit::journaliser('cotisations.tarifs', 'exercices', $exerciceId, $valeurs, $asblId);
        return [];
    }

    /**
     * Crée la cotisation de l'exercice pour chaque membre présent pendant l'exercice qui n'en a pas,
     * au tarif de sa catégorie. @return array{creees: int, sans_tarif: int}
     */
    public static function generer(int $asblId, int $exerciceId): array
    {
        $exercice = Depot::exercice($asblId, $exerciceId);
        if ($exercice === null) {
            return ['creees' => 0, 'sans_tarif' => 0];
        }
        $tarifs = Depot::tarifs($asblId, $exerciceId);
        $creees = 0;
        $sansTarif = 0;
        foreach (Depot::membresSansCotisation($asblId, $exercice) as $m) {
            $tarif = $tarifs[(int) $m['categorie_id']] ?? null;
            if ($tarif === null) {
                $sansTarif++;
                continue;
            }
            Depot::creerCotisation($asblId, (int) $m['id'], $exerciceId, $tarif);
            $creees++;
        }
        if ($creees > 0) {
            Audit::journaliser('cotisations.generation', 'exercices', $exerciceId, ['creees' => $creees], $asblId);
        }
        return ['creees' => $creees, 'sans_tarif' => $sansTarif];
    }

    /** @return ?string clé d'erreur */
    public static function ajouterPourMembre(int $asblId, int $membreId, int $exerciceId, string $montantSaisi): ?string
    {
        if (Depot::membre($asblId, $membreId) === null || Depot::exercice($asblId, $exerciceId) === null) {
            return 'erreur.introuvable';
        }
        $montant = Montant::lire($montantSaisi);
        if ($montant === null) {
            return 'montant.invalide';
        }
        foreach (Depot::cotisationsMembre($asblId, $membreId) as $c) {
            if ((int) $c['exercice_id'] === $exerciceId) {
                return 'cotisations.erreur.existe';
            }
        }
        $id = Depot::creerCotisation($asblId, $membreId, $exerciceId, $montant);
        Audit::journaliser('cotisations.ajout', 'cotisations', $id, ['montant_du' => $montant], $asblId);
        return null;
    }

    /** Enregistre le total payé (et corrige au besoin le montant dû). @return array<string,string> erreurs */
    public static function enregistrerPaiement(int $asblId, int $cotisationId, array $in): array
    {
        $c = Depot::cotisation($asblId, $cotisationId);
        if ($c === null) {
            return ['general' => t('erreur.introuvable')];
        }
        $e = [];
        $du = Montant::lire((string) ($in['montant_du'] ?? ''));
        if ($du === null) {
            $e['montant_du'] = t('montant.invalide');
        }
        $payeSaisi = trim((string) ($in['montant_paye'] ?? ''));
        $paye = $payeSaisi === '' ? '0.00' : Montant::lire($payeSaisi);
        if ($paye === null) {
            $e['montant_paye'] = t('montant.invalide');
        }
        $date = null;
        $mode = null;
        if ($paye !== null && Montant::centimes($paye) > 0) {
            $date = Validation::date((string) ($in['date_paiement'] ?? ''));
            if ($date === null || $date > date('Y-m-d')) {
                $e['date_paiement'] = t('champ.date_invalide');
            }
            $mode = in_array($in['mode_paiement'] ?? '', self::MODES, true) ? $in['mode_paiement'] : null;
            if ($mode === null) {
                $e['mode_paiement'] = t('champ.obligatoire');
            }
        }
        if ($e !== []) {
            return $e;
        }
        $remarque = Validation::texte($in['remarque'] ?? '', 255);
        Depot::enregistrerPaiement($asblId, $cotisationId, (string) $du, (string) $paye, $date, $mode, $remarque);
        Audit::journaliser('cotisations.paiement', 'cotisations', $cotisationId, [
            'avant' => ['du' => $c['montant_du'], 'paye' => $c['montant_paye']],
            'apres' => ['du' => $du, 'paye' => $paye, 'date' => $date, 'mode' => $mode],
        ], $asblId);
        return [];
    }

    /** Totaux d'une liste de cotisations (en chaînes SQL). */
    public static function totaux(array $cotisations): array
    {
        $du = 0;
        $paye = 0;
        $nb = ['paye' => 0, 'partiel' => 0, 'impaye' => 0, 'exempte' => 0];
        foreach ($cotisations as $c) {
            $du += Montant::centimes($c['montant_du']);
            $paye += Montant::centimes($c['montant_paye']);
            $nb[self::statut($c['montant_du'], $c['montant_paye'])]++;
        }
        return [
            'du'    => Montant::depuisCentimes($du),
            'paye'  => Montant::depuisCentimes($paye),
            'reste' => Montant::depuisCentimes(max(0, $du - $paye)),
            'nb'    => $nb,
        ];
    }
}
