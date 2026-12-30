<?php
// public/installer.php  (version 10) : ASSISTANT D'INSTALLATION pour une nouvelle école.
// Ouvrez cette page dans le navigateur juste après avoir copié les fichiers :
//   - sur XAMPP     : http://localhost/gestion_scolaire/public/installer.php
//   - chez l'hébergeur : https://votre-site/installer.php
// En un seul formulaire, elle : vérifie le serveur, crée les tables, crée le compte du directeur
// et écrit le fichier .env (clé secrète comprise). Plus besoin de phpMyAdmin ni de ligne de commande.
//
// Sécurité :
//   1) la page se VERROUILLE dès que l'installation est faite (fichier .env + stockage/installe.lock) ;
//   2) en ligne, elle demande un « code d'installation » écrit dans stockage/code_installation.txt :
//      seul celui qui a accès aux fichiers du serveur (FileZilla) peut le lire. Un inconnu qui tombe
//      sur la page avant vous ne peut donc pas installer l'école à votre place ;
//   3) formulaire protégé contre le CSRF, aucun JavaScript (CSP stricte), base refusée si elle n'est pas vide.

declare(strict_types=1);
ini_set("display_errors", "0");
error_reporting(E_ALL);

$racine = dirname(__DIR__);
require $racine . "/app/mises_a_jour.php";   // charge aussi app/installation.php
require $racine . "/app/securite.php";   // erreurs_mot_de_passe(), texte_aleatoire()

$fichier_env  = $racine . "/.env";
$fichier_lock = $racine . "/stockage/installe.lock";
$fichier_code = $racine . "/stockage/code_installation.txt";

function e(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, "UTF-8");
}

// En-têtes de sécurité : aucun script autorisé sur cette page, pas d'affichage dans un cadre.
header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: same-origin");
header("Cache-Control: no-store");

$hote_http = strtolower(preg_replace('/:\d+$/', "", $_SERVER["HTTP_HOST"] ?? "localhost"));
$en_local  = in_array($hote_http, ["localhost", "127.0.0.1", "[::1]"], true);
$https     = (($_SERVER["HTTPS"] ?? "") !== "" && $_SERVER["HTTPS"] !== "off")
          || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";

/** Affiche la page (en-tête + contenu + pied) et s'arrête. */
function page(string $titre, string $contenu, int $code = 200): never
{
    http_response_code($code);
    header("Content-Type: text/html; charset=UTF-8");
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="robots" content="noindex, nofollow">'
       . '<title>' . e($titre) . ' · Gestion Scolaire</title>'
       . '<link rel="icon" href="img/favicon.svg"><link rel="stylesheet" href="css/bootstrap.min.css">'
       . '<style>body{background:#eef3fb}.entete{background:linear-gradient(135deg,#0b3d91,#1565c0);color:#fff}'
       . '.drapeau{display:inline-block;width:42px;height:28px;border-radius:4px;vertical-align:middle;'
       . 'background:linear-gradient(135deg,#009543 0 38%,#fbde4a 38% 62%,#dc241f 62%)}'
       . 'legend{font-size:1.1rem;font-weight:600;color:#0b3d91}.etape{display:inline-block;width:1.8rem;height:1.8rem;'
       . 'border-radius:50%;background:#0b3d91;color:#fff;text-align:center;line-height:1.8rem;margin-right:.4rem}</style>'
       . '</head><body><header class="entete py-4 mb-4"><div class="container" style="max-width:860px">'
       . '<span class="drapeau me-2"></span><span class="h4 align-middle">Gestion Scolaire</span>'
       . '<div class="opacity-75 mt-1">Assistant d\'installation pour une nouvelle école</div></div></header>'
       . '<main class="container pb-5" style="max-width:860px">' . $contenu . '</main></body></html>';
    exit;
}

/* ---------------------------------------------------------------------
 * 1. Déjà installé ? La page est verrouillée.
 * ------------------------------------------------------------------- */
