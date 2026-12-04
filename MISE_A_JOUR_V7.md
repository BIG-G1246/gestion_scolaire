# Mise à jour 7 : sécurité avant la mise en ligne

Cette version corrige tous les points de l'audit de sécurité. Elle ne change presque rien à l'utilisation de tous les jours, mais elle **change l'installation** : il faut créer un fichier `.env` et un utilisateur MySQL. Suivez la partie 1 dans l'ordre, sans sauter d'étape.

---

## 1. Installation pas à pas (sur votre PC, avec XAMPP)

### Étape 1 : faire une sauvegarde

1. XAMPP Control Panel : démarrez **Apache** et **MySQL**.
2. Ouvrez http://localhost/phpmyadmin > cliquez sur la base `gestion_scolaire` > onglet **Exporter** > **Exporter**. Gardez le fichier `.sql` obtenu.
3. Copiez le dossier `C:\xampp\htdocs\gestion_scolaire` ailleurs (par exemple sur le Bureau, renommé `gestion_scolaire_v6`).

### Étape 2 : copier les nouveaux fichiers

1. Sur github.com/BIG-G1246/gestion_scolaire : bouton vert **Code** > **Download ZIP**.
2. Ouvrez le ZIP, entrez dans `gestion_scolaire-main`, copiez **tout son contenu** dans `C:\xampp\htdocs\gestion_scolaire` et acceptez de remplacer les fichiers.
3. Les fichiers qui commencent par un point (`.htaccess`, `.env.exemple`, `.gitignore`) sont parfois cachés par Windows. Dans l'Explorateur : menu **Affichage** > cochez **Éléments masqués**. Vérifiez que `C:\xampp\htdocs\gestion_scolaire\.htaccess` existe bien.

### Étape 3 : mettre à jour la base

XAMPP Control Panel > bouton **Shell**, puis tapez :

```
mysql -u root --default-character-set=utf8mb4 < C:\xampp\htdocs\gestion_scolaire\sql\migration_v7_securite.sql
```

Aucun message = réussi. Le script peut être relancé sans danger.

### Étape 4 : créer le fichier `.env` (clé secrète et mot de passe MySQL)

Dans le même Shell :

```
cd C:\xampp\htdocs\gestion_scolaire
C:\xampp\php\php.exe bin\installer.php
```

Le programme pose des questions. Appuyez simplement sur **Entrée** pour garder la valeur proposée entre crochets (c'est ce qu'il faut sur votre PC). Pour « Mot de passe MySQL », appuyez aussi sur Entrée : il en invente un très solide.

À la fin, il affiche quatre lignes qui commencent par `CREATE USER`, `ALTER USER`, `GRANT` et `FLUSH`. **Sélectionnez-les et copiez-les** (clic droit > Marquer dans la fenêtre noire, puis Entrée).

### Étape 5 : créer l'utilisateur MySQL dédié

1. http://localhost/phpmyadmin > onglet **SQL** (en haut, pas dans une base).
2. Collez les quatre lignes, cliquez **Exécuter**.

C'est fini. Ouvrez http://localhost/gestion_scolaire/public/ : la page de connexion s'affiche.

> Si vous voyez « Installation incomplète », lisez le message : il dit ce qui manque (fichier `.env` absent, clé secrète…).
> Si vous voyez « Base indisponible », le mot de passe de l'étape 5 ne correspond pas à celui du `.env` : relancez l'étape 4 puis l'étape 5.

### Étape 6 : vérifier que le code n'est plus visible depuis le navigateur

Ces adresses doivent maintenant afficher **Forbidden / Accès interdit** :

- http://localhost/gestion_scolaire/sql/migration_v5_congo.sql
- http://localhost/gestion_scolaire/MISE_A_JOUR_V5.md
- http://localhost/gestion_scolaire/config/config.php
- http://localhost/gestion_scolaire/.env

Et http://localhost/gestion_scolaire/ doit vous envoyer vers l'application.

### Étape 7 : photos des élèves

