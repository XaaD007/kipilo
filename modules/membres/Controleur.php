<?php
declare(strict_types=1);

namespace Kipilo\Module\Membres;

use Kipilo\Core\Auth;
use Kipilo\Core\Csv;
use Kipilo\Core\Droits;
use Kipilo\Core\Modules;
use Kipilo\Core\Montant;
use Kipilo\Core\PageIntrouvable;
use Kipilo\Core\Validation;
use Kipilo\Core\Vue;
use Kipilo\Module\Asbl\Exercices;
use Kipilo\Module\Compta\Compta;
use Kipilo\Module\Compta\Depot as ComptaDepot;

final class Controleur
{
    // ---- Liste ----------------------------------------------------------------------------

    private function filtres(): array
    {
        $statut = (string) ($_GET['statut'] ?? 'actifs');
        return [
            'statut'    => in_array($statut, ['actifs', 'anciens', 'tous'], true) ? $statut : 'actifs',
            'categorie' => (int) ($_GET['categorie'] ?? 0) ?: null,
            'q'         => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
        ];
    }

    public function liste(): void
    {
        Droits::exiger('membres.voir');
        $asblId = Droits::asblId();
        $f = $this->filtres();
        $exercice = Exercices::courant($asblId);
        Vue::afficher('membres/liste', [
            'membres'    => Depot::liste($asblId, $f['statut'], $f['categorie'], $f['q'], (int) $exercice['id'], date('Y-m-d')),
            'categories' => Depot::categories($asblId),
            'filtres'    => $f,
            'exercice'   => $exercice,
            'peutModifier' => Droits::peut('membres.modifier'),
            'peutCotisations' => Droits::peut('cotisations.voir'),
        ], t('module.membres'));
    }

    public function export(): void
    {
        Droits::exiger('membres.voir');
        $asblId = Droits::asblId();
        $f = $this->filtres();
        $lignes = [];
        foreach (Depot::liste($asblId, $f['statut'], $f['categorie'], $f['q'], null, date('Y-m-d')) as $m) {
            $p = Depot::membre($asblId, (int) $m['id']);
            $lignes[] = [
                $p['type'] === 'morale' ? $p['denomination'] : $p['nom'], $p['prenom'], $p['forme_legale'],
                $p['rue'], $p['code_postal'], $p['localite'], $p['pays'], $p['email'], $p['telephone'],
                $p['date_naissance'] ? date_fr($p['date_naissance']) : '', $p['categorie'],
                date_fr($p['date_admission']), date_fr($p['date_sortie']), $p['motif_sortie'] ? t('motif.' . $p['motif_sortie']) : '',
            ];
        }
        Csv::envoyer('membres-' . date('Y-m-d') . '.csv', [
            t('champ.nom') . ' / ' . t('champ.denomination'), t('champ.prenom'), t('champ.forme_legale'),
            t('champ.rue'), t('champ.code_postal'), t('champ.localite'), t('champ.pays'), t('champ.email'),
            t('champ.telephone'), t('champ.date_naissance'), t('membres.categorie'),
            t('membres.date_admission'), t('membres.date_sortie'), t('membres.motif_sortie'),
        ], $lignes);
    }

    // ---- Ajout / fiche / modification -------------------------------------------------------

    public function formAjouter(array $erreurs = [], ?array $v = null): void
    {
        Droits::exiger('membres.modifier');
        Vue::afficher('membres/ajouter', [
            'erreurs'    => $erreurs,
            'v'          => $v ?? ['type' => 'physique', 'pays' => 'BE', 'date_admission' => date('Y-m-d')],
            'categories' => Depot::categories(Droits::asblId(), true),
        ], t('membres.ajouter'));
    }

    public function ajouter(): void
    {
        Droits::exiger('membres.modifier');
        [$id, $erreurs] = Membres::creer(Droits::asblId(), $_POST);
        if ($id === null) {
            $this->formAjouter($erreurs, $_POST);
            return;
        }
        flash('succes', t('membres.ajoute'));
        redirection(url('membres', 'fiche', ['id' => $id]));
    }

    private function membreOu404(): array
    {
        $m = Depot::membre(Droits::asblId(), (int) ($_GET['id'] ?? $_POST['id'] ?? 0));
        if ($m === null) {
            throw new PageIntrouvable();
        }
        return $m;
    }