if (is_file($fichier_env) || is_file($fichier_lock)) {
    page("Déjà installé",
        '<div class="card shadow-sm"><div class="card-body p-4"><h1 class="h4">L\'application est déjà installée</h1>'
        . '<p>Pour votre sécurité, l\'assistant est verrouillé dès que l\'installation est terminée.</p>'
        . '<p class="mb-4">Pour réinstaller (par exemple pour une autre école), FAITES D\'ABORD UNE SAUVEGARDE (menu Sauvegardes), puis supprimez le fichier '
        . '<code>.env</code> et le fichier <code>stockage/installe.lock</code> sur le serveur, puis videz la base.</p>'
        . '<a class="btn btn-primary" href="index.php">Aller au site</a></div></div>', 403);
}

/* ---------------------------------------------------------------------
 * 2. Session (pour le jeton CSRF) et code d'installation (en ligne seulement)
 * ------------------------------------------------------------------- */
session_name("gs_installation");
session_set_cookie_params(["lifetime" => 0, "path" => "/", "secure" => $https, "httponly" => true, "samesite" => "Strict"]);
session_start();
$_SESSION["csrf"] ??= bin2hex(random_bytes(32));

$code_attendu = null;
if (!$en_local) {
    if (!is_file($fichier_code)) {
        @file_put_contents($fichier_code, texte_aleatoire(10) . "\n");
        @chmod($fichier_code, 0600);
    }
    $code_attendu = is_file($fichier_code) ? trim((string) file_get_contents($fichier_code)) : "";
}

/* ---------------------------------------------------------------------
 * 3. Vérification du serveur
 * ------------------------------------------------------------------- */
$verifs = [
    ["PHP 8.1 ou plus récent (vous avez " . PHP_VERSION . ")", version_compare(PHP_VERSION, "8.1.0", ">=")],
    ["Extension PDO MySQL (connexion à la base)", extension_loaded("pdo_mysql")],
    ["Extension mbstring (accents)", extension_loaded("mbstring")],
    ["Dossier du projet modifiable (pour écrire le fichier .env)", is_writable($racine)],
    ["Dossier stockage/ modifiable (signatures, journal)", is_writable($racine . "/stockage")],
    ["Dossier sql/ présent (scripts de la base)", is_file($racine . "/sql/gestion_scolaire.sql")],
];
if (!$en_local) {
    $verifs[] = ["Connexion sécurisée HTTPS", $https];
}
$serveur_ok = !in_array(false, array_column($verifs, 1), true);

/* ---------------------------------------------------------------------
 * 4. Valeurs proposées par défaut (devinées à partir de l'adresse de la page)
 * ------------------------------------------------------------------- */
$dossier_script = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/")), "/");
$chemin_demande = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";
// En ligne, le .htaccess de la racine sert public/ « en coulisse » : l'adresse ne contient pas /public.
$base_url = str_starts_with($chemin_demande, $dossier_script . "/") ? $dossier_script
          : rtrim(str_replace("\\", "/", dirname($chemin_demande)), "/");

$r = [
    "ecole"   => "", "ville" => "Brazzaville, République du Congo", "contact" => "",
    "edition" => "finale", "donnees" => "neuve",
    "env"     => $en_local ? "local" : "production",
    "base_url" => $base_url,
    "app_url" => $en_local ? "" : "https://" . $hote_http,
    "db_hote" => $en_local ? "localhost" : "", "db_base" => $en_local ? "gestion_scolaire" : "",
    "db_user" => $en_local ? "root" : "", "db_mdp" => "",
    "creer_user" => $en_local ? "1" : "",
    "login"   => "directeur", "mdp" => "", "mdp2" => "", "code" => "",
];
$erreurs = [];