Les nouvelles photos vont dans `stockage\photos\` (protégé). Les anciennes, dans `public\uploads\`, s'affichent encore, mais déplacez-les : coupez tous les fichiers `photo_….jpg` de `public\uploads\` et collez-les dans `stockage\photos\`. Ne touchez pas au fichier `.htaccess`.

### Étape 8 : redonner les accès

- **Étudiants de démonstration** : le mot de passe connu de tous (`etudiant2026`) a été **retiré**. Pour la présentation, connectez-vous en directeur > Étudiants > bouton 🔑 > donnez un mot de passe provisoire (exemple : `Demo2026soutenance`). À sa première connexion, l'étudiant devra en choisir un nouveau.
- **Directeur** : allez dans **⚙️ Mon compte** (en bas du menu), changez votre mot de passe si besoin et activez la **double authentification** (voir partie 2.6).

---

## 2. Ce qui a changé, point par point (et comment ça marche)

### 2.1 Utilisateur MySQL dédié (point 1)

**Avant** : l'application se connectait à MySQL en `root`, sans mot de passe. `root` peut tout faire : supprimer toutes les bases, créer des comptes, lire d'autres bases.

**Maintenant** : l'application utilise `gs_app`, qui n'a que quatre droits sur la seule base `gestion_scolaire` : **SELECT** (lire), **INSERT** (ajouter), **UPDATE** (modifier), **DELETE** (supprimer une ligne). Il ne peut ni supprimer une table (`DROP`), ni modifier leur structure (`ALTER`), ni créer de compte.

C'est le **principe du moindre privilège** : chaque programme reçoit seulement les droits dont il a besoin. Si un pirate trouvait une faille, il serait enfermé dans ces quatre droits.

Les migrations (`sql\migration_….sql`) continuent d'être lancées en `root`, par vous, depuis le Shell ou phpMyAdmin. En production, l'application **refuse de démarrer** si on lui donne `root` ou un mot de passe de moins de 12 caractères.

### 2.2 Le fichier `.env` et la clé secrète (points 3 et 16)

**Avant** : `config/config.php` contenait le mot de passe MySQL et la clé secrète, et il était envoyé sur GitHub. Le dépôt est public : n'importe qui pouvait lire la clé et fabriquer de faux codes de vérification de bulletin.

**Maintenant** :

- `config/config.php` ne contient **plus aucun secret**. Il lit les réglages dans un fichier `.env` à la racine du projet.
- `.env` est listé dans `.gitignore` : Git l'ignore, il ne part **jamais** sur GitHub. Le fichier `.env.exemple` (sans secret) montre seulement à quoi il ressemble.
- `bin/installer.php` génère la clé avec `random_bytes(32)` : 32 octets tirés au hasard par le système, écrits en 64 caractères. Il y a 2^256 possibilités, impossibles à deviner. Chaque école a donc sa propre clé.
- L'application **refuse de démarrer** si la clé est absente, fait moins de 32 caractères ou est l'ancienne clé connue (`changez-moi-…`).

Conséquence : les codes de vérification imprimés sur des bulletins **avant** cette mise à jour ne sont plus valides, car ils ont été calculés avec l'ancienne clé. Réimprimez les bulletins dont vous avez besoin.

**Comment marche le code de vérification (HMAC)** : le code d'un bulletin est `HMAC-SHA256(matricule | période | moyenne, clé secrète)`. Sans la clé, impossible de calculer le bon code. Si quelqu'un change la moyenne sur un faux bulletin, le code ne correspond plus.

Contenu du fichier `.env` :

| Réglage | Rôle |
|---|---|
| `APP_ENV` | `local` (votre PC) ou `production` (en ligne) |
| `BASE_URL` | `/gestion_scolaire/public` sur XAMPP, vide en ligne |
| `EDITION` | `demo`, `finale` ou `premium` (remplace la ligne de `config.php`) |
| `NOM_ECOLE`, `VILLE_ECOLE` | affichés sur les bulletins et le portail |
| `FORCER_HTTPS` | `0` sur XAMPP, `1` en ligne (voir 2.8) |
| `DB_…` | connexion MySQL (utilisateur dédié) |
| `CLE_SECRETE` | clé des codes de vérification |

### 2.3 Comptes de démonstration (point 2)

- `sql/migration_v5_congo.sql` ne donne **plus de mot de passe** aux élèves de démonstration (le générateur `bin/generer_migration_v5.php` a été corrigé de la même façon).
- `sql/migration_v7_securite.sql` retire le mot de passe `etudiant2026` à tous les comptes qui l'ont encore.
- `MISE_A_JOUR_V5.md` ne mentionne plus ce mot de passe.
- **Livraison à une vraie école** : après l'installation, exécutez `sql/nettoyage_donnees_demo.sql` dans phpMyAdmin. Il supprime les 29 élèves de démonstration et leurs données, et garde les classes, matières et emplois du temps. Attention : c'est irréversible, ne le faites pas sur votre base de soutenance.

### 2.4 Anti brute-force sur la connexion (points 5, 15 et 18)

Le **brute-force**, c'est un robot qui essaie des milliers de mots de passe à la suite.

- **Nouvelle table `tentatives`** : chaque échec de connexion y est écrit, avec l'identifiant visé et l'adresse IP. On stocke en **base de données**, pas dans la session : un robot peut jeter son cookie à chaque essai, mais il ne peut pas effacer notre table.
- **Par identifiant**, après 5 échecs : attente de 1 minute, puis 2, 4, 8, 16, 32 et enfin 60 minutes. C'est un **délai croissant** : un humain qui se trompe attend une minute, mais un robot devient trop lent pour être utile.
- **Par adresse IP** : 20 échecs en 15 minutes, tous identifiants confondus, bloquent cette adresse 15 minutes.
- Une connexion réussie efface les échecs de ce compte. Le directeur peut aussi débloquer un compte avec « Réinitialiser » (voir 2.6).
- **Temps de réponse identique** (point 15) : `password_verify` prend environ 50 ms. Avant, il n'était exécuté que si le compte existait, donc une réponse rapide voulait dire « ce compte n'existe pas ». Maintenant, si le compte n'existe pas, on vérifie quand même le mot de passe contre un faux hash (`HASH_FACTICE`). Toutes les réponses prennent le même temps.
- **Règles des mots de passe** (point 18), communes à tous les comptes (fonction `erreurs_mot_de_passe` dans `app/securite.php`) :
  - au moins 10 caractères, au moins une lettre et un chiffre ;
  - pas de mot de passe courant (`123456789`, `azerty123`, `motdepasse`, `brazzaville`…) ;
  - pas l'identifiant, le matricule, le nom ni le prénom ;
  - pas de caractères tous identiques (`aaaaaaaaaa`).

### 2.5 Portail public des résultats (points 4 et 10)

**Avant** : il suffisait du matricule, et les matricules se suivent (`E2026001`, `E2026002`…). Un robot pouvait récupérer les résultats de tous les élèves, qui sont des mineurs.

**Maintenant** :

1. **Code d'accès secret** : chaque élève a un code de 8 caractères (exemple `K7QM4TXA`), tiré au hasard avec `random_int`, le générateur sûr de PHP. Il y a environ 850 milliards de codes possibles. Le code est affiché :
   - sur la **fiche de l'élève** (personnel), avec un bouton « Nouveau code » si le code est perdu ou a circulé ;
   - dans l'**espace étudiant**, pour que l'élève le donne à ses parents.
   Il faut le matricule **et** le code. Si l'un des deux est faux, le message est le même (« Matricule ou code d'accès incorrect ») : on ne révèle pas quels matricules existent.
2. **Limite par adresse IP, en base** : 10 recherches par tranche de 10 minutes. Avant, la limite était dans la session, et un robot sans cookie la contournait.
3. **Limite par matricule** : 5 codes faux pour un même matricule en 1 heure bloquent ce matricule pendant 1 heure, même si les essais viennent de plusieurs adresses IP.
4. **Question anti-robot (CAPTCHA simple)** : « Combien font sept plus quatre ? ». La réponse est gardée dans la session et ne sert qu'une fois. Elle arrête les robots simples. Ce n'est pas un reCAPTCHA de Google : celui-ci demanderait un compte Google et enverrait les visiteurs chez Google. Ici, la vraie protection, c'est le code d'accès.
5. **Matricules non séquentiels** : à l'inscription, le formulaire propose un matricule au hasard (exemple `E26K7Q4M`). Vous pouvez toujours taper le vôtre.
6. **Journal du directeur** (point 10) : on n'écrit plus une ligne par recherche. Une seule ligne est écrite quand une adresse IP atteint la limite. La table `tentatives` se vide toute seule des lignes de plus d'un jour.
7. **Vérification d'un bulletin (Premium)** : c'est maintenant un onglet à part, « Vérifier un bulletin ». Une école ou un employeur tape le matricule, la période et le code imprimé. La réponse est « authentique » (avec le nom et la moyenne à comparer au papier) ou « invalide ». Le code d'accès de l'élève n'est pas demandé, puisque celui qui vérifie a le bulletin en main.

### 2.6 Comptes : accès étudiants, Mon compte, double authentification, sessions (points 6, 12 et 13)

- **Accès des étudiants réservé au directeur** (point 6) : les pages `acces` et `acces_enregistrer` utilisent `exiger_admin()`. La secrétaire ne voit plus le bouton 🔑. On ne peut plus donner d'accès à une inscription en attente ou refusée.
- **Mot de passe provisoire** : un mot de passe donné par le directeur (à un étudiant ou à un membre du personnel) est marqué `mdp_a_changer = 1`. À la connexion suivante, la personne est envoyée sur **Mon compte** et ne peut rien faire d'autre avant d'avoir choisi son propre mot de passe. Le directeur ne connaît donc jamais le mot de passe définitif : c'est l'équivalent d'un lien de première connexion.
- **⚙️ Mon compte** (en bas du menu, pour tous) :
  - changer son mot de passe (l'ancien est demandé) ;
  - **Déconnecter partout** : ferme toutes ses sessions ouvertes sur d'autres ordinateurs ou téléphones ;
  - **double authentification** (personnel, conseillée au directeur).
- **Double authentification (TOTP)** : c'est le système de Google Authenticator.
  1. Le serveur crée un secret au hasard et vous l'affiche. Vous le tapez une fois dans l'application du téléphone.
  2. Toutes les 30 secondes, le téléphone et le serveur calculent chacun `HMAC-SHA1(secret, heure ÷ 30)` et en tirent un code à 6 chiffres. Si les deux codes sont égaux, c'est bien votre téléphone.
  3. À la connexion, après le mot de passe, le code est demandé. Un pirate qui a volé le mot de passe ne peut pas entrer sans le téléphone.

  Pour l'activer : Mon compte > Double authentification > mot de passe > **Activer**. Installez **Google Authenticator** ou **Microsoft Authenticator**, touchez « + » > « Saisir une clé de configuration », recopiez la clé affichée, puis tapez le code à 6 chiffres. Le code est calculé dans `app/securite.php` (`totp_code`, norme RFC 6238), sans bibliothèque externe.
- **Récupération** :
  - un secrétaire a perdu son mot de passe ou son téléphone : 🔐 Comptes du personnel > **Réinitialiser**. Le directeur donne un mot de passe provisoire, la double authentification est retirée, les sessions sont fermées et le blocage est levé ;
  - un étudiant : bouton 🔑 (directeur) ;
  - **le directeur lui-même** : dans le Shell de XAMPP, `C:\xampp\php\php.exe bin\creer_membre.php`, tapez son identifiant, répondez `oui`, puis donnez un nouveau mot de passe.
  - Il n'y a pas de « mot de passe oublié » par e-mail, car XAMPP n'envoie pas d'e-mails. On pourra l'ajouter chez l'hébergeur.
- **Expiration du mot de passe** : volontairement absente. Les recommandations actuelles (ANSSI, NIST) disent qu'obliger à changer tous les 3 mois pousse à choisir `Ecole2026!` puis `Ecole2027!`. On change seulement en cas de doute, avec « Réinitialiser » ou « Déconnecter partout ».
- **Sessions** (points 13 et 14) :
  - 20 minutes sans activité = déconnexion (comme avant) ;
  - **8 heures au maximum**, même si on reste actif ;
  - colonne `version_session` : « Déconnecter partout », un changement de mot de passe ou une réinitialisation l'augmentent de 1. À chaque page, l'application compare la version de la session avec celle de la base. Si elles diffèrent, la session est fermée. Un compte supprimé est aussi déconnecté tout de suite ;
  - `session.use_strict_mode = 1` : PHP refuse un identifiant de session inventé par un attaquant, et `session.use_only_cookies` empêche de le passer dans l'adresse.

### 2.7 Notes : historique et verrouillage (point 7)

- **Nouvelle table `historique_notes`** : chaque note modifiée garde l'**ancienne** et la **nouvelle** valeur, avec l'auteur, son rôle, son adresse IP et l'heure. L'historique s'affiche sous la grille de saisie (« 🕵️ Historique des modifications »). Le journal du directeur indique aussi par exemple `Programmation en langage C 11,00→15,50`.
- **Verrouillage après publication** : quand le directeur a publié les résultats d'une période, la grille est grisée et l'enregistrement est refusé, même en trichant avec le navigateur, car le contrôle est fait sur le serveur. Pour corriger une erreur, le directeur retire la publication, corrige (la correction est tracée), puis republie.

### 2.8 HTTPS et en-têtes de sécurité (point 8)

Tout est dans `app/securite.php` et appelé au début de `public/index.php`.

- **HTTPS forcé** (`FORCER_HTTPS=1`, à mettre **en ligne seulement**) : une adresse en `http://` est redirigée vers `https://`. Avec HTTPS, tout ce qui circule (mots de passe, notes) est chiffré. Sur XAMPP, gardez `0`, car il n'y a pas de certificat.
- **Cookie `Secure`** : avec HTTPS, le cookie de session n'est envoyé qu'en `https://`. Il garde aussi `HttpOnly` (invisible pour JavaScript) et `SameSite=Lax` (pas envoyé par les formulaires d'autres sites).
- **Strict-Transport-Security (HSTS)** : le navigateur retient pendant un an qu'il doit utiliser `https://` pour ce site.
- **X-Frame-Options: DENY** et `frame-ancestors 'none'` : personne ne peut afficher l'application dans un cadre invisible pour vous faire cliquer à votre insu (clickjacking).
- **X-Content-Type-Options: nosniff** : le navigateur ne devine pas le type d'un fichier. Une image ne peut pas être exécutée comme un script.
- **Content-Security-Policy (CSP)** : c'est la liste de ce que le navigateur a le droit de charger. Ici, uniquement les fichiers de notre site, et aucun script venu d'ailleurs. Les petits scripts écrits dans les pages portent un **nonce** : un nombre aléatoire, différent à chaque page, annoncé dans l'en-tête. Un script injecté par un pirate n'a pas le bon nonce, et le navigateur refuse de l'exécuter.
  - Les attributs `onclick="…"` et `onsubmit="…"` sont interdits par la CSP. Ils ont été remplacés par des attributs `data-confirmer`, `data-imprimer` et `data-soumettre-auto`, gérés par le nouveau fichier `public/js/app.js`.
  - **Pour la suite** : un nouveau `<script>` écrit dans une vue doit être `<script <?= nonce_attr() ?>>`, sinon il sera bloqué. Le message d'erreur apparaît dans la console du navigateur (F12).
- **Referrer-Policy** et **Permissions-Policy** : nos adresses ne sont pas transmises aux autres sites, et caméra, micro et position sont désactivés.

### 2.9 Photos des élèves (point 9)

- Les photos sont rangées dans `stockage/photos/`, **hors du web**, et servies par `index.php?action=photo` **seulement à une personne connectée**. Un étudiant ne peut voir que sa propre photo. Une adresse copiée ne marche pas sans connexion.
- `public/uploads/.htaccess` interdit tout accès direct et toute exécution de PHP dans ce dossier.
- Les deux vraies photos qui étaient dans le dépôt GitHub ont été supprimées, et `.gitignore` empêche d'en renvoyer.

### 2.10 Seul `public/` est visible depuis le web (point « tout le projet est exposé »)

- `.htaccess` à la racine : tout ce qui n'est pas dans `public/` répond **403 Interdit** (`app/`, `config/`, `sql/`, `bin/`, `stockage/`, `.env`, fichiers `.md`). L'adresse `/gestion_scolaire/` seule est redirigée vers l'application.
- En plus, chaque dossier sensible a son propre `.htaccess` avec `Require all denied` : c'est une **défense en profondeur**. Si une protection saute, la suivante tient.
- `public/.htaccess` autorise le dossier public mais interdit les fichiers cachés et les extensions sensibles (`.sql`, `.md`, `.log`…).
- En ligne, il est encore mieux de faire pointer le domaine **directement** sur `public/` (voir partie 3).

### 2.11 Autres corrections (points 11, 19 et 20)

- **Signatures** (point 11) : un étudiant ne reçoit que les images apposées sur **ses** bulletins signés. Il ne peut plus télécharger la signature ou le cachet à part.
- **Inscriptions non validées** (point 19) : une inscription en attente ou refusée n'a ni notes ni bulletin (page introuvable). Sa fiche est visible seulement par le directeur et par la secrétaire qui l'a saisie.
- **Journal des erreurs PHP** (point 20) : il est écrit dans `stockage/logs/php_erreurs.log`, un dossier interdit au web. Les erreurs ne s'affichent toujours pas à l'écran.
- Les scripts de `bin/` refusent de s'exécuter depuis un navigateur.

### 2.12 html2pdf mis à jour (point 17)

L'ancien fichier `public/js/html2pdf.bundle.min.js` contenait **jsPDF 2.3.1** et **DOMPurify 2.3.0**, des versions de 2021 qui ont des failles publiées. Il a été remplacé par **html2pdf.js 0.14.0** (la dernière version, publiée le 12/01/2026), qui contient **jsPDF 4.0.0** et **DOMPurify 3.3.1**. Le bouton « Télécharger le PDF » du bulletin fonctionne comme avant. Bootstrap 5.3.2 et Chart.js 4.4.4 n'ont pas changé.

---

## 3. À faire côté serveur (hors code)

### Sur votre PC (XAMPP)

- **phpMyAdmin seulement depuis votre PC** : ouvrez `C:\xampp\apache\conf\extra\httpd-xampp.conf` avec le Bloc-notes. Dans le bloc `<Directory "C:/xampp/phpMyAdmin">`, il doit y avoir `Require local` (et non `Require all granted`). Enregistrez, puis redémarrez Apache.
- **Mot de passe pour root** : phpMyAdmin > Comptes d'utilisateurs > `root` / `localhost` > Modifier les privilèges > Changer le mot de passe. Ensuite, ouvrez `C:\xampp\phpMyAdmin\config.inc.php` et mettez le même mot de passe dans `$cfg['Servers'][$i]['password']`. Dans le Shell, il faudra alors taper `mysql -u root -p` (le mot de passe est demandé).
- **Ne mettez jamais XAMPP directement sur Internet** : c'est un outil de développement. Pour la mise en ligne, on passe par un hébergeur (étape suivante du projet).

### Chez l'hébergeur (mise en ligne)

1. **Racine du site = dossier `public/`** : dans le panneau de l'hébergeur, réglez la « racine du document » (Document Root) du domaine sur `…/gestion_scolaire/public`. Ainsi `app/`, `config/`, `sql/` et `.env` sont hors du web. Dans `.env`, mettez alors `BASE_URL=` (vide).
2. Créez la base et l'utilisateur MySQL depuis le panneau, en ne donnant que SELECT, INSERT, UPDATE et DELETE, avec un mot de passe long.
3. Lancez `bin/installer.php` (répondez `production`) ou copiez `.env.exemple` en `.env` et remplissez-le à la main. Il faut obligatoirement `APP_ENV=production` et `FORCER_HTTPS=1`.
4. Activez le **certificat SSL gratuit** (Let's Encrypt) dans le panneau, **avant** de mettre `FORCER_HTTPS=1`.
5. Désactivez phpMyAdmin public si l'hébergeur le permet, ou protégez-le par un mot de passe fort.

### Sauvegardes (toutes les semaines, et avant chaque mise à jour)

1. Export de la base : phpMyAdmin > Exporter, ou dans le Shell :
   ```
   C:\xampp\mysql\bin\mysqldump -u root -p gestion_scolaire > C:\sauvegardes\gs_2026-12-04.sql
   ```
2. **Chiffrez** la sauvegarde, car elle contient des données d'élèves : avec **7-Zip**, clic droit sur le fichier > 7-Zip > Ajouter à l'archive > format `7z`, mot de passe long, cochez « Chiffrer les noms de fichiers ». Supprimez ensuite le `.sql` en clair.
3. Gardez une copie **ailleurs** (clé USB, Google Drive), avec le fichier `.env` dans la même archive chiffrée. Sans la clé secrète, les codes de vérification des bulletins ne peuvent pas être recalculés.
4. **Testez** une fois par mois : créez une base `gs_test` dans phpMyAdmin, importez la sauvegarde et vérifiez qu'il y a bien les élèves. Une sauvegarde jamais testée n'est pas une sauvegarde.

---

## 4. Tests à faire après l'installation

1. Tapez 6 fois un mauvais mot de passe pour `secretaire` : « Trop de tentatives. Réessayez dans 1 minute. »
2. Directeur > Étudiants > 🔑 sur `U2026001` : essayez `12345678` (refusé), puis `Demo2026soutenance`. Connectez-vous avec `U2026001` : vous êtes obligé de choisir un nouveau mot de passe.
3. Connecté en secrétaire, ouvrez `index.php?action=acces&id=17` : page 403.
4. Directeur > fiche de `U2026001` : notez le **code d'accès**. Déconnectez-vous > « Consulter les résultats » : matricule + code + question = résultats. Avec un code faux : « Matricule ou code d'accès incorrect ».
5. Notes d'un élève, période **non publiée** : changez une note deux fois, l'historique apparaît sous la grille. Période **publiée** : la grille est grisée.
6. Mon compte > Double authentification > Activer, avec le téléphone. Déconnectez-vous et reconnectez-vous : le code est demandé.
7. Ouvrez un bulletin > **Télécharger le PDF** : le fichier se télécharge.
8. Les quatre adresses de l'étape 6 de l'installation affichent « Forbidden ».

Tous ces tests ont été faits avant l'envoi, sur Apache 2.4, PHP 8.3 et MariaDB, comme XAMPP.

---

## 5. Fichiers nouveaux ou modifiés

| Fichier | Rôle |
|---|---|
| `app/securite.php` | **nouveau** : session, en-têtes, CSP, anti brute-force, règles des mots de passe, codes du portail, CAPTCHA, TOTP |
| `config/config.php` | lit le `.env` et refuse de démarrer avec une clé faible ou root en production |
| `.env.exemple`, `bin/installer.php` | modèle du `.env` et programme qui le crée |
| `sql/migration_v7_securite.sql` | tables `tentatives` et `historique_notes`, nouvelles colonnes, retrait du mot de passe démo |
| `sql/securite_utilisateur_mysql.sql` | création de l'utilisateur MySQL à la main (alternative à l'étape 4) |
| `sql/nettoyage_donnees_demo.sql` | suppression des élèves de démonstration pour une vraie école |
| `app/views/mon_compte.php` | **nouvelle** page Mon compte |
| `public/js/app.js` | confirmations et boutons sans JavaScript dans le HTML (CSP) |
| `.htaccess` (racine et dossiers) | seul `public/` est accessible |
| `public/js/html2pdf.bundle.min.js` | version 0.14.0 |
| `bin/creer_membre.php` | crée **ou réinitialise** un compte du personnel |
