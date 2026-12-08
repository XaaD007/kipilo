<?php
declare(strict_types=1);

namespace Kipilo\Module\Import;

use Kipilo\Core\Audit;
use Kipilo\Core\Csv;
use Kipilo\Core\Database;
use Kipilo\Core\Montant;
use Kipilo\Core\Validation;
use Kipilo\Module\Compta\Compta;
use Kipilo\Module\Compta\Depot as ComptaDepot;
use Kipilo\Module\Membres\Depot as MembresDepot;
use Kipilo\Module\Membres\Membres;

/**
 * Import CSV en 3 temps :
 *  1. envoi du fichier : lecture, empreinte (un fichier déjà importé est refusé), lignes brutes en base ;
 *  2. correspondance des colonnes + analyse : chaque ligne devient « nouveau », « doublon » ou « erreur » ;
 *  3. validation : seules les lignes « nouveau » sont créées (analyse refaite juste avant, en une transaction).
 * Rien n'est écrit dans les membres ou la comptabilité avant l'étape 3. Le fichier lui-même n'est pas conservé.
 */
final class Imports
{
    public const TYPES = ['membres', 'operations'];
    public const TAILLE_MAX = 5 * 1024 * 1024;
    public const LIGNES_MAX = 5000;

    /** Champs Kipilo et noms de colonnes reconnus automatiquement (comparés sans accents ni casse). */
    public const CHAMPS = [
        'membres' => [
            'nom'            => ['nom', 'nom de famille', 'last name', 'lastname', 'name'],
            'prenom'         => ['prenom', 'first name', 'firstname'],
            'denomination'   => ['denomination', 'organisation', 'raison sociale', 'societe'],
            'forme_legale'   => ['forme', 'forme legale', 'forme juridique'],
            'email'          => ['email', 'e mail', 'mail', 'courriel', 'adresse e mail', 'adresse email'],
            'telephone'      => ['telephone', 'tel', 'gsm', 'mobile', 'portable'],
            'rue'            => ['rue', 'adresse', 'address', 'rue et numero', 'domicile'],
            'code_postal'    => ['code postal', 'cp', 'postal', 'zip', 'code_postal'],
            'localite'       => ['localite', 'ville', 'commune', 'city'],
            'pays'           => ['pays', 'country'],
            'date_naissance' => ['date de naissance', 'naissance', 'date naissance', 'ne le', 'birthday'],
            'date_admission' => ['date d admission', 'admission', 'date adhesion', 'adhesion', 'date d inscription', 'inscription', 'membre depuis', 'date entree'],
            'categorie'      => ['categorie', 'type de membre', 'type membre', 'qualite'],
            'notes'          => ['remarque', 'remarques', 'notes', 'commentaire', 'commentaires'],
        ],
        'operations' => [
            'date'             => ['date', 'date operation', 'date valeur', 'date comptable', 'date d execution', 'date de l operation'],
            'montant'          => ['montant', 'amount', 'montant eur', 'montant en eur'],
            'montant_recette'  => ['credit', 'recette', 'recettes', 'entree', 'entrees'],
            'montant_depense'  => ['debit', 'depense', 'depenses', 'sortie', 'sorties'],
            'libelle'          => ['libelle', 'description', 'communication', 'details', 'objet', 'intitule', 'communications'],
            'tiers'            => ['tiers', 'contrepartie', 'nom de la contrepartie', 'nom contrepartie', 'beneficiaire', 'donneur d ordre'],
            'reference_banque' => ['reference', 'numero d extrait', 'n de transaction', 'numero de transaction', 'id transaction', 'ref', 'reference de l operation'],
            'categorie'        => ['categorie', 'poste', 'rubrique', 'code'],
        ],
    ];

    // ---- 1. Envoi ------------------------------------------------------------------------------

