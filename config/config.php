<?php
// config/config.php
// Version 7 : AUCUN secret n'est écrit ici. Les réglages propres à chaque installation
// (base de données, clé secrète, nom de l'école, édition...) sont lus dans le fichier .env,
// à la racine du projet. Ce fichier .env n'est JAMAIS envoyé sur GitHub (voir .gitignore).
// Pour le créer : php bin/installer.php (voir MISE_A_JOUR_V7.md).

define("RACINE", dirname(__DIR__));

// L'heure du Congo, même si le serveur de l'hébergeur est réglé sur un autre pays.
date_default_timezone_set("Africa/Brazzaville");

/**
 * Lit un fichier .env : une ligne CLE=valeur par réglage. Les lignes vides et celles
 * qui commencent par # sont ignorées. Les guillemets autour de la valeur sont retirés.
 */
function lire_env(string $fichier): array
{
    $valeurs = [];
    if (!is_file($fichier) || !is_readable($fichier)) {
        return $valeurs;
    }
    foreach (file($fichier, FILE_IGNORE_NEW_LINES) as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === "" || $ligne[0] === "#" || !str_contains($ligne, "=")) {
            continue;
        }
        [$cle, $valeur] = array_map("trim", explode("=", $ligne, 2));
        if (strlen($valeur) >= 2 && ($valeur[0] === '"' || $valeur[0] === "'") && $valeur[-1] === $valeur[0]) {
            $valeur = substr($valeur, 1, -1);
        }
        $valeurs[$cle] = $valeur;
    }
    return $valeurs;
}

/** Arrête l'application avec une page claire (installation incomplète ou dangereuse). */
function arret_installation(string $message): never
{
    if (PHP_SAPI === "cli") {
        fwrite(STDERR, "ERREUR : " . $message . "\n");
        exit(1);
    }
    http_response_code(503);
    header("Content-Type: text/html; charset=UTF-8");
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Installation incomplète</title></head>'
       . '<body style="font-family:sans-serif;max-width:640px;margin:3rem auto;line-height:1.5">'
       . '<h1>Installation incomplète</h1><p>' . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . '</p>'
       . '<p>Vous venez de faire une mise à jour ? Remettez le fichier <strong>.env</strong> de votre ancienne version à la racine du projet : vos données sont intactes. Première installation : suivez <strong>MISE_A_JOUR_V7.md</strong>.</p></body></html>';
    exit;
}

$env = lire_env(RACINE . "/.env");
if ($env === []) {
    // Version 10 : première visite d'une nouvelle école -> on ouvre l'assistant d'installation.
    if (PHP_SAPI !== "cli" && is_file(RACINE . "/public/installer.php") && !is_file(RACINE . "/stockage/installe.lock")) {
        header("Location: installer.php", true, 302);
        exit;
    }
    arret_installation("Le fichier .env est absent. Ouvrez la page installer.php (assistant d'installation) "
        . "ou lancez « php bin/installer.php ».");
}

// Local (XAMPP sur votre PC) ou production (hébergeur, site en ligne).
define("ENVIRONNEMENT", ($env["APP_ENV"] ?? "local") === "production" ? "production" : "local");

define("BASE_URL", rtrim($env["BASE_URL"] ?? "/gestion_scolaire/public", "/"));

// Édition de l'application : "demo", "finale" ou "premium".
//   demo    : pour présenter (filigrane sur les bulletins, 30 étudiants au plus) ;
//   finale  : école complète (+ portail public des résultats, programmes modifiables) ;
//   premium : + bulletin PDF direct, code de vérification, parents prévenus, statistiques avancées.
define("EDITION", $env["EDITION"] ?? "finale");

// Nom de l'établissement (bulletins, portail public)
define("NOM_ECOLE", $env["NOM_ECOLE"] ?? "Mon établissement");
define("VILLE_ECOLE", $env["VILLE_ECOLE"] ?? "");

// HTTPS forcé : 1 en ligne (obligatoire), 0 sur XAMPP en local (pas de certificat).
// En production (APP_ENV=production), le HTTPS est TOUJOURS forcé, même si FORCER_HTTPS est oublié.
define("FORCER_HTTPS", ENVIRONNEMENT === "production" || ($env["FORCER_HTTPS"] ?? "0") === "1");

// Adresse complète du site en ligne, sans « / » final (ex. : https://www.monecole.cg).
// Sert au sitemap, au robots.txt et aux aperçus sur les réseaux sociaux (Facebook, WhatsApp...).
// Vide : l'adresse est devinée à partir de la page demandée.
define("APP_URL", rtrim($env["APP_URL"] ?? "", "/"));

// Adresse e-mail de contact affichée dans la politique de confidentialité et les conditions générales.
define("CONTACT_EMAIL", $env["CONTACT_EMAIL"] ?? "");

// Clé secrète des codes de vérification des bulletins (Premium). Unique par école,
// générée par bin/installer.php. L'application REFUSE de démarrer avec une clé faible ou connue.
$cle = $env["CLE_SECRETE"] ?? "";
$cles_connues = ["changez-moi-ecole-brazzaville-2026", "changez-moi", "gestion-scolaire", "a-remplacer"];
if (strlen($cle) < 32 || in_array($cle, $cles_connues, true) || str_contains($cle, "changez")) {
    arret_installation("La clé secrète (CLE_SECRETE) est absente, trop courte ou connue de tous. "
        . "Générez-en une nouvelle avec « php bin/installer.php ».");
}
define("CLE_SECRETE", $cle);

$user = $env["DB_UTILISATEUR"] ?? "";
$mdp  = $env["DB_MOT_DE_PASSE"] ?? "";

// En ligne, on refuse le compte root de MySQL et les mots de passe vides.
if (ENVIRONNEMENT === "production" && ($user === "root" || $user === "" || strlen($mdp) < 12)) {
    arret_installation("En production, l'application doit utiliser un utilisateur MySQL dédié avec un mot de passe fort (pas root).");
}

/**
 * Ouvre la base de l'école. Sans argument : l'utilisateur du fichier .env.
 * La page maj.php l'appelle avec l'administrateur MySQL (root sur XAMPP) pour modifier les tables.
 */
function connecter_base(?string $user = null, ?string $mdp = null): PDO
{
    $env = lire_env(RACINE . "/.env");
    $pdo = new PDO(
        "mysql:host=" . ($env["DB_HOTE"] ?? "localhost") . ";dbname=" . ($env["DB_BASE"] ?? "gestion_scolaire") . ";charset=utf8mb4",
        $user ?? ($env["DB_UTILISATEUR"] ?? ""),
        $mdp ?? ($env["DB_MOT_DE_PASSE"] ?? ""),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    try {
        $pdo->exec("SET time_zone = '" . date("P") . "'");   // MySQL à la même heure que PHP
    } catch (PDOException) {
        // hébergeur qui refuse : on garde l'heure du serveur
    }
    return $pdo;
}

try {
    $pdo = connecter_base();
} catch (PDOException $e) {
    error_log("[gestion_scolaire] Connexion MySQL impossible : " . $e->getMessage());
    if (PHP_SAPI !== "cli") {
        http_response_code(503);
        header("Retry-After: 120");
        header("Content-Type: text/html; charset=UTF-8");
    }
    die("Base de données indisponible. Vérifiez que MySQL est démarré, puis rechargez la page.");
}
unset($env, $cle, $mdp, $user);
