<?php
declare(strict_types=1);

namespace Kipilo\Module\Import;

use Kipilo\Core\AccesRefuse;
use Kipilo\Core\Auth;
use Kipilo\Core\Droits;
use Kipilo\Core\Modules;
use Kipilo\Core\PageIntrouvable;
use Kipilo\Core\Validation;
use Kipilo\Core\Vue;
use Kipilo\Module\Compta\Compta;
use Kipilo\Module\Compta\Depot as ComptaDepot;
use Kipilo\Module\Membres\Depot as MembresDepot;

final class Controleur
{
    /** Droit d'importer ce type (membres : admin/secrétaire ; opérations : admin/trésorier + module compta). */
    private function exigerType(string $type): void
    {
        if (!in_array($type, Imports::TYPES, true)) {
            throw new PageIntrouvable();
        }
        Droits::exiger($type === 'membres' ? 'import.membres' : 'import.operations');
        if ($type === 'operations') {
            Modules::exiger('compta');
            Compta::assurerParametres(Droits::asblId());
        }
    }

    private function importOu404(): array
    {
        $i = Depot::import(Droits::asblId(), (int) ($_GET['id'] ?? $_POST['id'] ?? 0));
        if ($i === null) {
            throw new PageIntrouvable();
        }
        $this->exigerType($i['type']);
        return $i;
    }

    public function index(?string $erreur = null): void
    {
        $peutMembres = Droits::peut('import.membres');
        $peutOperations = Droits::peut('import.operations') && Modules::actif(Droits::asblId(), 'compta');
        if (!$peutMembres && !$peutOperations) {
            throw new AccesRefuse(t('erreur.acces_refuse'));
        }
        Vue::afficher('import/index', [
            'imports'        => Depot::imports(Droits::asblId()),
            'peutMembres'    => $peutMembres,
            'peutOperations' => $peutOperations,
            'erreur'         => $erreur,
        ], t('module.import'));
    }

    public function envoyer(): void
    {
        $type = (string) ($_POST['type'] ?? '');
        $this->exigerType($type);
        $f = $_FILES['fichier'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $this->index(t(($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE ? 'import.erreur.taille' : 'import.erreur.fichier'));
            return;
        }
        if (!preg_match('/\.(csv|txt)$/i', (string) $f['name'])) {
            $this->index(t('import.erreur.extension'));
            return;
        }
        [$id, $erreur] = Imports::creer(Droits::asblId(), $type, (string) $f['name'], (string) file_get_contents($f['tmp_name']), Auth::id());
        if ($id === null) {
            $this->index($erreur);
            return;
        }
        redirection(url('import', 'correspondances', ['id' => $id]));
    }

    public function formCorrespondances(): void
    {
        $import = $this->importOu404();
        if ($import['statut'] !== 'apercu') {
            redirection(url('import', 'apercu', ['id' => $import['id']]));
        }
        $asblId = Droits::asblId();
        $modeleId = (int) ($_GET['modele'] ?? 0);
        $modele = $modeleId ? Depot::modele($asblId, $modeleId) : null;
        $corr = $modele['correspondances'] ?? $import['correspondances'] ?? [
            'colonnes' => Imports::devinerCorrespondances($import['type'], $import['entetes']),
            'options'  => ['date_admission' => date('Y-m-d')],
        ];
        if ($modele !== null) {
            // Un modèle mémorise les noms de colonnes : on retrouve leur position dans ce fichier.
            $positions = [];
            foreach ((array) ($corr['colonnes_noms'] ?? []) as $champ => $nom) {
                $i = array_search($nom, $import['entetes'], true);
                if ($i !== false) {
                    $positions[$champ] = $i;
                }
            }
            $corr['colonnes'] = $positions;
        }
        Vue::afficher('import/correspondances', [
            'import'      => $import,
            'corr'        => $corr,
            'exemples'    => array_slice(Depot::lignes((int) $import['id'], null, 5), 0, 5),
            'modeles'     => Depot::modeles($asblId, $import['type']),
            'categoriesMembres' => $import['type'] === 'membres' ? MembresDepot::categories($asblId, true) : [],
            'comptes'     => $import['type'] === 'operations' ? ComptaDepot::comptes($asblId, true) : [],
            'categoriesCompta'  => $import['type'] === 'operations' ? ComptaDepot::categories($asblId, null, true) : [],
        ], t('import.correspondances'));
    }

    public function correspondances(): void
    {
        $import = $this->importOu404();
        $corr = [
            'colonnes' => (array) ($_POST['colonnes'] ?? []),
            'options'  => (array) ($_POST['options'] ?? []),
        ];
        $asblId = Droits::asblId();
        Imports::analyser($asblId, (int) $import['id'], $corr);

        $nomModele = Validation::texte($_POST['nom_modele'] ?? '', 100);
        if (!empty($_POST['memoriser']) && $nomModele !== null) {
            $noms = [];
            foreach ($corr['colonnes'] as $champ => $index) {
                if ($index !== '' && isset($import['entetes'][(int) $index])) {
                    $noms[$champ] = $import['entetes'][(int) $index];
                }
            }
            Depot::enregistrerModele($asblId, $import['type'], $nomModele, ['colonnes_noms' => $noms, 'options' => $corr['options']]);
            flash('succes', t('import.modele_enregistre', ['nom' => $nomModele]));
        }
        redirection(url('import', 'apercu', ['id' => $import['id']]));
    }

    public function apercu(): void
    {
        $import = $this->importOu404();
        $statut = (string) ($_GET['statut'] ?? '');
        $statut = in_array($statut, ['nouveau', 'doublon', 'erreur'], true) ? $statut : null;
        Vue::afficher('import/apercu', [
            'import' => $import,
            'lignes' => Depot::lignes((int) $import['id'], $statut, 300),
            'statut' => $statut,
        ], t('import.apercu'));
    }

    public function valider(): void
    {
        $import = $this->importOu404();
        [$r, $erreur] = Imports::valider(Droits::asblId(), (int) $import['id'], Auth::id());
        if ($erreur !== null) {
            flash('erreur', $erreur);
        } else {
            flash('succes', t('import.valide_ok', ['n' => $r['nouveau'], 'doublons' => $r['doublon'], 'erreurs' => $r['erreur']]));
        }
        redirection(url('import', 'apercu', ['id' => $import['id']]));
    }

    public function annuler(): void
    {
        $import = $this->importOu404();
        Imports::annuler(Droits::asblId(), (int) $import['id']);
        flash('info', t('import.annule'));
        redirection(url('import'));
    }
}
