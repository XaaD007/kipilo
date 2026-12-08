# Kipilo — plateforme de gestion d'ASBL belges

Application web **en français** pour gérer des ASBL belges. Plateforme **multi-ASBL** :
n'importe quel gérant d'ASBL peut s'inscrire et y enregistrer son ASBL. Une personne peut
gérer plusieurs ASBL ; les données de chaque ASBL sont **strictement séparées**.

L'utilisateur (Xavier) développe en local sur Windows 11, puis déploiera chez **Infomaniak**
(hébergement mutualisé). Toujours lui répondre en français, avec les **commandes exactes**
à taper à chaque étape, et lui poser les questions **une par une**.

---

## 1. Règles absolues

### Bases de données
- Deux bases locales :
  - `kipilo_test` : données inventées, pour Claude et les tests automatiques ;
  - `kipilo_reel` : vraies données de l'ASBL de Xavier.
- **Ne jamais lire, modifier ni vider `kipilo_reel`** sans l'accord explicite de Xavier,
  donné pour cette action précise.
- **Ne jamais lire ses fichiers d'export** (`C:\KipiloPrive\`) sans son accord explicite.
- Avant toute modification de la structure de `kipilo_reel` :
  1. donner le script de sauvegarde à lancer (`scripts/sauvegarder_reel.ps1`) ;
  2. fournir une migration qui **conserve les données** ;
  3. attendre son feu vert.
- Deux comptes MySQL distincts : `kipilo_test_user`, qui n'a de droits que sur `kipilo_test`,
  et `kipilo_reel_user`, qui n'a de droits que sur `kipilo_reel`. Les tests utilisent
  uniquement `kipilo_test_user`.
- Le lanceur de tests **refuse de démarrer** si la base connectée n'est pas `kipilo_test`.

### Git et données sensibles
- Jamais dans Git : `config/config.php`, mots de passe, données réelles, exports, sauvegardes,
  `storage/` (logs, mails, imports).
