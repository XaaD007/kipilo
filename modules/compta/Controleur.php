<?php
declare(strict_types=1);

namespace Kipilo\Module\Compta;

use Kipilo\Core\Auth;
use Kipilo\Core\Csv;
use Kipilo\Core\Droits;
use Kipilo\Core\Modules;
use Kipilo\Core\Montant;
use Kipilo\Core\PageIntrouvable;
use Kipilo\Core\Vue;
use Kipilo\Module\Asbl\Exercices;
use Kipilo\Module\Membres\Depot as MembresDepot;

final class Controleur
{
    /** Droits + module payant actif + paramètres par défaut. Renvoie l'id de l'ASBL. */
    private function acces(string $permission): int
    {
        Droits::exiger($permission);
        Modules::exiger('compta');
        $asblId = Droits::asblId();
        Compta::assurerParametres($asblId);
        return $asblId;
    }

    private function exerciceChoisi(int $asblId): array
    {
        $id = (int) ($_GET['exercice'] ?? $_POST['exercice_id'] ?? 0);
        $ex = $id ? MembresDepot::exercice($asblId, $id) : Exercices::courant($asblId);
        if ($ex === null) {
            throw new PageIntrouvable();
        }
        return $ex;
    }

    public function tableauDeBord(): void
    {
        $asblId = $this->acces('compta.voir');
        $exercice = Exercices::courant($asblId);
        $journal = Depot::journal($asblId, (int) $exercice['id']);
        Vue::afficher('compta/tableau', [
            'exercice'     => $exercice,
            'soldes'       => Compta::soldes($asblId, $exercice, date('Y-m-d')),
            'rapport'      => Compta::rapport($asblId, $exercice),
            'dernieres'    => array_slice(array_reverse($journal), 0, 8),
            'aDesComptes'  => Depot::comptes($asblId, true) !== [],
            'peutModifier' => Droits::peut('compta.modifier'),
        ], t('module.compta'));
    }

    // ---- Journal ------------------------------------------------------------------------------

    private function filtres(): array
    {
        $sens = (string) ($_GET['sens'] ?? '');
        return [
            'compte'    => (int) ($_GET['compte'] ?? 0),
            'categorie' => (int) ($_GET['categorie'] ?? 0),
            'sens'      => in_array($sens, Compta::SENS, true) ? $sens : '',
            'q'         => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
        ];
    }

    public function journal(): void
    {
        $asblId = $this->acces('compta.voir');
        $exercice = $this->exerciceChoisi($asblId);
        $f = $this->filtres();
        $operations = Depot::journal($asblId, (int) $exercice['id'], $f);
        $r = 0;
        $d = 0;
        foreach ($operations as $o) {
            if ($o['sens'] === 'recette') {
                $r += Montant::centimes($o['montant']);
            } elseif ($o['sens'] === 'depense') {
                $d += Montant::centimes($o['montant']);
            }
        }
        Vue::afficher('compta/journal', [
            'exercice'   => $exercice,
            'exercices'  => Exercices::liste($asblId),
            'operations' => $operations,
            'comptes'    => Depot::comptes($asblId),
            'categories' => Depot::categories($asblId),
            'filtres'    => $f,
            'totalRecettes' => Montant::depuisCentimes($r),
            'totalDepenses' => Montant::depuisCentimes($d),
            'peutModifier'  => Droits::peut('compta.modifier') && (int) $exercice['cloture'] === 0,
        ], t('compta.journal'));
    }

    public function journalExport(): void
    {
        $asblId = $this->acces('compta.voir');
        $exercice = $this->exerciceChoisi($asblId);
        $lignes = [];
        foreach (Depot::journal($asblId, (int) $exercice['id'], $this->filtres()) as $o) {
            $lignes[] = [
                $o['numero_piece'], date_fr($o['date_operation']), t('sens.' . $o['sens']),
                $o['compte'] . ($o['compte_destination'] ? ' → ' . $o['compte_destination'] : ''),
                $o['categorie'], $o['code_mar'], $o['libelle'], $o['tiers'], $o['reference_banque'],
                $o['sens'] === 'recette' ? Montant::pourSaisie($o['montant']) : '',
                $o['sens'] === 'depense' ? Montant::pourSaisie($o['montant']) : '',
                $o['sens'] === 'transfert' ? Montant::pourSaisie($o['montant']) : '',
            ];
        }
        Csv::envoyer('journal-' . $exercice['libelle'] . '.csv', [
            t('compta.piece'), t('compta.date'), t('compta.sens'), t('compta.compte'), t('compta.categorie'), t('compta.code'),
            t('compta.libelle'), t('compta.tiers'), t('compta.reference'), t('sens.recette'), t('sens.depense'), t('sens.transfert'),
        ], $lignes);
    }