/* ---------------------------------------------------------------------
 * 5. Le formulaire est envoyé : on installe
 * ------------------------------------------------------------------- */
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    foreach (array_keys($r) as $cle) {
        $r[$cle] = trim((string) ($_POST[$cle] ?? ($cle === "creer_user" ? "" : $r[$cle])));
    }
    $r["db_mdp"] = (string) ($_POST["db_mdp"] ?? "");   // un mot de passe peut commencer par un espace
    $r["mdp"]    = (string) ($_POST["mdp"] ?? "");
    $r["mdp2"]   = (string) ($_POST["mdp2"] ?? "");

    if (!hash_equals($_SESSION["csrf"], (string) ($_POST["csrf"] ?? ""))) {
        $erreurs[] = "La page a expiré. Rechargez-la et recommencez.";
    }
    if ($code_attendu !== null && ($code_attendu === "" || !hash_equals($code_attendu, strtoupper($r["code"])))) {
        $erreurs[] = "Code d'installation incorrect. Ouvrez le fichier stockage/code_installation.txt avec FileZilla "
                   . "(ou le gestionnaire de fichiers de l'hébergeur) et recopiez le code.";
    }
    if (!$serveur_ok) {
        $erreurs[] = "Le serveur ne remplit pas toutes les conditions (voir la liste en haut).";
    }
    if (mb_strlen($r["ecole"]) < 3 || mb_strlen($r["ecole"]) > 120) {
        $erreurs[] = "Indiquez le nom de l'établissement (3 à 120 caractères).";
    }
    if ($r["contact"] !== "" && !filter_var($r["contact"], FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse e-mail de contact n'est pas valide.";
    }
    if (!in_array($r["edition"], ["demo", "finale", "premium"], true)) {
        $erreurs[] = "Choisissez une édition.";
    }
    if (!in_array($r["donnees"], ["neuve", "demo"], true)) {
        $erreurs[] = "Choisissez école neuve ou données de démonstration.";
    }
    if (!in_array($r["env"], ["local", "production"], true)) {
        $erreurs[] = "Choisissez où l'application est installée.";
    }
    if ($r["base_url"] !== "" && !preg_match('#^/[A-Za-z0-9._/-]*$#', $r["base_url"])) {
        $erreurs[] = "Le dossier du site doit commencer par / (ex. /gestion_scolaire/public) ou rester vide.";
    }
    if ($r["env"] === "production" && !preg_match('#^https://[a-z0-9.-]+(:\d+)?$#i', rtrim($r["app_url"], "/"))) {
        $erreurs[] = "En ligne, l'adresse du site doit commencer par https:// (ex. https://monecole.infinityfreeapp.com).";
    }
    if ($r["db_hote"] === "" || $r["db_base"] === "" || $r["db_user"] === "") {
        $erreurs[] = "Remplissez le serveur MySQL, le nom de la base et l'utilisateur.";
    }
    if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $r["db_base"])) {
        $erreurs[] = "Le nom de la base ne peut contenir que des lettres, chiffres, tirets et _.";
    }
    if (str_contains($r["db_mdp"], '"') || preg_match('/[\r\n]/', $r["db_mdp"])) {
        $erreurs[] = "Le mot de passe MySQL ne doit pas contenir de guillemet \".";
    }
    $creer_user = $r["creer_user"] === "1" && $r["env"] === "local" && $r["db_user"] === "root";
    if ($r["env"] === "production" && ($r["db_user"] === "root" || strlen($r["db_mdp"]) < 12) ) {
        $erreurs[] = "En ligne, utilisez l'utilisateur MySQL donné par l'hébergeur (pas root), avec un mot de passe d'au moins 12 caractères.";
    }
    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $r["login"])) {
        $erreurs[] = "Identifiant du directeur : 3 à 50 lettres, chiffres, point ou tiret, sans espace.";
    }
    if ($r["mdp"] !== $r["mdp2"]) {
        $erreurs[] = "Les deux mots de passe du directeur ne sont pas identiques.";
    }
    $erreurs = array_merge($erreurs, erreurs_mot_de_passe($r["mdp"], [$r["login"]]));

    // Connexion à MySQL
    $pdo = null;
    if (empty($erreurs)) {
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
        try {
            $pdo = new PDO("mysql:host={$r['db_hote']};charset=utf8mb4", $r["db_user"], $r["db_mdp"], $options);
            if ($r["env"] === "local") {   // sur XAMPP, on crée la base si elle n'existe pas encore
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$r['db_base']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
            $pdo->exec("USE `{$r['db_base']}`");
            if (!base_est_vide($pdo)) {
                $erreurs[] = "La base « {$r['db_base']} » contient déjà des tables. Par sécurité, l'assistant n'installe que dans "
                           . "une base VIDE (pour ne jamais écraser une école existante). "
                           . "Vous faites une MISE À JOUR d'une école qui travaille déjà ? N'effacez rien : remettez simplement votre "
                           . "ancien fichier .env à la racine du projet. Pour une école neuve, choisissez une autre base, vide.";
                $pdo = null;
            }
        } catch (PDOException $ex) {
            error_log("[installer] " . $ex->getMessage());
            $erreurs[] = "Connexion à MySQL impossible : vérifiez le serveur, la base, l'utilisateur et le mot de passe. "
                       . "(Détail : " . $ex->getMessage() . ")";
            $pdo = null;
        }
    }

    // Installation
    if (empty($erreurs) && $pdo instanceof PDO) {
        @set_time_limit(300);
        try {
            $nb = installer_schema($pdo, $racine . "/sql");
            if ($r["donnees"] === "neuve") {
                vider_donnees_demo($pdo);
            }
            creer_table_mises_a_jour($pdo);   // école neuve : toutes les mises à jour sont déjà dedans
            foreach (array_keys(MISES_A_JOUR) as $nom_maj) {
                noter_mise_a_jour($pdo, $nom_maj);
            }
            creer_directeur($pdo, $r["login"], $r["mdp"]);

            // XAMPP + root : on crée un utilisateur MySQL dédié qui n'a que les droits utiles (V7).
            $note_user = "";
            if ($creer_user) {
                try {
                    $mdp_app = texte_aleatoire(24, "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789");
                    $nom_app = "gs_" . substr(preg_replace('/[^a-z0-9]/', "", strtolower($r["db_base"])), 0, 20);
                    $pdo->exec("CREATE USER IF NOT EXISTS '$nom_app'@'localhost' IDENTIFIED BY '$mdp_app'");
                    $pdo->exec("ALTER USER '$nom_app'@'localhost' IDENTIFIED BY '$mdp_app'");
                    $pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `{$r['db_base']}`.* TO '$nom_app'@'localhost'");
                    $r["db_user"] = $nom_app;
                    $r["db_mdp"]  = $mdp_app;
                    $note_user = "Utilisateur MySQL dédié <strong>" . e($nom_app) . "</strong> créé (il ne peut que lire et écrire les données, "
                               . "pas supprimer les tables). Son mot de passe est dans le fichier .env.";
                } catch (PDOException $ex) {
                    $note_user = "L'utilisateur MySQL dédié n'a pas pu être créé : l'application utilisera root (accepté sur XAMPP seulement).";
                }
            }

            if (file_put_contents($fichier_env, contenu_env($r)) === false) {
                throw new RuntimeException("Impossible d'écrire le fichier .env à la racine du projet (droits d'écriture).");
            }
            @chmod($fichier_env, 0600);
            @file_put_contents($fichier_lock, "Installé le " . date("d/m/Y à H:i") . "\n");
            @unlink($fichier_code);
            $_SESSION = [];
            session_destroy();

            $lien = ($r["base_url"] === "" ? "" : $r["base_url"]) . "/index.php?action=connexion";
            page("Installation terminée",
                '<div class="card shadow-sm border-success"><div class="card-body p-4">'
                . '<h1 class="h3 text-success">✔ Installation terminée</h1>'
                . '<p class="lead">L\'école <strong>' . e($r["ecole"]) . '</strong> est prête (édition <strong>' . e($r["edition"]) . '</strong>).</p>'
                . '<ul><li>' . (int) $nb . ' instructions SQL exécutées : tables, 44 classes, matières, programmes et emplois du temps du Congo.</li>'
                . '<li>' . ($r["donnees"] === "neuve" ? "École neuve : aucun élève, caisse vide." : "Données de démonstration gardées (29 élèves).") . '</li>'
                . '<li>Compte du directeur : <strong>' . e($r["login"]) . '</strong> (le mot de passe que vous avez choisi).</li>'
                . '<li>Fichier <code>.env</code> créé avec une clé secrète unique.</li>'
                . ($note_user !== "" ? '<li>' . $note_user . '</li>' : '') . '</ul>'
                . '<div class="alert alert-warning"><strong>À faire maintenant :</strong> téléchargez une copie du fichier <code>.env</code> '
                . '(FileZilla ou dossier du projet) et gardez-la en lieu sûr. Sans lui, les codes des bulletins ne peuvent plus être vérifiés.</div>'
                . '<p class="small text-muted">L\'assistant est maintenant verrouillé : personne ne peut le relancer.</p>'
                . '<a class="btn btn-success btn-lg" href="' . e($lien) . '">Se connecter comme directeur</a></div></div>');
        } catch (Throwable $ex) {
            error_log("[installer] " . $ex->getMessage());
            $erreurs[] = "L'installation s'est arrêtée : " . $ex->getMessage()
                       . " — La base contient peut-être déjà une partie des tables : videz-la dans phpMyAdmin avant de recommencer.";
        }
    }
}