- Dépôt distant : **GitHub privé**. Vérifier `git status` avant chaque commit et chaque push.
- Données réelles et sauvegardes : **`C:\KipiloPrive\`**, en dehors de kDrive et du projet.

### En local
- **Aucun e-mail réel** : `Mailer` écrit les messages dans `storage/mails/`.
- **Aucune facture Peppol réelle** : le module Peppol utilise un pilote factice.
- Apache et MariaDB n'écoutent que sur **`127.0.0.1`** : le site est accessible uniquement
  depuis le PC.

### Bibliothèques externes
- PHP, HTML, CSS et JavaScript simples. **Aucun framework** (Laravel, Symfony…), **aucune
  étape de compilation**, pas de Composer obligatoire.
- Une bibliothèque externe seulement si elle est vraiment utile (PDF, e-mails, Peppol) :
  **demander à Xavier avant**, puis l'inclure dans le projet (`lib/`).
- V1 : aucune bibliothèque externe.

---

## 2. Sécurité (dès le départ, partout)

- Mots de passe hachés avec `password_hash()` / `password_verify()` (`PASSWORD_DEFAULT`).
- **Toutes** les requêtes SQL sont préparées (PDO, `ATTR_EMULATE_PREPARES = false`,
  `ERRMODE_EXCEPTION`). Jamais de concaténation de valeurs dans le SQL.
- Tout texte affiché est échappé avec le helper `e()` (`htmlspecialchars`, ENT_QUOTES, UTF-8).
- Jeton **CSRF** sur chaque formulaire et chaque action POST. Aucune modification par GET.
- **Droits vérifiés côté serveur** dans chaque action (`Droits::exiger('membres.modifier')`).
- **Séparation des ASBL** :
  - `asbl_id` provient **toujours de la session** (« ASBL active »), après vérification dans
    `utilisateur_asbl`. Il n'est jamais lu depuis un formulaire ni une URL.
  - Chaque requête sur une table métier filtre sur `asbl_id`.
  - Des tests vérifient qu'un utilisateur ne peut pas accéder aux données d'une autre ASBL.
- Sessions : cookies `HttpOnly`, `SameSite=Lax`, `Secure` en production,
  `session_regenerate_id()` à la connexion.
- Limitation des tentatives de connexion et d'inscription (par IP et par e-mail).
- Inscription confirmée par e-mail. Les jetons (confirmation, mot de passe oublié) sont
  stockés **hachés**, avec une date d'expiration.
- Fichiers sensibles inaccessibles depuis le web :
  - seul `public/` est exposé (racine du site Infomaniak) ;
  - `.htaccess` « deny all » dans chaque autre dossier, en ceinture de sécurité.
- Uploads (CSV) : contrôle de la taille et du type, stockage hors de `public/`, nom de fichier
  généré.
- En-têtes HTTP : `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Content-Security-Policy` stricte (pas de script inline).
- Données sensibles (numéro national, plus tard) : chiffrées en base avec `sodium` et visibles
  seulement par les rôles autorisés.
- `journal_audit` : qui a fait quoi, quand, sur quelle ASBL.

---

## 3. Organisation des dossiers

```
KIPILO/
├─ public/                 ← SEUL dossier exposé (racine du site)
│  ├─ index.php            point d'entrée unique : index.php?m=membres&a=liste
│  ├─ .htaccess
│  └─ assets/ css/ js/ img/
├─ app/                    ← parties communes, à un seul endroit
│  ├─ bootstrap.php  chargement commun (site, scripts, tests) + autoload
│  ├─ core/    Config, Database, Session, Auth, Droits, Csrf, Routeur, Vue,
│  │           Mailer, Audit, Limiteur, Migrations, AccesRefuse, PageIntrouvable, helpers.php
│  ├─ layout/  page.php (en-tête, menu, messages, pied), erreur.php
│  └─ lang/    fr.php  (tous les textes de l'interface ; nl.php plus tard)
├─ modules/                ← un dossier par module
│  ├─ utilisateurs/  accueil/  asbl/  superadmin/   (étapes 1-2)
│  ├─ membres/  compta/  import/                     (étapes 3 à 5 ; services Membres,
│  │                                                  Cotisations, Compta, Imports)
│  └─ (plus tard) factures/ mandats/ ag/ dons/ subsides/
│     chaque module : routes.php, Controleur.php, Depot.php (SQL),
│                     un service métier si besoin (ex. Comptes.php), vues/
├─ lib/                    bibliothèques externes validées (vide en V1)
├─ config/   config.exemple.php (dans Git) · config.php (HORS Git)
├─ database/ migrations/NNN_description.sql · donnees_test.php (données inventées)
├─ scripts/  migrer.php, reinitialiser_test.php, superadmin.php, sauvegarder_reel.ps1 (CLI)
├─ tests/    lanceur.php, outils.php + un fichier <module>_test.php par module
├─ storage/  logs/ mails/ imports/   (HORS Git, non accessible depuis le web)
├─ CLAUDE.md · README.md · .gitignore
```

### Conventions de code
- PHP ≥ 8.2, `declare(strict_types=1);`, UTF-8 sans BOM, fins de ligne LF.
- Noms en français, cohérents avec le domaine : `Membre`, `Cotisation`, `Depot`.
- Contrôleurs minces. Le SQL est uniquement dans les classes `Depot`. Les règles métier
  vont dans un service du module (ex. `Comptes`), qui ne touche pas à la session : testable.
- Les vues sont des fichiers PHP qui affichent seulement, avec `e()` partout.
- Navigation par `index.php?m=<module>&a=<action>`, sans réécriture d'URL (compatible avec
  tous les hébergements mutualisés).
- Classes : namespace `Kipilo\Core\X` (app/core/X.php) et `Kipilo\Module\<Module>\X`
  (modules/<module>/X.php), chargées automatiquement.
- Routes (`modules/<module>/routes.php`) : `'action' => ['acces' => ..., 'GET' => 'methode', 'POST' => 'methode']`.
  Accès : `invite` (non connecté), `public`, `connecte`, `superadmin`. Le routeur vérifie
  l'accès et le jeton CSRF de chaque POST ; les droits par ASBL se vérifient dans le contrôleur
  avec `Droits::exiger('permission')`.
- Dates et heures calculées en PHP (`maintenant()`, heure belge), jamais `NOW()` en SQL.
- Montants : `Montant::lire()` pour les saisies (« 1.234,56 »), `Montant::centimes()` pour
  calculer, `montant()` pour afficher. Exports : `Csv::envoyer()` (UTF-8 BOM, « ; », formules neutralisées).
- Lancer les tests avec Git Bash (`/c/xampp/php/php.exe tests/lanceur.php`) : PowerShell
  masque parfois les erreurs fatales. Fichiers CSV de test (inventés) : `tests/fixtures/`.
- Import : le fichier envoyé n'est jamais conservé ; les lignes brutes sont stockées le temps
  de l'aperçu puis effacées après validation ou abandon (RGPD).
- Exercices : `Exercices::assurerDate()` crée au besoin les exercices suivants ou précédents
  (import d'historique). Opérations acceptées de 1990 à aujourd'hui + 1 an.
- `Database::transaction()` est réentrante (une transaction déjà ouverte est réutilisée).
- Pas de script ni de style dans le HTML (CSP stricte) : tout dans `public/assets/`.
  Confirmation avant action : `<form data-confirmer="Message ?">`.
- Textes de l'interface via `t('cle')` (fichier `app/lang/fr.php`).
- Interface simple pour des bénévoles, d'abord pensée pour le téléphone (mobile first) :
  gros boutons, formulaires courts, messages clairs.
- Montants en `DECIMAL(12,2)` en base et traités comme des chaînes ou des centimes en PHP,
  **jamais de float**. Affichage à la belge : `1.234,56 €`.
- Dates en `DATE` / `DATETIME`, affichées au format `jj/mm/aaaa`.
- Structure de la base modifiée **uniquement par des migrations numérotées**
  (table `schema_migrations`).

---

## 4. Modèle de données

Règles générales : `utf8mb4`, InnoDB, clés étrangères. Chaque table métier possède une colonne
`asbl_id`, ainsi que `created_at` et `updated_at`.

| Table | Contenu principal |
|---|---|
| `utilisateurs` | e-mail (unique), mot_de_passe_hash, nom, prénom, email_confirme_le, actif, super_admin, derniere_connexion |
| `utilisateur_asbl` | utilisateur_id, asbl_id, role (`admin`, `tresorier`, `secretaire`, `lecteur`) |
| `asbl` | dénomination, numéro BCE (unique, contrôle modulo 97), adresse du siège, e-mail, IBAN (contrôle modulo 97), statut_tva (`non_assujettie`, `exemptee_art44`, `franchise`, `assujettie`), agreee_dons, exercice_debut_mois, exercice_debut_jour, suspendue |
| `exercices` | asbl_id, libellé (« 2025-2026 »), date_debut, date_fin, cloture |
| `invitations` | asbl_id, e-mail, rôle, jeton_hash, invite_par, expire_le (14 jours), acceptee_le, annulee_le. Seul le compte ayant cette adresse peut accepter. |
| `asbl_modules` | asbl_id, module, statut (`essai`, `payant`), date_debut, date_fin (NULL = sans fin). Seuls les modules payants y figurent. |
| `personnes` | asbl_id, type (physique/morale), nom, prénom ou dénomination, forme, adresse, e-mail, téléphone, date_naissance (facultative), notes |
| `categories_membre` | asbl_id, libellé, membre_effectif (oui/non), actif |
| `membres` | asbl_id, personne_id, categorie_id, date_admission, date_sortie, motif_sortie (`demission`, `exclusion`, `deces`, `autre`), inscrit_registre_le. Une nouvelle adhésion crée une nouvelle ligne : l'historique est conservé. |
| `tarifs_cotisation` | asbl_id, exercice_id, categorie_id, montant |
| `cotisations` | asbl_id, membre_id, exercice_id, montant_du, montant_paye, date_paiement, operation_id |
| `comptes_financiers` | asbl_id, type (`banque`, `caisse`), libellé, IBAN, actif |
| `soldes_ouverture` | compte_id, exercice_id, montant |
| `categories_compta` | asbl_id, sens (`recette`, `depense`), libellé, code_mar (plan comptable des associations, ex. 730 cotisations, 733 subsides), actif |
| `operations` | asbl_id, exercice_id, compte_id, date_operation, montant, sens, categorie_id, libellé, personne_id (tiers), numero_piece (séquentiel par exercice), reference_banque, empreinte_doublon, import_id, created_by. Non modifiable si l'exercice est clôturé. |
| `modeles_import` | asbl_id (NULL = modèle global, ex. xaadstudio), type (`membres`, `operations`), nom, correspondances (JSON), séparateur, encodage |
| `imports` | asbl_id, type, nom_fichier, empreinte_sha256, statut (`apercu`, `valide`, `annule`), nb_lignes, created_by |
| `import_lignes` | import_id, numero_ligne, donnees (JSON), statut (`nouveau`, `doublon`, `erreur`), message, cible_id |
| `journal_audit` | asbl_id, utilisateur_id, action, table_cible, cible_id, details (JSON), ip, created_at |
| `tentatives_connexion` | type (`connexion`, `inscription`, `mot_de_passe`), e-mail, ip, reussie, created_at |
| `jetons` | utilisateur_id, type (`confirmation`, `mot_de_passe`), jeton_hash, expire_le, utilise_le |
| `schema_migrations` | version, appliquee_le |

**Plus tard** : `mandats`, `ag`, `ag_presences`, `dons`, `attestations_fiscales`
(numéro national chiffré), `factures`, `facture_lignes`, `envois_peppol`, `subsides`.

### Exercice comptable
- Il est réglable par ASBL (mois et jour de début). Exemple : celle de Xavier commence le
  1er juin et finit le 31 mai.
- Les exercices sont générés à partir de ce réglage. Modifier le réglage n'affecte que les
  exercices futurs.

### Doublons à l'import
- Fichier déjà importé (même empreinte SHA-256 pour la même ASBL) : il est refusé.
- Membres : même e-mail, ou mêmes nom, prénom et date de naissance après normalisation
  (minuscules, sans accents ni espaces superflus).
- Opérations : même `reference_banque`, ou même combinaison
  (compte, date, montant, libellé normalisé).
- L'utilisateur voit toujours un **aperçu** (nouvelles lignes / doublons / erreurs) avant de
  valider. Rien n'est écrit avant la validation.

---

## 5. Première version (V1) — ordre des étapes

Avancer **module par module**. Pour chaque étape :
1. écrire le code et les tests (sur `kipilo_test`) ;
2. lancer les tests : `php tests/lanceur.php` ;
3. expliquer à Xavier **comment tester lui-même**, pas à pas, dans le navigateur ;
4. attendre sa validation avant de passer à l'étape suivante.

| Étape | Contenu |
|---|---|
| 0 | Installation : XAMPP limité à 127.0.0.1, `git init`, `.gitignore`, `config.php`, création des bases `kipilo_test` et `kipilo_reel` et des deux comptes MySQL, dossier `C:\KipiloPrive\`, script de sauvegarde, dépôt GitHub privé |
| 1 | Socle : base de données, mise en page mobile, CSRF, inscription avec confirmation par e-mail (fichier local), connexion et déconnexion, mot de passe oublié, limite de tentatives, rôles et droits, choix de l'ASBL active, journal d'audit, écran super-admin (ASBL et utilisateurs, suspension) |
| 2 | Fiche ASBL : création par un gérant inscrit (il en devient admin), modification, statut TVA, exercice comptable, génération des exercices, invitation d'autres utilisateurs avec un rôle |
| 3 | Membres : personnes, catégories (effectif/adhérent), admissions et sorties, **registre des membres** (consultation et export CSV), tarifs et cotisations par exercice, statut payé ou non payé |
| 4 | Compta simplifiée : comptes (banque, caisse), soldes d'ouverture, catégories (avec codes du plan comptable), journal des recettes et dépenses, numéros de pièce, soldes, totaux par catégorie, export CSV, clôture de l'exercice, lien entre cotisation et opération |
| 5 | Import CSV : envoi du fichier, détection du séparateur et de l'encodage, association des colonnes (manuelle ou par modèle), modèle xaadstudio, aperçu avec doublons et erreurs, validation, historique des imports. Pour les membres et les opérations. |

**Hors V1** : Factures, Peppol, Mandats, AG, Dons, Subsides, PDF, envoi réel d'e-mails,
double authentification (2FA), partie double, néerlandais.

**À obtenir de Xavier avant l'étape 5** : la ligne d'en-têtes de chaque export xaadstudio et
une ligne de valeurs **inventées**. Ne pas ouvrir ses vrais fichiers.

---

## 6. Rôles et droits

| Rôle (par ASBL) | Droits |
|---|---|
| `admin` | tout, y compris la fiche ASBL et la gestion des utilisateurs de l'ASBL |
| `tresorier` | compta, cotisations, dons, import d'opérations ; lecture des membres |
| `secretaire` | membres, registre, AG, mandats, import de membres ; lecture de la compta |
| `lecteur` | consultation seulement |
| super-admin (plateforme) | liste des ASBL et des utilisateurs, suspension. **N'accède pas aux données métier d'une ASBL sans en être membre.** |

---

## 6 bis. Offre commerciale (décidée le 08/12/2026)

- **Gratuit pour toute ASBL** : fiche ASBL, équipe (utilisateurs et rôles), module Membres
  (registre des membres, cotisations, import de membres).
- **Payants, par ASBL et par an** (jamais par utilisateur) : `compta`, `factures`, `dons`,
  `ag`, `mandats`, `subsides` (liste dans `Modules::PAYANTS`).
- **Essai gratuit de 30 jours** de tous les modules payants à la création de l'ASBL.
- Chaque contrôleur d'un module payant appelle `Modules::exiger('<module>')` en plus de
  `Droits::exiger(...)`. Les données restent conservées quand un module expire.
- Paiement en ligne : plus tard (prestataire type Mollie/Bancontact, accord de Xavier requis).
  À clarifier avant de vendre : quelle entité facture Kipilo (factures Peppol vers les ASBL assujetties).

## 7. Obligations belges (état au 08/12/2026)

Ces notes ne constituent pas un avis juridique. Revérifier sur la source officielle avant de
coder le module concerné.

- **Comptabilité** (CSA, art. 3:47 § 2 ; vérifié sur cnc-cbn.be) :
  - une ASBL est « petite » si elle ne dépasse pas plus d'**un** de ces critères :
    5 travailleurs, 391.000 € de recettes (hors recettes non récurrentes, hors TVA),
    1.562.000 € d'avoirs, 1.562.000 € de dettes ;
  - ces seuils valent pour les exercices commençant après le 31/12/2023 ;
  - une petite ASBL peut utiliser le modèle simplifié. Les autres tiennent une comptabilité
    en partie double et déposent leurs comptes à la BNB.
  - **À vérifier** : le détail exigé par l'arrêté royal du 29/04/2019 (journal des recettes et
    dépenses, état du patrimoine, dépôt au greffe).
- **Peppol** (efacture.belgium.be ; vérifié) :
  - obligatoire en B2B entre assujettis belges depuis le 01/01/2026 ;
  - non assujettie : pas concernée ;
  - uniquement des opérations exemptées (art. 44) : ni envoi ni réception obligatoires ;
  - franchise ou assujettie : doit envoyer **et** recevoir ;
  - B2C : pas d'obligation. B2G : obligatoire depuis le 01/03/2024 au-delà de 3.000 € HTVA ;
  - l'accès à Peppol passe obligatoirement par un prestataire (accès à demander à Xavier).
- **Dons** (SPF Finances ; vérifié) :
  - attestation pour un minimum de 40 € par an et par institution ;
  - réduction d'impôt de **30 %** pour les dons faits depuis le 01/01/2025 ;
  - seules les institutions **agréées** peuvent délivrer des attestations ;
  - fiches 281.71 introduites via Belcotax-on-web au plus tard le 28 février ;
  - numéro national du donateur requis pour les dons depuis 2024, à utiliser uniquement pour
    les attestations ;
  - nouveau format Belcotax (JSONL) à partir des revenus 2026.
- **Registre des membres** (CSA, art. 9:3 ; **texte officiel lu sur Justel le 08/12/2026**) :
  - l'organe d'administration tient au siège un registre des membres ;
  - contenu : nom, prénom, domicile ; personne morale : dénomination, forme légale, adresse du siège ;
  - toutes les décisions d'admission, de démission ou d'exclusion y sont inscrites
    « endéans les huit jours de la connaissance » de la décision ;
  - forme électronique possible (sur décision de l'organe d'administration) ;
  - tout membre peut le consulter au siège (demande écrite) ; les autorités y ont accès sans
    délai et peuvent en demander copies ou extraits (-> export CSV et impression) ;
  - § 2 : les membres adhérents sont définis par les statuts (hors registre légal).
  - Dans Kipilo : seules les catégories « membre effectif » forment le registre ; on garde la date
    de décision ET la date d'inscription au registre ; on ne supprime jamais une adhésion.
- **RGPD** (APD) :
  - les ASBL sont concernées ; registre des traitements (art. 30) à prévoir ;
  - minimisation des données, export des données d'une personne, anonymisation après les
    délais légaux, journal des accès.
- **À vérifier plus tard** : durée de conservation des pièces comptables, registre UBO des
  ASBL.

---

## 8. Environnement local et commandes

- XAMPP dans `C:\xampp` : PHP 8.2, MariaDB 10.4 (ne pas utiliser de fonction SQL plus récente
  que MariaDB 10.4). Apache et MariaDB écoutent uniquement sur 127.0.0.1.
- Hôte virtuel Apache (`C:\xampp\apache\conf\extra\httpd-vhosts.conf`) : http://localhost sert
  `public/` du projet (`Require local`). phpMyAdmin : http://localhost/phpmyadmin (root).
- Accès privés : `C:\KipiloPrive\acces-mysql.txt` et `mysql-reel.cnf` (jamais lus ni affichés
  sans raison). Copies d'origine des fichiers XAMPP modifiés : `*.orig`.
- Mails simulés : `storage/mails/*.eml`. Logs PHP : `storage/logs/php-erreurs.log`.
- Comptes inventés de `kipilo_test` : `*@kipilo.test`, mot de passe `kipilo-test-2026`
  (super, admin, tresorier, secretaire, lecteur, nouveau, nonconfirme, suspendu).
  ASBL inventées : « Les Amis du Parc » (exercice au 1er juin, tous modules payés),
  « Club Photo Namur » (essai terminé ; nouveau@ y est invité comme secrétaire),
  « ASBL Fermée (suspendue) ».
- Git : identité locale `XaaD007` (adresse noreply GitHub), dépôt privé
  https://github.com/XaaD007/kipilo (branche `main`).

```powershell
C:\xampp\php\php.exe tests\lanceur.php                 # tests (recrée kipilo_test à chaque fois)
C:\xampp\php\php.exe scripts\reinitialiser_test.php    # recrée kipilo_test avec les données inventées
C:\xampp\php\php.exe scripts\migrer.php --base=test    # migrations sur kipilo_test
C:\xampp\php\php.exe scripts\superadmin.php --base=test --email=...   # donner le rôle super-admin
# kipilo_reel : jamais sans l'accord de Xavier. Migration = sauvegarder_reel.ps1 puis
#   C:\xampp\php\php.exe scripts\migrer.php --base=reel --sauvegarde-faite
```

## 9. Avancement

- [x] Étape 0 – installation (08/12/2026)
- [x] Étape 1 – socle (validée par Xavier)
- [x] Étape 2 – fiche ASBL, exercices, équipe et invitations, offre (code et tests faits, à tester par Xavier)
- [x] Étape 3 – membres, registre légal, catégories, cotisations (code et tests faits, à tester par Xavier)
  Xavier a demandé d'enchaîner les étapes et de tout vérifier en bloc.
- [x] Étape 4 – compta simplifiée : comptes, soldes d'ouverture, catégories (codes du plan
  comptable), journal, transferts, rapport recettes/dépenses, clôture avec report des soldes,
  recette créée depuis un paiement de cotisation (à tester par Xavier)
- [x] Étape 5 – import CSV générique (membres, opérations) : correspondance des colonnes devinée,
  modèles mémorisés, aperçu, doublons, validation en une transaction (à tester par Xavier)
  **Reste à faire** : modèle commun « xaadstudio » (`modeles_import`, asbl_id NULL) dès que
  Xavier fournit les en-têtes de ses exports (sans données réelles).
- [ ] `kipilo_reel` : structure pas encore créée. Xavier lance lui-même la sauvegarde puis
  `migrer.php --base=reel --sauvegarde-faite`, et passe `'base' => 'reel'` dans config.php.

À faire plus tard (noté en route) : page « politique de confidentialité » liée à l'inscription
(RGPD), envoi réel des e-mails en production, double authentification.