    public function fiche(): void
    {
        Droits::exiger('membres.voir');
        $asblId = Droits::asblId();
        $m = $this->membreOu404();
        $adhesions = Depot::adhesionsDe($asblId, (int) $m['personne_id']);
        $actif = null;
        foreach ($adhesions as $a) {
            if ($a['date_sortie'] === null) {
                $actif = $a;
            }
        }
        Vue::afficher('membres/fiche', [
            'm'           => $m,
            'adhesions'   => $adhesions,
            'aUneAdhesionActive' => $actif !== null,
            'cotisations' => Droits::peut('cotisations.voir') ? Depot::cotisationsMembre($asblId, (int) $m['id']) : null,
            'exercices'   => Exercices::liste($asblId),
            'categories'  => Depot::categories($asblId, true),
            'peutModifier'    => Droits::peut('membres.modifier'),
            'peutCotisations' => Droits::peut('cotisations.modifier'),
        ], nom_personne($m));
    }

    public function formModifier(array $erreurs = [], ?array $v = null): void
    {
        Droits::exiger('membres.modifier');
        $m = $this->membreOu404();
        $asblId = Droits::asblId();
        $categories = array_filter(Depot::categories($asblId), static fn ($c) => (int) $c['actif'] === 1 || (int) $c['id'] === (int) $m['categorie_id']);
        Vue::afficher('membres/modifier', [
            'erreurs'    => $erreurs,
            'v'          => $v ?? $m,
            'm'          => $m,
            'categories' => $categories,
        ], t('membres.modifier'));
    }

    public function modifier(): void
    {
        Droits::exiger('membres.modifier');
        $m = $this->membreOu404();
        $erreurs = Membres::modifier(Droits::asblId(), (int) $m['id'], $_POST);
        if ($erreurs !== []) {
            $this->formModifier($erreurs, $_POST + ['id' => $m['id']]);
            return;
        }
        flash('succes', t('membres.modifie'));
        redirection(url('membres', 'fiche', ['id' => $m['id']]));
    }

    // ---- Sortie et réadhésion ---------------------------------------------------------------

    public function formSortie(?string $erreur = null): void
    {
        Droits::exiger('membres.modifier');
        Vue::afficher('membres/sortie', ['m' => $this->membreOu404(), 'erreur' => $erreur], t('membres.sortie'));
    }

    public function sortie(): void
    {
        Droits::exiger('membres.modifier');
        $m = $this->membreOu404();
        $erreur = Membres::sortie(Droits::asblId(), (int) $m['id'], (string) ($_POST['date_sortie'] ?? ''), (string) ($_POST['motif_sortie'] ?? ''));
        if ($erreur !== null) {
            $this->formSortie(t($erreur));
            return;
        }
        flash('succes', t('membres.sortie_ok'));
        redirection(url('membres', 'fiche', ['id' => $m['id']]));
    }

    public function annulerSortie(): void
    {
        Droits::exiger('membres.modifier');
        $m = $this->membreOu404();
        $ok = Membres::annulerSortie(Droits::asblId(), (int) $m['id']);
        flash($ok ? 'succes' : 'erreur', t($ok ? 'membres.sortie_annulee' : 'membres.erreur.annulation'));
        redirection(url('membres', 'fiche', ['id' => $m['id']]));
    }

    public function readhesion(): void
    {
        Droits::exiger('membres.modifier');
        $m = $this->membreOu404();
        [$id, $erreur] = Membres::readhesion(Droits::asblId(), (int) $m['id'], $_POST);
        if ($erreur !== null) {
            flash('erreur', t($erreur));
            redirection(url('membres', 'fiche', ['id' => $m['id']]));
        }
        flash('succes', t('membres.readhesion_ok'));
        redirection(url('membres', 'fiche', ['id' => $id]));
    }

    // ---- Registre légal ---------------------------------------------------------------------

    /** null = historique complet ; sinon une date (par défaut aujourd'hui). */
    private function dateRegistre(): ?string
    {
        if (($_GET['vue'] ?? '') === 'historique') {
            return null;
        }
        return Validation::date((string) ($_GET['date'] ?? '')) ?? date('Y-m-d');
    }

    public function registre(): void
    {
        Droits::exiger('membres.voir');
        $date = $this->dateRegistre();
        Vue::afficher('membres/registre', [
            'membres' => Depot::registre(Droits::asblId(), $date),
            'date'    => $date,
            'asbl'    => Droits::asblActive(),
        ], t('registre.titre'));
    }