/* ---------------------------------------------------------------------
 * 6. Le formulaire
 * ------------------------------------------------------------------- */
$coche = fn(string $champ, string $valeur): string => $r[$champ] === $valeur ? " checked" : "";
$choix = fn(string $champ, string $valeur): string => $r[$champ] === $valeur ? " selected" : "";

$html = '<div class="card shadow-sm mb-4"><div class="card-body">'
      . '<h2 class="h6 text-uppercase text-muted mb-3">Vérification du serveur</h2><ul class="list-unstyled mb-0">';
foreach ($verifs as [$texte, $ok]) {
    $html .= '<li>' . ($ok ? '<span class="text-success">✔</span> ' : '<span class="text-danger">✘</span> ') . e($texte) . '</li>';
}
$html .= '</ul></div></div>';

if (!empty($erreurs)) {
    $html .= '<div class="alert alert-danger"><strong>Corrigez ces points :</strong><ul class="mb-0">';
    foreach ($erreurs as $err) {
        $html .= '<li>' . e($err) . '</li>';
    }
    $html .= '</ul></div>';
}

$html .= '<form method="post" action="installer.php" class="card shadow-sm" autocomplete="off"><div class="card-body p-4">'
       . '<input type="hidden" name="csrf" value="' . e($_SESSION["csrf"]) . '">';

