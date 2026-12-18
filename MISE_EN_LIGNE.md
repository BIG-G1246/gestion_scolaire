# Mettre Gestion Scolaire en ligne gratuitement (InfinityFree) — version 9

Ce guide se fait **entièrement avec le navigateur et un logiciel gratuit (FileZilla)**. Aucune ligne de commande.
Durée : environ 1 heure. À la fin, l'application est visible partout dans le monde à une adresse comme
`https://bigg-ecole.infinityfreeapp.com`.

> **Important.** InfinityFree est parfait pour la **démonstration et la soutenance**. Pour un **client qui paie**,
> prenez un hébergeur payant (sauvegardes, assistance, pas de limites). Le changement se fait facilement :
> voir la dernière partie, « Changer d'hébergeur ».

---

## Ce qui a changé dans le code (version 9)

Chez XAMPP, le site s'ouvre par `/gestion_scolaire/public/`. Chez un vrai hébergeur, on fait pointer le domaine
directement sur `public/`, et tout le reste (`.env`, `app/`, `stockage/signatures/`…) est hors d'atteinte.

**InfinityFree ne permet pas ça** : tout le projet doit aller dans un seul dossier, `htdocs/`. Le fichier
`.htaccess` à la racine du projet a donc été modifié :

- toute adresse est envoyée **en coulisse** vers `public/` (on appelle ça une **réécriture d'URL** : le
  serveur change l'adresse en interne, le visiteur ne voit rien). `https://site/css/app.css` sert `public/css/app.css` ;
- une demande comme `https://site/.env` ou `https://site/stockage/signatures/cachet.png` est **refusée**
  (erreur 403 « Interdit ») : chaque dossier sensible a aussi son propre `.htaccess` « Require all denied »,
  c'est une **double protection** ;
- le HTTPS est forcé (le cadenas). InfinityFree fournit le certificat gratuitement pour ses sous-domaines.

Ces règles ont été testées sur un serveur Apache (le même logiciel qu'InfinityFree) : `.env`, `config/`,
`app/`, `sql/`, `stockage/` et les fichiers `.md` répondent tous 403. Sur votre PC avec XAMPP, rien ne change.

---

## Étape 1 — Récupérer les fichiers à jour

1. Allez sur `https://github.com/BIG-G1246/gestion_scolaire`.
2. Bouton vert **Code** → **Download ZIP**.
3. Faites un clic droit sur le ZIP → **Extraire tout**. Vous obtenez un dossier `gestion_scolaire-main`.
4. Copiez aussi, depuis `C:\xampp\htdocs\gestion_scolaire\`, le dossier **`stockage`** (photos et signatures)
   et le fichier **`.env`** dans ce nouveau dossier (ils ne sont pas sur GitHub, c'est voulu).

## Étape 2 — Créer le compte InfinityFree

1. Allez sur `https://www.infinityfree.com` → **Register**. Inscrivez-vous avec votre e-mail et confirmez-le.
2. Dans l'espace client, cliquez **Create Account** (créer un hébergement).
3. Choisissez **Subdomain** (sous-domaine gratuit). Tapez un nom, par exemple `bigg-ecole`, et choisissez
   l'extension proposée (ex. `infinityfreeapp.com`). Notez l'adresse complète.
   N'utilisez pas `www.` devant : le certificat HTTPS gratuit ne le couvre pas.
4. Validez. Le compte est prêt en quelques minutes. Ouvrez-le (**Manage**) : la page **Account details**
   affiche votre **nom d'utilisateur** (`if0_12345678`) et votre **mot de passe** (bouton **Show**).
   Notez-les : ils servent pour la base de données ET pour FileZilla.

## Étape 3 — Créer la base de données

1. Dans la page du compte, cliquez **Control Panel** (vPanel). Acceptez si on vous le demande.
2. Cherchez **MySQL Databases**. Tapez un nom, par exemple `gestion`, puis **Create Database**.
3. Notez les 4 informations affichées dans la liste :

| Information       | Exemple                    | Ligne du `.env`     |
|-------------------|----------------------------|---------------------|
| MySQL Host Name   | `sql123.infinityfree.com`  | `DB_HOTE`           |
| MySQL DB Name     | `if0_12345678_gestion`     | `DB_BASE`           |
| MySQL User Name   | `if0_12345678`             | `DB_UTILISATEUR`    |
| MySQL Password    | (mot de passe du compte)   | `DB_MOT_DE_PASSE`   |

> Sur XAMPP, on avait créé un utilisateur dédié `gs_app`. InfinityFree ne le permet pas : on utilise
> l'utilisateur fourni, qui n'a de toute façon accès qu'à vos bases.

## Étape 4 — Copier votre base XAMPP vers InfinityFree

**Exporter (sur votre PC)**
1. Démarrez XAMPP, ouvrez `http://localhost/phpmyadmin`.
2. Cliquez **gestion_scolaire** dans la colonne de gauche (important : la base, pas le serveur).
   **Une seule fois, avant le premier export** : onglet **SQL**, tapez `DROP VIEW IF EXISTS v_notes;` puis
   **Exécuter**. InfinityFree interdit les « vues » MySQL ; depuis la version 9, l'application n'en a
   plus besoin (le calcul est dans le code). Mettez d'abord à jour le code de XAMPP avec la version 9.
3. Onglet **Exporter** → méthode **Rapide**, format **SQL** → **Exporter**. Un fichier `gestion_scolaire.sql`
   est téléchargé. Il contient tout : tables, classes, élèves, comptes du personnel.
4. Ouvrez ce fichier avec le Bloc-notes et vérifiez qu'il n'y a **pas** de ligne `CREATE DATABASE` ni
   `USE gestion_scolaire;`. S'il y en a, supprimez ces lignes et enregistrez (InfinityFree les refuse).

**Importer (en ligne)**
1. Dans le vPanel, à côté de votre base, cliquez **Admin** (ou **phpMyAdmin**).
2. Onglet **Importer** → **Choisir un fichier** → votre `gestion_scolaire.sql` → **Importer** (en bas).
3. Message vert « Importation réussie » : c'est bon. Vos comptes et mots de passe sont les mêmes qu'en local.

## Étape 5 — Adapter le fichier `.env`

Ouvrez le `.env` copié à l'étape 1 avec le Bloc-notes et changez **seulement** ces lignes :

```
APP_ENV=production
BASE_URL=
FORCER_HTTPS=1
APP_URL=https://bigg-ecole.infinityfreeapp.com
CONTACT_EMAIL=votre.adresse@exemple.com
DB_HOTE=sql123.infinityfree.com
DB_BASE=if0_12345678_gestion
DB_UTILISATEUR=if0_12345678
DB_MOT_DE_PASSE=le-mot-de-passe-du-compte
```

- `BASE_URL=` reste **vide** (rien après le `=`).
- **Ne touchez pas à `CLE_SECRETE`** : elle sert à vérifier les bulletins déjà imprimés. Si vous la
  changez, les anciens codes de vérification ne marchent plus.

## Étape 6 — Envoyer les fichiers avec FileZilla

**Qu'est-ce que FTP ?** C'est un « tuyau » pour copier des fichiers de votre PC vers le serveur, comme un
copier-coller entre deux dossiers. FileZilla est le logiciel gratuit qui fait ce copier-coller.

1. Téléchargez **FileZilla Client** sur `https://filezilla-project.org` et installez-le.
2. Dans InfinityFree, page du compte → **FTP Details** : notez **FTP Hostname** (ex. `ftpupload.net`),
   **FTP Username** (`if0_12345678`), **FTP Password**, **Port** `21`.
3. Dans FileZilla, en haut : Hôte, Identifiant, Mot de passe, Port → **Connexion rapide**.
4. Menu **Serveur** → cochez **Forcer l'affichage des fichiers cachés** (pour voir `.env` et `.htaccess`).
5. À droite (le serveur), double-cliquez sur **htdocs**. Supprimez ce qu'il contient (`index2.html` etc.).
6. À gauche (votre PC), ouvrez le dossier `gestion_scolaire-main`. Sélectionnez **son contenu** :
   `app`, `bin`, `config`, `public`, `stockage`, `.htaccess`, `.env`.
   (Inutile d'envoyer `sql`, `.git` et les fichiers `.md`.)
7. Glissez-les dans `htdocs` à droite. Attendez que la file d'attente en bas soit vide (plusieurs minutes).

À la fin, `htdocs` doit contenir directement `app/`, `public/`, `.htaccess`, `.env`… et **pas** un dossier
`gestion_scolaire-main/` (sinon, déplacez son contenu d'un niveau).

## Étape 7 — Ouvrir le site

1. Ouvrez `https://bigg-ecole.infinityfreeapp.com`. Un sous-domaine neuf peut mettre de quelques minutes à
   quelques heures avant de répondre. Si « site introuvable », réessayez plus tard.
2. À la première visite, InfinityFree affiche parfois une courte page de vérification : c'est normal.
3. La page d'accueil s'affiche. Connectez-vous avec votre compte directeur (même mot de passe qu'en local,
   même double authentification si vous l'aviez activée).

## Étape 8 — Contrôle de sécurité (5 minutes, obligatoire)

Ouvrez ces adresses (avec votre sous-domaine). Chacune doit afficher **403 Forbidden** ou **404** :

- `https://bigg-ecole.infinityfreeapp.com/.env`
- `https://bigg-ecole.infinityfreeapp.com/config/config.php`
- `https://bigg-ecole.infinityfreeapp.com/stockage/signatures/`
- `https://bigg-ecole.infinityfreeapp.com/app/helpers.php`

Et `http://bigg-ecole.infinityfreeapp.com` (sans « s ») doit basculer tout seul en `https://`.

**Si l'une affiche du texte ou une image** : supprimez tout de suite le fichier `.env` du serveur avec
FileZilla et prévenez-moi avant de continuer.

## Problèmes fréquents

| Ce que vous voyez | Solution |
|-------------------|----------|
| « Le fichier .env est absent » | `.env` n'est pas dans `htdocs` : renvoyez-le (fichiers cachés affichés). |
| Erreur de connexion à la base | Une ligne `DB_…` du `.env` est fausse : comparez avec le vPanel (étape 3). |
| Page sans couleurs ni mise en forme | `BASE_URL` n'est pas vide dans le `.env`. |
| « Too many redirects » | Videz le cache du navigateur ; vérifiez que l'adresse commence par `https://` sans `www`. |
| `#1142 La commande 'CREATE VIEW' est interdite` | Faites le `DROP VIEW` de l'étape 4 sur XAMPP, videz la base en ligne (Structure → Tout cocher → Supprimer) et refaites l'import. |
| Import SQL refusé (« Access denied ») | Il reste une ligne `CREATE DATABASE` ou `USE …` dans le fichier. |

## Mettre à jour le site plus tard

- **Code modifié** : renvoyez seulement les fichiers changés avec FileZilla (glisser, puis « Écraser »).
  Ne renvoyez jamais votre `.env` de XAMPP par-dessus celui du serveur.
- **Fichier de migration SQL** (`sql/migration_….sql`) : importez-le dans le phpMyAdmin d'InfinityFree,
  **après avoir supprimé la ligne `USE gestion_scolaire;`** (le nom de la base est différent en ligne).

## Limites d'InfinityFree à connaître

- Pas d'envoi d'e-mails par PHP (l'application n'en envoie pas : aucun impact).
- Ressources limitées (nombre de visites et de calculs par jour) : suffisant pour une école de démonstration.
- Pas de sauvegarde garantie : exportez la base (phpMyAdmin → Exporter) chaque semaine.

---

## Changer d'hébergeur (quand un client le demande)

**Oui, c'est toujours possible**, à tout moment. L'application est du PHP + MySQL standard : elle fonctionne
chez **tous** les hébergeurs (o2switch, Hostinger, LWS, un serveur de l'école…). Rien ne vous attache à
InfinityFree. Un déménagement se fait en 5 étapes :

1. **Récupérer les données chez l'ancien hébergeur**
   - Base : phpMyAdmin → la base → **Exporter** → Rapide, SQL.
   - Fichiers : FileZilla → téléchargez `stockage/` (photos, signatures, cachets) et `.env`.
2. **Préparer le nouvel hébergeur** : créez une base MySQL et notez ses 4 informations (comme l'étape 3).
3. **Envoyer** : les fichiers par FTP (étape 6) et la base par Importer (étape 4).
4. **Adapter le `.env`** : nouvelles lignes `DB_…` et `APP_URL`. **Gardez la même `CLE_SECRETE`.**
5. **Le domaine** : si le client a son propre nom de domaine (ex. `monecole.cg`), changez chez le
   registraire les « serveurs DNS » pour ceux du nouvel hébergeur. L'adresse ne change pas pour les
   utilisateurs ; la bascule prend de quelques heures à 48 h. Gardez l'ancien site actif pendant ce temps.

Conseils pour un vrai client :
- Chez un hébergeur avec **cPanel**, faites pointer le domaine sur le dossier `public/` (« Racine du
  document ») : c'est encore plus sûr. `BASE_URL` reste vide dans les deux cas.
- Créez alors un utilisateur MySQL dédié avec seulement SELECT, INSERT, UPDATE, DELETE
  (voir `sql/securite_utilisateur_mysql.sql`), comme sur XAMPP.
- Faites le déménagement le soir ou le week-end, et prévenez l'école que le site sera en lecture seule
  pendant une heure (pas de saisie de notes pendant la copie).
- Le nom de domaine doit être **au nom du client** : il reste libre de changer d'hébergeur, et vous
  pouvez facturer chaque déménagement comme une prestation.
