# Mise à jour V10 : l'assistant d'installation pour une nouvelle école

## Ce qui change

Avant, installer l'application pour une nouvelle école demandait : importer plusieurs fichiers SQL dans
phpMyAdmin, lancer `bin/installer.php` en ligne de commande, puis `bin/creer_membre.php` pour le directeur.

Maintenant, **une seule page dans le navigateur** fait tout : `installer.php`.

| Étape | Ce que fait l'assistant tout seul |
|---|---|
| Vérification | PHP 8.1+, extensions, droits d'écriture, dossier `sql/`, HTTPS en ligne |
| L'établissement | Nom, ville, e-mail de contact, édition (Démo, Finale, Premium) |
| Données de départ | **École neuve** (44 classes, matières, programmes et emplois du temps du Congo, sans élève) ou **Démonstration** (29 élèves fictifs) |
| Base MySQL | Crée toutes les tables (sur XAMPP il crée aussi la base) |
| Directeur | Crée son compte avec un mot de passe solide |
| Sécurité | Écrit le fichier `.env` avec une clé secrète unique, crée un utilisateur MySQL limité (XAMPP) |

Votre site actuel n'est **pas touché** : il a déjà un fichier `.env`, donc l'assistant reste verrouillé.

## Fichiers ajoutés ou modifiés

- `public/installer.php` : la page de l'assistant (aucun JavaScript).
- `app/installation.php` : les fonctions (lire les fichiers SQL, créer les tables, vider la démo, créer le directeur, écrire `.env`).
- `config/config.php` : si `.env` n'existe pas, le site ouvre l'assistant automatiquement.
- `.gitignore` : `stockage/installe.lock` et `stockage/code_installation.txt` ne vont jamais sur GitHub.

## Installer une nouvelle école sur un PC (XAMPP)

1. Copiez le projet dans `C:\xampp\htdocs\` (ex. `C:\xampp\htdocs\ecole_reussite`).
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez `http://localhost/ecole_reussite/public/` : l'assistant s'ouvre tout seul.
4. Remplissez le formulaire. Pour la base, gardez `localhost`, `root`, mot de passe vide, et changez juste le **nom de la base** (ex. `ecole_reussite`).
5. Cliquez sur **Installer l'application**, puis sur **Se connecter comme directeur**.

## Installer une nouvelle école en ligne (ex. InfinityFree)

1. Dans le panneau de l'hébergeur, créez une **base MySQL vide** et notez : serveur (ex. `sql300.infinityfree.com`), nom de la base, utilisateur, mot de passe.
2. Avec FileZilla, envoyez tout le projet dans `htdocs/` (sans fichier `.env` !), avec le `.htaccess` de la racine.
3. Ouvrez `https://votre-site/` : l'assistant s'ouvre et affiche un encadré **Code d'installation**.
4. Dans FileZilla, actualisez le dossier `stockage/`, téléchargez `code_installation.txt`, ouvrez-le et recopiez le code (10 lettres) dans la page.
5. Remplissez le reste, choisissez **En ligne (hébergeur)**, puis **Installer**.
6. Téléchargez une copie du fichier `.env` avec FileZilla et gardez-la en lieu sûr.

## Comment ça marche (explications pour la soutenance)

**1. Lire les fichiers SQL en PHP.** La fonction `sql_decouper()` lit chaque fichier caractère par caractère
et coupe aux `;`. Elle sait qu'un `;` écrit dans un texte entre apostrophes (`'Maths; Physique'`) ne termine pas
la requête, et elle saute les commentaires. Les lignes `USE`, `CREATE DATABASE` et `DROP DATABASE` sont ignorées :
l'assistant reste dans la base choisie et ne peut jamais en supprimer une.

**2. Le bon ordre.** Les scripts sont lancés comme l'application a grandi : `gestion_scolaire.sql`, `jeu_essai.sql`,
puis les mises à jour V4, V5, V6 et V7. Aucune vue, aucun trigger : compatible avec InfinityFree.

**3. Jamais écraser une école.** Si la base contient déjà une table, l'assistant refuse et explique pourquoi.

**4. Le verrou.** Après l'installation, il écrit `.env` et `stockage/installe.lock`. Tant qu'un des deux
existe, la page répond « Déjà installé » (code 403). Personne ne peut relancer l'installation pour prendre la
main sur le site.

**5. Le code d'installation (en ligne).** Entre l'envoi des fichiers et votre visite, un inconnu pourrait
ouvrir l'assistant avant vous. L'assistant écrit donc un code au hasard dans `stockage/code_installation.txt`,
un dossier interdit au web. Seul celui qui a l'accès FileZilla peut le lire : c'est la preuve qu'il est le
propriétaire. Sur `localhost`, ce code n'est pas demandé.

**6. Les autres protections.** Jeton CSRF dans le formulaire, mots de passe vérifiés par les mêmes règles que
le reste de l'application (`erreurs_mot_de_passe()`), `root` refusé en ligne, en-tête CSP qui interdit tout
script sur la page.

**7. L'utilisateur MySQL limité (XAMPP).** Si vous installez avec `root`, l'assistant crée `gs_<nom de la base>`
qui peut seulement lire, ajouter, modifier et supprimer des lignes (pas supprimer les tables). C'est lui qui est
écrit dans `.env`, comme demandé dans la V7.

## Réinstaller (autre école sur le même serveur)

**Attention : ceci efface l'école. Pour une simple mise à jour, suivez `MISE_A_JOUR_V11.md`.** Faites d'abord une sauvegarde
(menu Sauvegardes). Ensuite, supprimez `.env` et `stockage/installe.lock`, videz la base dans phpMyAdmin (Tout cocher → Supprimer), puis
rouvrez le site.

`bin/installer.php` et `bin/creer_membre.php` marchent toujours, par exemple pour réinitialiser le mot de passe du directeur.