    // ---- Saisie d'une opération -----------------------------------------------------------------

    public function formOperation(array $erreurs = [], ?array $v = null, ?array $operation = null): void
    {
        $asblId = $this->acces('compta.modifier');
        if ($operation === null && isset($_GET['id'])) {
            $operation = Depot::operation($asblId, (int) $_GET['id']);
            if ($operation === null) {
                throw new PageIntrouvable();
            }
        }
        if ($v === null) {
            $v = $operation !== null
                ? $operation + ['montant_saisie' => Montant::pourSaisie($operation['montant'])]
                : [
                    'date_operation' => (string) ($_GET['date'] ?? date('Y-m-d')),
                    'sens'           => (string) ($_GET['sens'] ?? 'depense'),
                    'compte_id'      => (int) ($_GET['compte'] ?? 0),
                ];
        } else {
            $v['montant_saisie'] = $v['montant'] ?? '';
        }
        Vue::afficher('compta/operation', [
            'erreurs'    => $erreurs,
            'v'          => $v,
            'operation'  => $operation,
            'comptes'    => Depot::comptes($asblId),
            'categories' => Depot::categories($asblId),
        ], $operation ? t('compta.modifier_operation') : t('compta.nouvelle_operation'));
    }

    public function enregistrerOperation(): void
    {
        $asblId = $this->acces('compta.modifier');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $operation = Depot::operation($asblId, $id);
            if ($operation === null) {
                throw new PageIntrouvable();
            }
            $erreurs = Compta::modifierOperation($asblId, $id, $_POST);
            if ($erreurs !== []) {
                $this->formOperation($erreurs, $_POST, $operation);
                return;
            }
            flash('succes', t('compta.operation_modifiee'));
            redirection(url('compta', 'journal', ['exercice' => Depot::operation($asblId, $id)['exercice_id']]));
        }