    public function registreExport(): void
    {
        Droits::exiger('membres.voir');
        $date = $this->dateRegistre();
        $lignes = [];
        foreach (Depot::registre(Droits::asblId(), $date) as $m) {
            $morale = $m['type'] === 'morale';
            $lignes[] = [
                $morale ? $m['denomination'] : $m['nom'],
                $morale ? '' : $m['prenom'],
                $morale ? $m['forme_legale'] : '',
                trim($m['rue'] . ', ' . $m['code_postal'] . ' ' . $m['localite'] . ($m['pays'] !== 'BE' ? ', ' . $m['pays'] : ''), ', '),
                date_fr($m['date_admission']), date_fr($m['admission_inscrite_le']),
                date_fr($m['date_sortie']), $m['motif_sortie'] ? t('motif.' . $m['motif_sortie']) : '', date_fr($m['sortie_inscrite_le']),
            ];
        }
        Csv::envoyer('registre-membres-' . ($date ?? 'historique') . '.csv', [
            t('registre.col.nom'), t('champ.prenom'), t('champ.forme_legale'), t('registre.col.adresse'),
            t('membres.date_admission'), t('registre.col.inscrit_le'), t('membres.date_sortie'),
            t('membres.motif_sortie'), t('registre.col.inscrit_le'),
        ], $lignes);
    }

    // ---- Catégories -------------------------------------------------------------------------

    public function categories(?string $erreur = null): void
    {
        Droits::exiger('membres.voir');
        Vue::afficher('membres/categories', [
            'categories'   => Depot::categories(Droits::asblId()),
            'erreur'       => $erreur,
            'peutModifier' => Droits::peut('membres.modifier'),
        ], t('categories.titre'));
    }

    public function enregistrerCategorie(): void
    {
        Droits::exiger('membres.modifier');
        $id = (int) ($_POST['id'] ?? 0);
        $erreur = Membres::enregistrerCategorie(
            Droits::asblId(),
            $id ?: null,
            (string) ($_POST['libelle'] ?? ''),
            !empty($_POST['membre_effectif']),
            $id ? !empty($_POST['actif']) : true
        );
        if ($erreur !== null) {
            $this->categories(t($erreur));
            return;
        }
        flash('succes', t('categories.enregistree'));
        redirection(url('membres', 'categories'));
    }

    // ---- Cotisations ------------------------------------------------------------------------

    private function exerciceChoisi(int $asblId): array
    {
        $id = (int) ($_GET['exercice'] ?? $_POST['exercice_id'] ?? 0);
        $ex = $id ? Depot::exercice($asblId, $id) : Exercices::courant($asblId);
        if ($ex === null) {
            throw new PageIntrouvable();
        }
        return $ex;
    }

    public function cotisations(array $erreursTarifs = []): void
    {
        Droits::exiger('cotisations.voir');
        $asblId = Droits::asblId();
        $exercice = $this->exerciceChoisi($asblId);
        $statut = (string) ($_GET['statut'] ?? '');
        $cotisations = Depot::cotisationsExercice($asblId, (int) $exercice['id']);
        $totaux = Cotisations::totaux($cotisations);
        if (in_array($statut, ['paye', 'partiel', 'impaye', 'exempte'], true)) {
            $cotisations = array_values(array_filter($cotisations, static fn ($c) => Cotisations::statut($c['montant_du'], $c['montant_paye']) === $statut));
        }
        Vue::afficher('membres/cotisations', [
            'exercice'    => $exercice,
            'exercices'   => Exercices::liste($asblId),
            'categories'  => Depot::categories($asblId),
            'tarifs'      => Depot::tarifs($asblId, (int) $exercice['id']),
            'cotisations' => $cotisations,
            'totaux'      => $totaux,
            'statut'      => $statut,
            'erreursTarifs' => $erreursTarifs,
            'peutModifier'  => Droits::peut('cotisations.modifier'),
        ], t('cotisations.titre'));
    }

    public function cotisationsExport(): void
    {
        Droits::exiger('cotisations.voir');
        $asblId = Droits::asblId();
        $exercice = $this->exerciceChoisi($asblId);
        $lignes = [];
        foreach (Depot::cotisationsExercice($asblId, (int) $exercice['id']) as $c) {
            $lignes[] = [
                nom_personne($c), $c['email'], $c['categorie'],
                Montant::pourSaisie($c['montant_du']), Montant::pourSaisie($c['montant_paye']),
                t('statut.' . Cotisations::statut($c['montant_du'], $c['montant_paye'])),
                date_fr($c['date_paiement']), $c['mode_paiement'] ? t('mode.' . $c['mode_paiement']) : '', $c['remarque'],
            ];
        }
        Csv::envoyer('cotisations-' . $exercice['libelle'] . '.csv', [
            t('champ.nom'), t('champ.email'), t('membres.categorie'), t('cotisations.du'), t('cotisations.paye'),
            t('cotisations.statut'), t('cotisations.date_paiement'), t('cotisations.mode'), t('cotisations.remarque'),
        ], $lignes);
    }

