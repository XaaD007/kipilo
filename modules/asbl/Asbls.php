<?php
declare(strict_types=1);

namespace Kipilo\Module\Asbl;

use Kipilo\Core\Audit;
use Kipilo\Core\Database;
use Kipilo\Core\Modules;
use Kipilo\Core\Validation;

/** Règles métier de la fiche ASBL : validation, création, modification. */
final class Asbls
{
    public const STATUTS_TVA = ['non_assujettie', 'exemptee_art44', 'franchise', 'assujettie'];

    /** @return array{0: array, 1: array<string,string>} [données normalisées, erreurs par champ] */
    public static function valider(array $in, int $saufId = 0): array
    {
        $e = [];
        $d = [
            'denomination'      => Validation::texte($in['denomination'] ?? '', 200),
            'numero_entreprise' => null,
            'siege_rue'         => Validation::texte($in['siege_rue'] ?? '', 200),
            'siege_code_postal' => Validation::texte($in['siege_code_postal'] ?? '', 10),
            'siege_localite'    => Validation::texte($in['siege_localite'] ?? '', 100),
            'siege_pays'        => 'BE',
            'email'             => null,
            'iban'              => null,
            'statut_tva'        => (string) ($in['statut_tva'] ?? ''),
            'agreee_dons'       => empty($in['agreee_dons']) ? 0 : 1,
            'exercice_debut_mois' => (int) ($in['exercice_debut_mois'] ?? 0),
            'exercice_debut_jour' => (int) ($in['exercice_debut_jour'] ?? 0),
        ];

        if ($d['denomination'] === null) {
            $e['denomination'] = t('champ.obligatoire');
        }

        $bce = trim((string) ($in['numero_entreprise'] ?? ''));
        if ($bce !== '') {
            $d['numero_entreprise'] = Validation::numeroEntreprise($bce);
            if ($d['numero_entreprise'] === null) {
                $e['numero_entreprise'] = t('asbl.erreur.bce');
            } elseif (Depot::idParNumero($d['numero_entreprise'], $saufId) !== null) {
                $e['numero_entreprise'] = t('asbl.erreur.bce_existe');
            }
        }

        if ($d['siege_code_postal'] !== null && !preg_match('/^\d{4}$/', $d['siege_code_postal'])) {
            $e['siege_code_postal'] = t('asbl.erreur.code_postal');
        }

        $email = trim((string) ($in['email'] ?? ''));
        if ($email !== '') {
            $d['email'] = Validation::email($email);
            if ($d['email'] === null) {
                $e['email'] = t('champ.email_invalide');
            }
        }

        $iban = trim((string) ($in['iban'] ?? ''));
        if ($iban !== '') {
            $d['iban'] = Validation::iban($iban);
            if ($d['iban'] === null) {
                $e['iban'] = t('asbl.erreur.iban');
            }
        }

        if (!in_array($d['statut_tva'], self::STATUTS_TVA, true)) {
            $e['statut_tva'] = t('champ.obligatoire');
        }

        if (!Exercices::dateValide($d['exercice_debut_mois'], $d['exercice_debut_jour'])) {
            $e['exercice_debut'] = t('asbl.erreur.exercice');
        }

        return [$d, $e];
    }

    /** @return array{0: ?int, 1: array<string,string>} [id de l'ASBL créée, erreurs] */
    public static function creer(array $in, int $utilisateurId, ?string $aujourdhui = null): array
    {
        [$d, $erreurs] = self::valider($in);
        if ($erreurs !== []) {
            return [null, $erreurs];
        }
        $id = Database::transaction(static function () use ($d, $utilisateurId, $aujourdhui): int {
            $id = Depot::creer($d);
            Depot::ajouterMembreEquipe($id, $utilisateurId, 'admin');
            Exercices::initialiser($id, $aujourdhui);
            Modules::demarrerEssai($id, $aujourdhui);
            \Kipilo\Module\Membres\Membres::creerCategoriesParDefaut($id);
            return $id;
        });
        Audit::journaliser('asbl.creation', 'asbl', $id, ['denomination' => $d['denomination']], $id, $utilisateurId);
        return [$id, []];
    }

    /** @return array<string,string> erreurs (vide = succès) */
    public static function modifier(int $asblId, array $in): array
    {
        $avant = Depot::parId($asblId);
        if ($avant === null) {
            return ['general' => t('erreur.introuvable')];
        }
        [$d, $erreurs] = self::valider($in, $asblId);
        if ($erreurs !== []) {
            return $erreurs;
        }
        Depot::modifier($asblId, $d);

        $changements = [];
        foreach (Depot::CHAMPS as $c) {
            if ((string) $avant[$c] !== (string) $d[$c]) {
                $changements[$c] = ['avant' => $avant[$c], 'apres' => $d[$c]];
            }
        }
        if ($changements !== []) {
            Audit::journaliser('asbl.modification', 'asbl', $asblId, $changements, $asblId);
        }
        return [];
    }
}
