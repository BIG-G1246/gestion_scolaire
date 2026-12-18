# Mise à jour V8 : préparation à la mise en ligne

Cette version ajoute tout ce qu'un site doit avoir **avant** d'être publié sur Internet.
Aucune modification de la base de données : pas de fichier SQL à importer.

## Ce qui change

| # | Ajout | Où le voir |
|---|-------|-----------|
| 1 | Politique de confidentialité | `index.php?action=confidentialite` |
| 2 | Conditions générales d'utilisation (CGU) | `index.php?action=conditions` |
| 3 | HTTPS forcé (2 protections) | `public/.htaccess` + `.env` |
| 4 | Bandeau de consentement cookies | en bas de chaque page, à la 1re visite |
| 5 | Titres et descriptions optimisés pour Google | `<head>` de chaque page publique |
| 6 | Image d'aperçu pour les réseaux sociaux | `public/img/apercu-reseaux.png` |
| 7 | Favicon (icône de l'onglet) | `public/favicon.ico`, `public/img/` |
| 8 | `sitemap.xml` + `robots.txt` | `/sitemap.xml`, `/robots.txt` |

Les liens « Confidentialité » et « Conditions générales » sont dans le pied de page de l'accueil,
de la connexion et de toutes les pages de l'application.

## Installer la mise à jour sur XAMPP

1. Téléchargez le projet depuis GitHub (bouton vert **Code** > **Download ZIP**) après la fusion de la PR.
2. Remplacez les dossiers `app`, `public`, `bin`, `config` et le fichier `MISE_A_JOUR_V8.md`
   dans `C:\xampp\htdocs\gestion_scolaire`. **Ne touchez pas à votre fichier `.env`.**
3. Ouvrez votre `.env` avec le Bloc-notes et ajoutez ces deux lignes à la fin :
   ```
   APP_URL=
   CONTACT_EMAIL=contact@votre-ecole.cg
   ```
   (`APP_URL` reste vide sur votre PC ; mettez votre vraie adresse e-mail de contact.)
4. Dans XAMPP, vérifiez que le module **mod_rewrite** est actif (il l'est par défaut).
5. Ouvrez `http://localhost/gestion_scolaire/public/` : le bandeau des cookies apparaît en bas.

## Comment ça marche (explications)

### 1 et 2. Pages légales
Deux pages publiques, dans `app/views/legal/`. Le nom de l'école, la ville et l'e-mail sont lus
dans le `.env` : chaque école qui achète l'application a donc SES pages, sans toucher au code.
La politique cite la **loi congolaise n° 29-2019 du 10 octobre 2019** sur la protection des données
personnelles et liste exactement les données que l'application enregistre.
⚠️ Ce sont de bons modèles, mais faites-les relire par l'établissement (idéalement un juriste) avant
une vraie mise en ligne.

### 3. HTTPS forcé
HTTPS = la connexion est chiffrée (le cadenas dans le navigateur). Deux protections :
- **Apache** (`public/.htaccess`) : toute adresse `http://` est redirigée vers `https://`
  (code 301 = « déplacé définitivement »). Exception : `localhost` et le réseau local de l'école
  (192.168…, 10…), où il n'y a pas de certificat : vos démonstrations sur XAMPP continuent de marcher.
- **PHP** : avec `APP_ENV=production` dans le `.env`, le HTTPS est forcé même si `FORCER_HTTPS` est oublié.
  En plus, la règle CSP `upgrade-insecure-requests` oblige le navigateur à charger chaque image ou
  fichier en `https://`, et l'en-tête HSTS (déjà présent en V7) lui interdit de revenir en `http://`.

### 4. Bandeau cookies
Un cookie est un petit fichier que le navigateur garde. L'application n'utilise que des cookies
**nécessaires** (la session de connexion) : la loi n'exige pas d'accord pour eux, mais exige
d'**informer** le visiteur. Le bandeau (`app/views/_cookies.php`) est affiché par
`public/js/cookies.js` (fichier séparé, car la sécurité CSP interdit les scripts écrits dans la page).
Le choix « Accepter » ou « Refuser » est gardé 6 mois dans le cookie `gs_cookies`.
Le lien « Gérer mes cookies » (page de confidentialité) rouvre le bandeau.

### 5. Titres et descriptions (SEO)
SEO = être bien placé dans Google. Chaque page publique a maintenant :
- un **titre** court qui commence par les mots que les gens tapent (« Gestion scolaire au Congo ») ;
- une **description** d'environ 155 caractères (le petit texte gris sous le lien dans Google) ;
- une **adresse canonique** (l'adresse officielle de la page, pour éviter les doublons).
Les pages privées (après connexion) portent `noindex` : Google ne les affichera jamais.
Tout est fabriqué par la fonction `balises_seo()` dans `app/helpers.php`.

### 6. Image d'aperçu (Open Graph)
Quand quelqu'un partage le lien du site sur WhatsApp, Facebook ou LinkedIn, ces applications lisent
des balises `og:` (protocole « Open Graph ») et affichent l'image `public/img/apercu-reseaux.png`
(1200 × 630 pixels, la taille recommandée) avec le titre et la description.
Pour la remplacer, gardez le même nom et la même taille.

### 7. Favicon
- `public/favicon.ico` : l'icône de l'onglet (anciens navigateurs) ;
- `public/img/favicon.svg` : la même en dessin vectoriel (net sur tous les écrans) ;
- `public/img/apple-touch-icon.png` : l'icône quand on ajoute le site à l'écran d'accueil d'un iPhone ;
- `public/site.webmanifest` + `icone-192.png` / `icone-512.png` : la même chose pour Android.

### 8. sitemap.xml et robots.txt
- **robots.txt** dit aux robots de Google ce qu'ils peuvent visiter (jamais les photos ni les signatures).
- **sitemap.xml** donne à Google la liste des pages publiques à afficher.
Les deux sont fabriqués par `index.php` (règles dans `public/.htaccess`), car ils doivent contenir
l'adresse complète du site, lue dans `APP_URL`.
⚠️ Ils ne sont utiles qu'à la **racine** du domaine : en ligne, faites pointer le domaine sur `public/`.

## Le jour de la mise en ligne (chez l'hébergeur)

Dans le `.env` du serveur :
```
APP_ENV=production
BASE_URL=
FORCER_HTTPS=1
APP_URL=https://www.votre-ecole.cg
CONTACT_EMAIL=contact@votre-ecole.cg
```
Puis :
1. Activez le certificat SSL gratuit (Let's Encrypt) dans le panneau de l'hébergeur.
2. Ouvrez `https://www.votre-ecole.cg/robots.txt` et `/sitemap.xml` pour vérifier.
3. Déclarez le sitemap dans **Google Search Console** (search.google.com/search-console).
4. Testez l'aperçu WhatsApp/Facebook avec l'outil de partage de Facebook (developers.facebook.com/tools/debug).

## Captures
Dans les fichiers du projet : `captures/v8/`.