    public function tarifs(): void
    {
        Droits::exiger('cotisations.modifier');
        $asblId = Droits::asblId();
        $exercice = $this->exerciceChoisi($asblId);
        $erreurs = Cotisations::definirTarifs($asblId, (int) $exercice['id'], (array) ($_POST['tarif'] ?? []));
        if ($erreurs !== []) {
            $_GET['exercice'] = $exercice['id'];
            $this->cotisations($erreurs);
            return;
        }
        flash('succes', t('cotisations.tarifs_ok'));
        redirection(url('membres', 'cotisations', ['exercice' => $exercice['id']]));
    }

    public function generer(): void
    {
        Droits::exiger('cotisations.modifier');
        $asblId = Droits::asblId();
        $exercice = $this->exerciceChoisi($asblId);
        $r = Cotisations::generer($asblId, (int) $exercice['id']);
        flash('succes', t('cotisations.generees', ['n' => $r['creees']]));
        if ($r['sans_tarif'] > 0) {
            flash('info', t('cotisations.sans_tarif', ['n' => $r['sans_tarif']]));
        }
        redirection(url('membres', 'cotisations', ['exercice' => $exercice['id']]));
    }

    private function cotisationOu404(): array
    {
        $c = Depot::cotisation(Droits::asblId(), (int) ($_GET['id'] ?? $_POST['id'] ?? 0));
        if ($c === null) {
            throw new PageIntrouvable();
        }
        return $c;
    }

    public function formPaiement(array $erreurs = [], ?array $v = null): void
    {
        Droits::exiger('cotisations.modifier');
        $c = $this->cotisationOu404();
        $v ??= [
            'montant_du'    => Montant::pourSaisie($c['montant_du']),
            'montant_paye'  => Montant::centimes($c['montant_paye']) > 0 ? Montant::pourSaisie($c['montant_paye']) : Montant::pourSaisie($c['montant_du']),
            'date_paiement' => $c['date_paiement'] ?? date('Y-m-d'),
            'mode_paiement' => $c['mode_paiement'] ?? 'virement',
            'remarque'      => $c['remarque'],
        ];
        $asblId = Droits::asblId();
        $lienCompta = $c['operation_id'] === null && Droits::peut('compta.modifier') && Modules::actif($asblId, 'compta');
        Vue::afficher('membres/paiement', [
            'c'          => $c,
            'v'          => $v,
            'erreurs'    => $erreurs,
            'lienCompta' => $lienCompta,
            'comptes'    => $lienCompta ? ComptaDepot::comptes($asblId, true) : [],
        ], t('cotisations.paiement'));
    }

    public function paiement(): void
    {
        Droits::exiger('cotisations.modifier');
        $asblId = Droits::asblId();
        $c = $this->cotisationOu404();
        $erreurs = Cotisations::enregistrerPaiement($asblId, (int) $c['id'], $_POST);
        if ($erreurs !== []) {
            $this->formPaiement($erreurs, $_POST);
            return;
        }
        flash('succes', t('cotisations.paiement_ok'));

        // Option : créer la recette correspondante dans la comptabilité (montant nouvellement payé).
        $apres = Depot::cotisation($asblId, (int) $c['id']);
        $delta = Montant::centimes($apres['montant_paye']) - Montant::centimes($c['montant_paye']);
        if (!empty($_POST['creer_recette']) && $delta > 0 && $c['operation_id'] === null
            && Droits::peut('compta.modifier') && Modules::actif($asblId, 'compta')) {
            [$opId, $e] = Compta::recetteCotisation($asblId, (int) $c['id'], (int) ($_POST['compte_id'] ?? 0),
                Montant::depuisCentimes($delta), (string) $apres['date_paiement'], Auth::id());
            flash($opId !== null ? 'succes' : 'erreur', $opId !== null ? t('cotisations.recette_creee') : t('cotisations.recette_erreur', ['detail' => implode(' ', $e)]));
        }
        redirection(url('membres', 'cotisations', ['exercice' => $c['exercice_id']]));
    }

    public function ajouterCotisation(): void
    {
        Droits::exiger('cotisations.modifier');
        $m = $this->membreOu404();
        $erreur = Cotisations::ajouterPourMembre(Droits::asblId(), (int) $m['id'], (int) ($_POST['exercice_id'] ?? 0), (string) ($_POST['montant'] ?? ''));
        flash($erreur === null ? 'succes' : 'erreur', t($erreur ?? 'cotisations.ajoutee'));
        redirection(url('membres', 'fiche', ['id' => $m['id']]));
    }
}