    /** @return array{0: ?int, 1: ?string} [id de l'import, message d'erreur] */
    public static function creer(int $asblId, string $type, string $nomFichier, string $contenu, ?int $utilisateurId): array
    {
        if (!in_array($type, self::TYPES, true)) {
            return [null, t('import.erreur.type')];
        }
        if ($contenu === '' || strlen($contenu) > self::TAILLE_MAX) {
            return [null, t('import.erreur.taille')];
        }
        $empreinte = hash('sha256', $contenu);
        $deja = Depot::dejaValide($asblId, $empreinte, $type);
        if ($deja !== null) {
            return [null, t('import.erreur.deja_importe', ['date' => date_fr($deja['valide_le'])])];
        }
        $csv = Csv::lire($contenu);
        if (count($csv['entetes']) < 2 || $csv['lignes'] === []) {
            return [null, t('import.erreur.vide')];
        }
        if (count($csv['lignes']) > self::LIGNES_MAX) {
            return [null, t('import.erreur.trop_de_lignes', ['max' => self::LIGNES_MAX])];
        }
        $nomFichier = mb_substr(basename(str_replace('\\', '/', $nomFichier)), 0, 255);
        $id = Database::transaction(static function () use ($asblId, $type, $nomFichier, $empreinte, $csv, $utilisateurId): int {
            $id = Depot::creer($asblId, $type, $nomFichier, $empreinte, $csv['separateur'], $csv['encodage'], $csv['entetes'], $utilisateurId);
            foreach ($csv['lignes'] as $i => $cellules) {
                Depot::ajouterLigne($id, $i + 2, $cellules);   // ligne 1 = en-têtes
            }
            return $id;
        });
        Depot::majImport($asblId, $id, ['nb_lignes' => count($csv['lignes'])]);
        Audit::journaliser('import.envoi', 'imports', $id, ['type' => $type, 'fichier' => $nomFichier, 'lignes' => count($csv['lignes'])], $asblId, $utilisateurId);
        return [$id, null];
    }

    // ---- 2. Correspondances et analyse ------------------------------------------------------------

    /** Propose une colonne pour chaque champ, d'après le nom des en-têtes. @return array<string,int> champ => index */
    public static function devinerCorrespondances(string $type, array $entetes): array
    {
        $normalises = array_map('normaliser_texte', $entetes);
        $resultat = [];
        $prises = [];
        foreach ([true, false] as $exact) {
            foreach (self::CHAMPS[$type] as $champ => $synonymes) {
                if (isset($resultat[$champ])) {
                    continue;
                }
                foreach ($normalises as $i => $entete) {
                    if (isset($prises[$i]) || $entete === '') {
                        continue;
                    }
                    foreach ($synonymes as $s) {
                        if ($exact ? $entete === $s : (strlen($s) > 3 && str_contains($entete, $s))) {
                            $resultat[$champ] = $i;
                            $prises[$i] = true;
                            continue 3;
                        }
                    }
                }
            }
        }
        return $resultat;
    }

    /**
     * Applique les correspondances à toutes les lignes et classe chacune.
     * $correspondances : ['colonnes' => [champ => index], 'options' => [...]].
     * @return array{nouveau: int, doublon: int, erreur: int}
     */
    public static function analyser(int $asblId, int $importId, array $correspondances): array
    {
        $import = Depot::import($asblId, $importId);
        if ($import === null || $import['statut'] !== 'apercu') {
            throw new \RuntimeException('Import introuvable ou déjà traité');
        }
        $colonnes = array_filter(
            array_map('intval', array_filter((array) ($correspondances['colonnes'] ?? []), static fn ($v) => $v !== '' && $v !== null)),
            static fn ($i) => $i >= 0 && $i < count($import['entetes'])
        );
        $colonnes = array_intersect_key($colonnes, self::CHAMPS[$import['type']]);
        $options = (array) ($correspondances['options'] ?? []);
        $correspondances = ['colonnes' => $colonnes, 'options' => $options];

        $lignes = Depot::lignes($importId);
        $compteur = ['nouveau' => 0, 'doublon' => 0, 'erreur' => 0];
        $analyseur = $import['type'] === 'membres'
            ? self::analyseurMembres($asblId, $options)
            : self::analyseurOperations($asblId, $options);

        foreach ($lignes as $l) {
            $valeurs = [];
            foreach ($colonnes as $champ => $index) {
                $valeurs[$champ] = trim((string) ($l['brut'][$index] ?? ''));
            }
            [$statut, $donnees, $message] = $analyseur($valeurs);
            Depot::majLigne((int) $l['id'], $donnees, $statut, $message === null ? null : mb_substr($message, 0, 255));
            $compteur[$statut]++;
        }
        Depot::majImport($asblId, $importId, [
            'correspondances' => $correspondances, 'nb_nouveaux' => $compteur['nouveau'],
            'nb_doublons' => $compteur['doublon'], 'nb_erreurs' => $compteur['erreur'],
        ]);
        return $compteur;
    }