if ($code_attendu !== null) {
    $html .= '<fieldset class="mb-4 p-3 rounded bg-light border"><legend><span class="etape">🔒</span>Code d\'installation</legend>'
           . '<p class="small mb-2">Pour prouver que vous êtes bien le propriétaire du site, ouvrez avec FileZilla le fichier '
           . '<code>stockage/code_installation.txt</code> (il vient d\'être créé) et recopiez le code ici.</p>'
           . '<input class="form-control text-uppercase" name="code" required maxlength="20" value="' . e($r["code"]) . '"></fieldset>';
}

$html .= '<fieldset class="mb-4"><legend><span class="etape">1</span>L\'établissement</legend>'
       . '<div class="row g-3"><div class="col-md-7"><label class="form-label">Nom de l\'établissement *</label>'
       . '<input class="form-control" name="ecole" required maxlength="120" placeholder="Ex. Complexe scolaire La Réussite" value="' . e($r["ecole"]) . '"></div>'
       . '<div class="col-md-5"><label class="form-label">Ville et pays</label><input class="form-control" name="ville" maxlength="120" value="' . e($r["ville"]) . '"></div>'
       . '<div class="col-md-7"><label class="form-label">E-mail de contact (affiché dans la page « Confidentialité »)</label>'
       . '<input class="form-control" type="email" name="contact" maxlength="120" value="' . e($r["contact"]) . '"></div></div>'
       . '<div class="mt-3"><label class="form-label d-block">Édition achetée par l\'école</label>'
       . '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="edition" id="ed1" value="demo"' . $coche("edition", "demo") . '><label class="form-check-label" for="ed1">Démo (30 élèves, filigrane)</label></div>'
       . '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="edition" id="ed2" value="finale"' . $coche("edition", "finale") . '><label class="form-check-label" for="ed2">Finale</label></div>'
       . '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="edition" id="ed3" value="premium"' . $coche("edition", "premium") . '><label class="form-check-label" for="ed3">Premium</label></div></div>'
       . '<div class="mt-3"><label class="form-label d-block">Données de départ</label>'
       . '<div class="form-check"><input class="form-check-input" type="radio" name="donnees" id="do1" value="neuve"' . $coche("donnees", "neuve") . '><label class="form-check-label" for="do1"><strong>École neuve</strong> : classes, matières et emplois du temps du Congo, mais aucun élève ni paiement (pour une vraie école).</label></div>'
       . '<div class="form-check"><input class="form-check-input" type="radio" name="donnees" id="do2" value="demo"' . $coche("donnees", "demo") . '><label class="form-check-label" for="do2"><strong>Démonstration</strong> : 29 élèves fictifs avec notes et paiements (pour présenter l\'application).</label></div></div>'
       . '</fieldset>';

