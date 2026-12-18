# Le Fût d'Amphi : intranet et extranet

Application PHP sans framework, en MVC (conventions du TD « MVC en PHP », étape 4), avec une base MariaDB/MySQL de 6 tables.

- **Intranet** (`public/intranet/`) : les employés du bar (Comptoir, Réserve, Coordination).
- **Extranet** (`public/extranet/`) : les représentants des cercles.

## Installer sur XAMPP (Windows)

1. Copier le contenu de `futamphi-code/` dans `C:\xampp\htdocs\futamphi`. Dans ce dossier, lancer `composer install` avec PHP 8.1 ou supérieur. Copier `config/config.exemple.php` vers `config/config.php` et adapter les paramètres locaux.
2. Démarrer Apache et MySQL dans XAMPP.
   - Dans une copie locale de `sql/02_donnees.sql`, remplacer `HASH_PHP_A_REMPLACER` par l’empreinte générée avec `password_hash($motDePasse, PASSWORD_DEFAULT)` pour les comptes de démonstration.
   - Dans une copie locale de `sql/03_compte_mysql.sql`, remplacer `MOT_DE_PASSE_MYSQL_A_REMPLACER` par un mot de passe unique et le reporter dans `config/config.php`. Garder ces copies hors du dépôt.
3. Ouvrir phpMyAdmin, onglet **Importer**, importer dans l'ordre :
   1. `sql/01_base.sql` (crée la base `futamphi` ; supprime l'ancienne si elle existe)
   2. `sql/02_donnees.sql` (35 employés, 6 représentants, 14 boissons, aucune commande)
   3. `sql/03_compte_mysql.sql` (compte MySQL `futamphi_app` utilisé par le PHP)
4. Créer le dossier `C:\futamphi_partage` (vide). Il remplace le partage du Windows Server.
5. Ouvrir :
   - intranet : http://localhost/futamphi/public/intranet/
   - extranet : http://localhost/futamphi/public/extranet/

Composer crée le dossier `vendor/` à partir de `composer.lock`.

## Connexion avec l'Active Directory

Par défaut (`'authentification' => 'ldap'` dans `config/config.php`), les comptes sont ceux de l'AD du Windows Server :

| Site | Qui peut entrer | Ce que l'appli lit dans l'AD |
|---|---|---|
| Intranet | membres de `GG_Comptoir`, `GG_Reserve` ou `GG_Coordination` | le département (groupe) et la fonction (OU : `Responsables`, `Referents`, `Membres`, `Permanents`) |
| Extranet | membres de `GG_Representants` (`OU=Externes,OU=Representants`) | le cercle (attribut `Company` / Société) |

À chaque connexion, l'appli recopie ces informations dans la base (tables `employe` et `representant`) : l'AD est la référence, la base garde une copie parce que les commandes et documents y font référence. Un nouveau compte créé dans l'AD peut donc se connecter tout de suite.

La connexion se fait en **LDAPS** (port 636) : Windows Server 2025 refuse les connexions LDAP simples non chiffrées (erreur « Strong(er) authentication required »).

**Pour que ça marche sur XAMPP :**

1. Sur le DC, lancer `Preparer-AD-Pour-Appli.ps1` (certificat LDAPS et vérifications).
2. Dans `C:\xampp\php\php.ini`, enlever le `;` devant `extension=ldap`, puis redémarrer Apache.
3. Depuis le PC : `Test-NetConnection 192.168.1.1 -Port 636` doit répondre `TcpTestSucceeded : True`.
4. Tester : `C:\xampp\php\php.exe outils\test_ad.php lmasson MOT_DE_PASSE_AD`.

Si l'AD n'est pas joignable, mettre `'authentification' => 'bdd'` : les comptes de la base (mot de passe choisi à l’installation) fonctionnent comme avant.

## Comment une page est construite (le chemin MVC)

Exemple : `index.php?action=commande&id=4` sur l'intranet.

1. `public/intranet/index.php` (contrôleur frontal) charge l'autoload de Composer et appelle `new Router('intranet')`.
2. `src/Router.php` démarre la session, vérifie le jeton CSRF des formulaires et la connexion, puis lit `?action=` dans un `switch`.
3. `src/Controller/Intranet/CommandeController.php` vérifie les droits et demande les données au modèle.
4. `src/Model/CommandeModel.php` exécute le SQL (toujours avec `prepare`) via `Model::executerRequete()`.
5. `src/View/Vue.php` remplit `templates/intranet/commande.php`, puis le gabarit `templates/intranet/gabarit.php`.
6. Si une `Exception` est levée n'importe où, le Router l'attrape et affiche `templates/intranet/erreur.php`.

Après un formulaire (POST), le contrôleur redirige vers une page (Post/Redirect/Get) avec un message.

## Les fichiers

```
public/intranet/index.php     contrôleur frontal de l'intranet (+ style.css)
public/extranet/index.php     contrôleur frontal de l'extranet (+ style.css)
src/Router.php                choisit le contrôleur selon ?action=
src/Config.php                lit config/config.php
src/Controller/Controller.php           classe mère : genererVue(), rediriger(), verifier()
src/Controller/ConnexionController.php  connexion / déconnexion (les deux sites)
src/Controller/Intranet/CommandeController.php  avancer une commande (tableau ACTIONS = qui fait quoi)
src/Controller/Intranet/StockController.php     stock et inventaire
src/Controller/Intranet/DocumentController.php  documents du partage
src/Controller/Extranet/CommandeController.php  commandes du représentant
src/Model/Model.php           classe mère : connexion PDO + executerRequete()
src/Model/*Model.php          une classe par table (le SQL est seulement ici)
src/View/Vue.php              génère les pages + petites aides (e(), date(), euros(), statut(), jeton())
src/Service/ActiveDirectory.php  connexion à l'AD en LDAPS : vérifie le mot de passe, lit groupes, OU et cercle
outils/test_ad.php            test de la connexion à l'AD en ligne de commande
src/Service/Partage.php       lit et écrit les fichiers dans le dossier partagé
src/Service/Pdf.php           crée le bon de retrait et la fiche de retour en PDF (librairie FPDF, installée par Composer)
templates/intranet/, templates/extranet/   les vues
sql/                          scripts de la base
docs/diagrammes/              MCD, MLD, cas d'utilisation, séquence
```

## La vie d'une commande

| Statut | Qui le fait avancer | Action |
|---|---|---|
| En attente | Coordination | confirme les quantités (pas plus que le disponible) |
| Confirmée | Réserve | commence la préparation (le cercle ne peut plus modifier ni annuler) |
| En préparation | Réserve | marque la commande prête |
| Prête | Comptoir | imprime le bon, enregistre le retrait (le stock baisse) ou « pas venu » |
| Retirée | Réserve | enregistre les caisses rendues complètes et ouvertes |
| Retour à valider | Responsable de la réserve | valide (les caisses complètes reviennent en stock, fiche de retour créée) |
| Retour validé | Coordination | clôture et rembourse les caisses complètes |
| Non retirée | Coordination | libère les caisses réservées |

Retrait et retour se font sur un créneau de 30 minutes pendant l'ouverture du bar : de 16h à 3h du matin (dernier créneau 02:30), fermé le dimanche. Le représentant choisit le jour d'ouverture puis l'heure ; un créneau après minuit tombe le lendemain (samedi 01:00 = nuit du samedi au dimanche). Vérifié côté serveur dans `src/Controller/Extranet/CommandeController.php` (`creneaux()`, `lireCreneau()`).

Le représentant peut modifier (la commande repasse « En attente ») ou annuler tant qu'elle est en attente ou confirmée.

Argent : caution = caisses retirées × prix ; remboursé = caisses rendues complètes × prix. Une caisse ouverte n'est pas remboursée.

## La sécurité (ce qu'on a vu au cours)

- **Injections SQL** : toutes les requêtes passent par `prepare()` + `execute()` (`Model::executerRequete`).
- **XSS** : tout texte affiché passe par `$this->e()` = `htmlspecialchars()`.
- **Mots de passe** : c'est l'Active Directory qui les vérifie (LDAPS, chiffré) ; l'appli ne les stocke pas. En mode secours `bdd`, seulement une empreinte `password_hash()`.
- **Injection LDAP** : le login est échappé avec `ldap_escape()` dans le filtre de recherche ; un mot de passe vide est refusé (sinon LDAP accepte une connexion anonyme).
- **Force brute** : `sleep(1)` après un mauvais mot de passe.
- **Sessions** : `session_regenerate_id()` à la connexion, `session_unset()` + `session_destroy()` à la déconnexion, une session différente par site.
- **CSRF** : un jeton aléatoire en session, recopié dans chaque formulaire (`$this->jeton()`), vérifié par le Router.
- **Droits** : vérifiés côté serveur dans les contrôleurs (`verifier()`), pas seulement en cachant les boutons. Un représentant ne voit que ses commandes.
- **Données reçues** : `(int)` sur les nombres, `strip_tags()` sur les textes, listes blanches (actions, catégories).
- **Upload** : liste blanche d'extensions (`strrchr`), taille max 5 Mo, nom de fichier nettoyé, `move_uploaded_file()`.
- **Compte MySQL** limité à SELECT, INSERT, UPDATE, DELETE sur la base `futamphi`.
- **Fichiers non publics** : seuls `public/intranet` et `public/extranet` sont servis ; `.htaccess` « Require all denied » dans `config`, `src`, `templates`, `sql`. `config.php` n'est pas sur Git (`.gitignore`).

## Passer sur le serveur Linux

Dans `config/config.php` : `'ldap_verifier_certificat' => true` (après avoir copié le certificat de Futamphi-CA sur le serveur) et `'dossier_documents' => '/mnt/partage_win'` (partage Windows monté en CIFS). Les vhosts HTTPS pointent sur `public/intranet` et `public/extranet`.