    /** Date d'un fichier : 2026-06-01, 01/06/2026, 1.6.26, 2026-06-01 12:00:00… */
    public static function lireDate(string $v): ?string
    {
        $v = trim($v);
        if (preg_match('/^(\d{4}-\d{1,2}-\d{1,2})[ T]/', $v, $m)) {
            $v = $m[1];
        }
        if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{2})$#', $v, $m)) {
            $v = $m[1] . '/' . $m[2] . '/' . ((int) $m[3] > (int) date('y') + 1 ? '19' : '20') . $m[3];
        }
        return Validation::date($v);
    }

    /** @return callable(array): array{0: string, 1: ?array, 2: ?string} */
    private static function analyseurMembres(int $asblId, array $options): callable
    {
        $categories = [];
        foreach (MembresDepot::categories($asblId, true) as $c) {
            $categories[normaliser_texte($c['libelle'])] = (int) $c['id'];
        }
        $categorieDefaut = isset($options['categorie_id']) && in_array((int) $options['categorie_id'], $categories, true)
            ? (int) $options['categorie_id'] : null;
        $dateDefaut = Validation::date((string) ($options['date_admission'] ?? ''));

        // Index des personnes existantes : e-mail et nom + prénom.
        $parEmail = [];
        $parNom = [];
        foreach (Database::lignes('SELECT id, type, nom, prenom, denomination, email, date_naissance FROM personnes WHERE asbl_id = ?', [$asblId]) as $p) {
            if ($p['email']) {
                $parEmail[mb_strtolower($p['email'])] = nom_personne($p);
            }
            $parNom[self::cleNom($p)][] = ['nom' => nom_personne($p), 'naissance' => $p['date_naissance']];
        }
        $vusEmail = [];
        $vusNom = [];

        return static function (array $v) use ($asblId, $categories, $categorieDefaut, $dateDefaut, &$parEmail, &$parNom, &$vusEmail, &$vusNom): array {
            $morale = ($v['denomination'] ?? '') !== '' && ($v['nom'] ?? '') === '';
            $in = [
                'type' => $morale ? 'morale' : 'physique',
                'nom' => $v['nom'] ?? '', 'prenom' => $v['prenom'] ?? '', 'denomination' => $v['denomination'] ?? '',
                'forme_legale' => $v['forme_legale'] ?? '', 'email' => $v['email'] ?? '', 'telephone' => $v['telephone'] ?? '',
                'rue' => $v['rue'] ?? '', 'code_postal' => $v['code_postal'] ?? '', 'localite' => $v['localite'] ?? '',
                'pays' => ($v['pays'] ?? '') !== '' ? self::codePays($v['pays']) : 'BE', 'notes' => $v['notes'] ?? '',
            ];
            $erreurs = [];
            if (($v['date_naissance'] ?? '') !== '') {
                $in['date_naissance'] = self::lireDate($v['date_naissance']) ?? 'invalide';
            }
            $categorieId = ($v['categorie'] ?? '') !== '' ? ($categories[normaliser_texte($v['categorie'])] ?? null) : null;
            if (($v['categorie'] ?? '') !== '' && $categorieId === null && $categorieDefaut === null) {
                $erreurs[] = t('import.erreur.categorie_inconnue', ['valeur' => $v['categorie']]);
            }
            $in['categorie_id'] = $categorieId ?? $categorieDefaut;
            $in['date_admission'] = ($v['date_admission'] ?? '') !== '' ? (self::lireDate($v['date_admission']) ?? '') : ($dateDefaut ?? '');

            [$p, $ePers] = Membres::validerPersonne($in);
            foreach ($ePers as $champ => $msg) {
                $erreurs[] = t('import.champ.' . $champ) . ' : ' . $msg;
            }
            if ($in['categorie_id'] === null) {
                $erreurs[] = t('import.erreur.categorie_manquante');
            }
            if ($in['date_admission'] === '' || $in['date_admission'] > date('Y-m-d')) {
                $erreurs[] = t('membres.erreur.date_admission');
            }
            if ($erreurs !== []) {
                return ['erreur', $in, implode(' · ', array_unique($erreurs))];
            }

            $email = $p['email'] !== null ? mb_strtolower($p['email']) : null;
            $cle = self::cleNom($p);
            if ($email !== null && isset($parEmail[$email])) {
                return ['doublon', $in, t('import.doublon.existe', ['nom' => $parEmail[$email]])];
            }
            foreach ($parNom[$cle] ?? [] as $existant) {
                if ($existant['naissance'] === null || $p['date_naissance'] === null || $existant['naissance'] === $p['date_naissance']) {
                    return ['doublon', $in, t('import.doublon.existe', ['nom' => $existant['nom']])];
                }
            }
            if (($email !== null && isset($vusEmail[$email])) || isset($vusNom[$cle])) {
                return ['doublon', $in, t('import.doublon.fichier', ['ligne' => $vusEmail[$email] ?? $vusNom[$cle]])];
            }
            $vusEmail[(string) $email] = $vusNom[$cle] = t('import.ligne_precedente');
            return ['nouveau', $in, null];
        };
    }

    private static function cleNom(array $p): string
    {
        return ($p['type'] ?? 'physique') === 'morale'
            ? 'm|' . normaliser_texte($p['denomination'] ?? '')
            : 'p|' . normaliser_texte($p['nom'] ?? '') . '|' . normaliser_texte($p['prenom'] ?? '');
    }

    private static function codePays(string $v): string
    {
        $n = normaliser_texte($v);
        $connus = ['belgique' => 'BE', 'belgie' => 'BE', 'belgium' => 'BE', 'france' => 'FR', 'pays bas' => 'NL', 'nederland' => 'NL',
            'luxembourg' => 'LU', 'allemagne' => 'DE', 'deutschland' => 'DE'];
        return $connus[$n] ?? strtoupper(mb_substr(trim($v), 0, 2));
    }

    /** @return callable(array): array{0: string, 1: ?array, 2: ?string} */
    private static function analyseurOperations(int $asblId, array $options): callable
    {
        $compte = ComptaDepot::compte($asblId, (int) ($options['compte_id'] ?? 0));
        $categories = ['recette' => [], 'depense' => []];
        foreach (ComptaDepot::categories($asblId, null, true) as $c) {
            $categories[$c['sens']][normaliser_texte($c['libelle'])] = (int) $c['id'];
            if ($c['code_mar']) {
                $categories[$c['sens']]['code:' . $c['code_mar']] ??= (int) $c['id'];
            }
        }
        $defaut = [
            'recette' => in_array((int) ($options['categorie_recette'] ?? 0), $categories['recette'], true) ? (int) $options['categorie_recette'] : null,
            'depense' => in_array((int) ($options['categorie_depense'] ?? 0), $categories['depense'], true) ? (int) $options['categorie_depense'] : null,
        ];
        $vus = [];

        return static function (array $v) use ($asblId, $compte, $categories, $defaut, &$vus): array {
            if ($compte === null) {
                return ['erreur', null, t('import.erreur.compte')];
            }
            $erreurs = [];
            $date = self::lireDate($v['date'] ?? '');
            if ($date === null) {
                $erreurs[] = t('import.champ.date') . ' : ' . t('champ.date_invalide');
            }

            $sens = null;
            $montant = null;
            if (($v['montant'] ?? '') !== '') {
                $m = Montant::lire($v['montant'], true);
                if ($m !== null && Montant::centimes($m) !== 0) {
                    $sens = Montant::centimes($m) > 0 ? 'recette' : 'depense';
                    $montant = Montant::depuisCentimes(abs(Montant::centimes($m)));
                }
            } else {
                $r = ($v['montant_recette'] ?? '') !== '' ? Montant::lire(ltrim($v['montant_recette'], '+'), true) : null;
                $d = ($v['montant_depense'] ?? '') !== '' ? Montant::lire(ltrim($v['montant_depense'], '+'), true) : null;
                if ($r !== null && Montant::centimes($r) !== 0) {
                    [$sens, $montant] = ['recette', Montant::depuisCentimes(abs(Montant::centimes($r)))];
                } elseif ($d !== null && Montant::centimes($d) !== 0) {
                    [$sens, $montant] = ['depense', Montant::depuisCentimes(abs(Montant::centimes($d)))];
                }
            }
            if ($sens === null) {
                $erreurs[] = t('import.erreur.montant');
            }

            $categorieId = null;
            if ($sens !== null) {
                $saisie = $v['categorie'] ?? '';
                if ($saisie !== '') {
                    $categorieId = $categories[$sens][normaliser_texte($saisie)] ?? $categories[$sens]['code:' . trim($saisie)] ?? null;
                }
                $categorieId ??= $defaut[$sens];
                if ($categorieId === null) {
                    $erreurs[] = $saisie !== ''
                        ? t('import.erreur.categorie_inconnue', ['valeur' => $saisie])
                        : t('import.erreur.categorie_defaut', ['sens' => mb_strtolower(t('sens.' . $sens))]);
                }
            }

            $libelle = ($v['libelle'] ?? '') !== '' ? $v['libelle'] : (($v['tiers'] ?? '') !== '' ? $v['tiers'] : t('import.libelle_defaut'));
            $in = [
                'date_operation' => $date ?? '', 'sens' => $sens ?? '', 'compte_id' => (int) $compte['id'], 'montant' => $montant ?? '',
                'categorie_id' => $categorieId ?? 0, 'libelle' => mb_substr($libelle, 0, 255),
                'tiers' => mb_substr($v['tiers'] ?? '', 0, 200), 'reference_banque' => mb_substr($v['reference_banque'] ?? '', 0, 100),
            ];
            if ($erreurs !== []) {
                return ['erreur', $in, implode(' · ', $erreurs)];
            }
            [$o, $e] = Compta::validerOperation($asblId, $in);
            if ($e !== []) {
                $msgs = [];
                foreach ($e as $champ => $msg) {
                    $msgs[] = t('import.champ.' . $champ) . ' : ' . $msg;
                }
                return ['erreur', $in, implode(' · ', $msgs)];
            }

            $existant = ComptaDepot::doublon($asblId, $o['empreinte_doublon'], $o['reference_banque']);
            if ($existant !== null) {
                return ['doublon', $in, t('import.doublon.operation', ['numero' => $existant['numero_piece']])];
            }
            $cles = [$o['empreinte_doublon']];
            if ($o['reference_banque'] !== null) {
                $cles[] = 'ref:' . $o['reference_banque'];
            }
            foreach ($cles as $cle) {
                if (isset($vus[$cle])) {
                    return ['doublon', $in, t('import.doublon.fichier', ['ligne' => $vus[$cle]])];
                }
            }
            foreach ($cles as $cle) {
                $vus[$cle] = t('import.ligne_precedente');
            }
            return ['nouveau', $in, null];
        };
    }

    // ---- 3. Validation ------------------------------------------------------------------------------

    /** Réanalyse puis crée les lignes « nouveau ». @return array{0: ?array, 1: ?string} [compteurs, erreur] */
    public static function valider(int $asblId, int $importId, ?int $utilisateurId): array
    {
        $import = Depot::import($asblId, $importId);
        if ($import === null || $import['statut'] !== 'apercu' || $import['correspondances'] === null) {
            return [null, t('import.erreur.etat')];
        }
        $resultat = Database::transaction(static function () use ($asblId, $import, $importId, $utilisateurId): array {
            $compteur = self::analyser($asblId, $importId, $import['correspondances']);
            foreach (Depot::lignes($importId, 'nouveau') as $l) {
                if ($import['type'] === 'membres') {
                    [$id, $e] = Membres::creer($asblId, $l['donnees']);
                } else {
                    [$id, $e] = Compta::creerOperation($asblId, $l['donnees'], $utilisateurId, $importId);
                }
                if ($id === null) {
                    throw new \RuntimeException('Ligne ' . $l['numero_ligne'] . ' : ' . implode(' ', $e));
                }
                Depot::majLigne((int) $l['id'], $l['donnees'], 'nouveau', null, $id);
            }
            Depot::majImport($asblId, $importId, ['statut' => 'valide', 'valide_le' => maintenant()]);
            // RGPD : les données copiées du fichier ne sont plus utiles une fois importées.
            Database::requete('UPDATE import_lignes SET brut = ?, donnees = NULL WHERE import_id = ?', ['[]', $importId]);
            return $compteur;
        });
        Audit::journaliser('import.validation', 'imports', $importId, $resultat + ['type' => $import['type']], $asblId, $utilisateurId);
        return [$resultat, null];
    }

    public static function annuler(int $asblId, int $importId): bool
    {
        $import = Depot::import($asblId, $importId);
        if ($import === null || $import['statut'] !== 'apercu') {
            return false;
        }
        Depot::majImport($asblId, $importId, ['statut' => 'annule']);
        Database::requete('UPDATE import_lignes SET brut = ?, donnees = NULL WHERE import_id = ?', ['[]', $importId]);
        Audit::journaliser('import.annulation', 'imports', $importId, [], $asblId);
        return true;
    }
}