        [$nouvelId, $erreurs, $doublon] = Compta::creerOperation($asblId, $_POST, Auth::id());
        if ($nouvelId === null) {
            $this->formOperation($erreurs, $_POST);
            return;
        }
        $o = Depot::operation($asblId, $nouvelId);
        flash('succes', t('compta.operation_creee', ['numero' => $o['numero_piece'], 'exercice' => $o['exercice']]));
        if ($doublon !== null) {
            flash('info', t('compta.doublon_possible', ['numero' => $doublon['numero_piece']]));
        }
        if (($_POST['suite'] ?? '') === 'nouvelle') {
            redirection(url('compta', 'operation', ['date' => $o['date_operation'], 'sens' => $o['sens'], 'compte' => $o['compte_id']]));
        }
        redirection(url('compta', 'journal', ['exercice' => $o['exercice_id']]));
    }

    public function supprimer(): void
    {
        $asblId = $this->acces('compta.modifier');
        $o = Depot::operation($asblId, (int) ($_POST['id'] ?? 0));
        if ($o === null) {
            throw new PageIntrouvable();
        }
        $erreur = Compta::supprimerOperation($asblId, (int) $o['id']);
        flash($erreur === null ? 'succes' : 'erreur', t($erreur ?? 'compta.operation_supprimee'));
        redirection(url('compta', 'journal', ['exercice' => $o['exercice_id']]));
    }

    // ---- Comptes financiers et soldes d'ouverture ------------------------------------------------

    public function comptes(?string $erreur = null): void
    {
        $asblId = $this->acces('compta.voir');
        $exercice = $this->exerciceChoisi($asblId);
        Vue::afficher('compta/comptes', [
            'comptes'   => Depot::comptes($asblId),
            'exercice'  => $exercice,
            'exercices' => Exercices::liste($asblId),
            'ouvertures'=> Depot::soldesOuverture($asblId, (int) $exercice['id']),
            'erreur'    => $erreur,
            'peutModifier' => Droits::peut('compta.modifier'),
        ], t('compta.comptes'));
    }

    public function enregistrerCompte(): void
    {
        $asblId = $this->acces('compta.modifier');
        $id = (int) ($_POST['id'] ?? 0);
        $erreur = Compta::enregistrerCompte($asblId, $id ?: null, $_POST);
        if ($erreur !== null) {
            $this->comptes(t($erreur));
            return;
        }
        flash('succes', t('compta.compte_enregistre'));
        redirection(url('compta', 'comptes'));
    }

    public function solde(): void
    {
        $asblId = $this->acces('compta.modifier');
        $exercice = $this->exerciceChoisi($asblId);
        $erreur = Compta::definirSoldeOuverture($asblId, (int) ($_POST['compte_id'] ?? 0), (int) $exercice['id'], (string) ($_POST['montant'] ?? ''));
        flash($erreur === null ? 'succes' : 'erreur', t($erreur ?? 'compta.solde_enregistre'));
        redirection(url('compta', 'comptes', ['exercice' => $exercice['id']]));
    }

    // ---- Catégories ---------------------------------------------------------------------------

    public function categories(?string $erreur = null): void
    {
        $asblId = $this->acces('compta.voir');
        Vue::afficher('compta/categories', [
            'categories'   => Depot::categories($asblId),
            'erreur'       => $erreur,
            'peutModifier' => Droits::peut('compta.modifier'),
        ], t('compta.categories'));
    }

    public function enregistrerCategorie(): void
    {
        $asblId = $this->acces('compta.modifier');
        $id = (int) ($_POST['id'] ?? 0);
        $erreur = Compta::enregistrerCategorie($asblId, $id ?: null, $_POST);
        if ($erreur !== null) {
            $this->categories(t($erreur));
            return;
        }
        flash('succes', t('compta.categorie_enregistree'));
        redirection(url('compta', 'categories'));
    }

    // ---- Rapport et clôture ----------------------------------------------------------------------

    public function rapport(): void
    {
        $asblId = $this->acces('compta.voir');
        $exercice = $this->exerciceChoisi($asblId);
        Vue::afficher('compta/rapport', [
            'exercice'   => $exercice,
            'exercices'  => Exercices::liste($asblId),
            'r'          => Compta::rapport($asblId, $exercice),
            'asbl'       => Droits::asblActive(),
            'peutCloturer' => Droits::peut('compta.modifier'),
            'peutRouvrir'  => Droits::peut('asbl.modifier'),
        ], t('compta.rapport'));
    }

    public function rapportExport(): void
    {
        $asblId = $this->acces('compta.voir');
        $exercice = $this->exerciceChoisi($asblId);
        $r = Compta::rapport($asblId, $exercice);
        $lignes = [];
        foreach (['recettes' => 'sens.recette', 'depenses' => 'sens.depense'] as $cle => $libelle) {
            foreach ($r[$cle] as $l) {
                $lignes[] = [t($libelle), $l['code_mar'], $l['libelle'], Montant::pourSaisie($l['total'])];
            }
        }
        $lignes[] = [t('compta.total_recettes'), '', '', Montant::pourSaisie($r['total_recettes'])];
        $lignes[] = [t('compta.total_depenses'), '', '', Montant::pourSaisie($r['total_depenses'])];
        $lignes[] = [t('compta.resultat'), '', '', Montant::pourSaisie($r['resultat'])];
        foreach ($r['soldes'] as $s) {
            $lignes[] = [t('compta.solde_fin'), '', $s['compte']['libelle'], Montant::pourSaisie($s['solde'])];
        }
        Csv::envoyer('recettes-depenses-' . $exercice['libelle'] . '.csv', [t('compta.sens'), t('compta.code'), t('compta.categorie'), t('compta.montant')], $lignes);
    }

    public function cloturer(): void
    {
        $asblId = $this->acces('compta.modifier');
        $exercice = $this->exerciceChoisi($asblId);
        $erreur = Compta::cloturer($asblId, (int) $exercice['id']);
        flash($erreur === null ? 'succes' : 'erreur', t($erreur ?? 'compta.exercice_cloture'));
        redirection(url('compta', 'rapport', ['exercice' => $exercice['id']]));
    }

    public function rouvrir(): void
    {
        $asblId = $this->acces('asbl.modifier');
        $exercice = $this->exerciceChoisi($asblId);
        $erreur = Compta::rouvrir($asblId, (int) $exercice['id']);
        flash($erreur === null ? 'succes' : 'erreur', t($erreur ?? 'compta.exercice_rouvert'));
        redirection(url('compta', 'rapport', ['exercice' => $exercice['id']]));
    }
}