$html .= '<fieldset class="mb-4"><legend><span class="etape">2</span>Le site</legend><div class="row g-3">'
       . '<div class="col-md-4"><label class="form-label">Installé où ?</label><select class="form-select" name="env">'
       . '<option value="local"' . $choix("env", "local") . '>Sur un PC (XAMPP)</option>'
       . '<option value="production"' . $choix("env", "production") . '>En ligne (hébergeur)</option></select></div>'
       . '<div class="col-md-4"><label class="form-label">Dossier du site</label><input class="form-control" name="base_url" value="' . e($r["base_url"]) . '">'
       . '<div class="form-text">Deviné automatiquement. Vide si le site est à la racine.</div></div>'
       . '<div class="col-md-4"><label class="form-label">Adresse complète (en ligne)</label><input class="form-control" name="app_url" placeholder="https://..." value="' . e($r["app_url"]) . '"></div>'
       . '</div></fieldset>';

$html .= '<fieldset class="mb-4"><legend><span class="etape">3</span>La base de données MySQL</legend>'
       . '<p class="small text-muted">' . ($en_local
            ? 'Sur XAMPP : gardez les valeurs proposées (root sans mot de passe). La base est créée si elle n\'existe pas.'
            : 'En ligne : créez d\'abord une base VIDE dans le panneau de l\'hébergeur (ex. InfinityFree → MySQL Databases), puis recopiez ses informations.')
       . '</p><div class="row g-3">'
       . '<div class="col-md-6"><label class="form-label">Serveur MySQL</label><input class="form-control" name="db_hote" required placeholder="ex. sql300.infinityfree.com" value="' . e($r["db_hote"]) . '"></div>'
       . '<div class="col-md-6"><label class="form-label">Nom de la base</label><input class="form-control" name="db_base" required placeholder="ex. if0_12345678_ecole" value="' . e($r["db_base"]) . '"></div>'
       . '<div class="col-md-6"><label class="form-label">Utilisateur</label><input class="form-control" name="db_user" required value="' . e($r["db_user"]) . '"></div>'
       . '<div class="col-md-6"><label class="form-label">Mot de passe MySQL</label><input class="form-control" type="password" name="db_mdp" autocomplete="new-password"></div>'
       . '<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="creer_user" id="cu" value="1"' . ($r["creer_user"] === "1" ? " checked" : "") . '>'
       . '<label class="form-check-label" for="cu">Sur XAMPP avec root : créer un utilisateur MySQL dédié aux droits limités (recommandé, sécurité V7)</label></div></div>'
       . '</div></fieldset>';

$html .= '<fieldset class="mb-4"><legend><span class="etape">4</span>Le compte du directeur</legend><div class="row g-3">'
       . '<div class="col-md-4"><label class="form-label">Identifiant</label><input class="form-control" name="login" required maxlength="50" value="' . e($r["login"]) . '"></div>'
       . '<div class="col-md-4"><label class="form-label">Mot de passe</label><input class="form-control" type="password" name="mdp" required minlength="10" autocomplete="new-password"></div>'
       . '<div class="col-md-4"><label class="form-label">Encore une fois</label><input class="form-control" type="password" name="mdp2" required minlength="10" autocomplete="new-password"></div>'
       . '<div class="col-12 form-text mt-1">10 caractères au moins, avec des lettres et des chiffres. Évitez « ecole », « congo », « 123456 »…</div>'
       . '</div></fieldset>';

$html .= '<button class="btn btn-primary btn-lg w-100"' . ($serveur_ok ? "" : " disabled") . '>Installer l\'application</button>'
       . '<p class="small text-muted text-center mt-2 mb-0">Cela prend quelques secondes. Ne fermez pas la page.</p>'
       . '</div></form>';

page("Installation", $html);
