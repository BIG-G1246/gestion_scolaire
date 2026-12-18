<?php
// app/securite.php  (version 7)
// Toutes les protections de l'application, réunies dans un seul fichier :
//   - session sécurisée (cookie Secure, mode strict, durée maximale, fermeture de toutes les sessions) ;
//   - en-têtes HTTP de sécurité (HTTPS forcé, HSTS, CSP avec nonce, anti-clickjacking...) ;
//   - limitation des essais (brute-force) en base de données, par identifiant et par adresse IP ;
//   - règles des mots de passe ; codes du portail ; petite question anti-robot ; double authentification (TOTP).

/* =====================================================================
 * 1. HTTPS, session et en-têtes
 * ===================================================================== */

/** La page a-t-elle été demandée en https:// ? (directement ou derrière le proxy de l'hébergeur) */
function est_https(): bool
{
    return (!empty($_SERVER["HTTPS"]) && strtolower((string) $_SERVER["HTTPS"]) !== "off")
        || (int) ($_SERVER["SERVER_PORT"] ?? 0) === 443
        || strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https";
}

/** En ligne (FORCER_HTTPS=1 dans .env) : toute adresse http:// est redirigée vers https://. */
function forcer_https(): void
{
    if (FORCER_HTTPS && !est_https()) {
        $hote = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', "", (string) ($_SERVER["HTTP_HOST"] ?? ""));
        header("Location: https://" . $hote . ($_SERVER["REQUEST_URI"] ?? "/"), true, 301);
        exit;
    }
}

/** Démarre la session avec un cookie protégé. */
function demarrer_session(): void
{
    ini_set("session.use_strict_mode", "1");    // refuse un identifiant de session inventé par un attaquant
    ini_set("session.use_only_cookies", "1");   // jamais d'identifiant de session dans l'adresse
    ini_set("session.cookie_httponly", "1");
    session_name("GESTION_SCOLAIRE");
    session_set_cookie_params([
        "lifetime" => 0,                          // le cookie disparaît à la fermeture du navigateur
        "path"     => "/",
        "secure"   => FORCER_HTTPS || est_https(), // envoyé uniquement en https:// (en ligne)
        "httponly" => true,                       // invisible pour JavaScript (vol par XSS impossible)
        "samesite" => "Lax",                      // pas envoyé par les formulaires d'autres sites
    ]);
    session_start();
}

/** Nonce de la page : un nombre aléatoire, différent à chaque page, autorisé par la CSP. */
function nonce_csp(): string
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

/** Attribut à mettre dans chaque balise <script> écrite dans une vue : <script <?= nonce_attr() ?>> */
function nonce_attr(): string
{
    return 'nonce="' . nonce_csp() . '"';
}

/** En-têtes de sécurité envoyés avec chaque page. */
function envoyer_entetes_securite(): void
{
    // Content-Security-Policy : le navigateur n'exécute QUE nos fichiers JS (dossier public/js)
    // et les <script> qui portent le nonce de la page. Un script injecté par un pirate est bloqué.
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'nonce-" . nonce_csp() . "'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
        . (FORCER_HTTPS ? "; upgrade-insecure-requests" : ""));   // en ligne : toute ressource http:// est chargée en https://
    header("X-Frame-Options: DENY");                    // interdit d'afficher le site dans un cadre (clickjacking)
    header("X-Content-Type-Options: nosniff");          // le navigateur respecte le type annoncé des fichiers
    header("Referrer-Policy: same-origin");             // nos adresses ne sont pas transmises aux autres sites
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    if (FORCER_HTTPS && est_https()) {
        // HSTS : pendant 1 an, le navigateur n'utilisera plus que https:// pour ce site.
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
    }
}

/** Durée maximale d'une session, même active : 8 heures (une journée de travail). */
const SESSION_DUREE_MAX = 8 * 3600;

/** Ouvre la session d'un compte après une connexion réussie. */
function ouvrir_session(string $type, array $compte): void
{
    session_regenerate_id(true);   // nouvel identifiant : un identifiant volé avant la connexion ne sert plus
    $_SESSION["compte_type"] = $type;   // "membre" ou "etudiant"
    $_SESSION["compte_id"] = (int) $compte["id"];
    $_SESSION["version_session"] = (int) ($compte["version_session"] ?? 0);
    $_SESSION["debut"] = time();
    $_SESSION["dernier"] = time();
    $_SESSION["mdp_a_changer"] = (int) ($compte["mdp_a_changer"] ?? 0) === 1;
}

/** Ferme la session en cours et renvoie vers la page de connexion. */
function fermer_session(array $params = []): never
{
    $_SESSION = [];
    session_destroy();
    rediriger("connexion", $params);
}

/**
 * À chaque page : durée maximale atteinte ? compte supprimé ? « Déconnecter partout » demandé
 * (version_session changée en base) ? Si oui, la session est fermée.
 */
function verifier_session(): void
{
    global $pdo;
    if (!est_connecte()) {
        return;
    }
    if (!isset($_SESSION["compte_type"], $_SESSION["debut"]) || time() - $_SESSION["debut"] > SESSION_DUREE_MAX) {
        fermer_session(["expire" => 1]);
    }
    $table = $_SESSION["compte_type"] === "etudiant" ? "etudiants" : "membres";
    $req = $pdo->prepare("SELECT version_session, mdp_a_changer FROM $table WHERE id = :id");
    $req->execute(["id" => (int) $_SESSION["compte_id"]]);
    $compte = $req->fetch();
    if (!$compte || (int) $compte["version_session"] !== (int) $_SESSION["version_session"]) {
        fermer_session(["expire" => 1]);
    }
    $_SESSION["mdp_a_changer"] = (int) $compte["mdp_a_changer"] === 1;
}

/** Augmente version_session : toutes les sessions ouvertes de ce compte seront fermées. */
function invalider_sessions(string $type, int $id): int
{
    global $pdo;
    $table = $type === "etudiant" ? "etudiants" : "membres";
    $pdo->prepare("UPDATE $table SET version_session = version_session + 1 WHERE id = :id")->execute(["id" => $id]);
    $req = $pdo->prepare("SELECT version_session FROM $table WHERE id = :id");
    $req->execute(["id" => $id]);
    return (int) $req->fetchColumn();
}

/* =====================================================================
 * 2. Limitation des essais (anti brute-force), stockée en BASE DE DONNÉES
 *    (et non dans la session, qu'un robot peut jeter à chaque essai)
 * ===================================================================== */

function ip_client(): string
{
    return substr((string) ($_SERVER["REMOTE_ADDR"] ?? "0.0.0.0"), 0, 45);
}

function tentative_ajouter(string $type, string $cle = ""): void
{
    global $pdo;
    $pdo->prepare("INSERT INTO tentatives (type, cle, ip, cree_le) VALUES (:type, :cle, :ip, :le)")
        ->execute(["type" => $type, "cle" => mb_substr($cle, 0, 100), "ip" => ip_client(), "le" => date("Y-m-d H:i:s")]);
    if (random_int(1, 50) === 1) {   // de temps en temps, on efface les lignes de plus d'un jour
        $pdo->prepare("DELETE FROM tentatives WHERE cree_le < :limite")
            ->execute(["limite" => date("Y-m-d H:i:s", time() - 86400)]);
    }
}

/** [nombre, date de la dernière] des tentatives d'un type, pour une clé OU une IP, sur une durée. */
function tentatives_compter(string $type, string $champ, string $valeur, int $secondes): array
{
    global $pdo;
    $champ = $champ === "ip" ? "ip" : "cle";
    $req = $pdo->prepare("SELECT COUNT(*) AS n, MAX(cree_le) AS derniere FROM tentatives
                          WHERE type = :type AND $champ = :valeur AND cree_le > :depuis");
    $req->execute(["type" => $type, "valeur" => $valeur, "depuis" => date("Y-m-d H:i:s", time() - $secondes)]);
    $r = $req->fetch();
    return [(int) $r["n"], $r["derniere"] !== null ? strtotime($r["derniere"]) : null];
}

function tentatives_effacer(string $type, string $cle): void
{
    global $pdo;
    $pdo->prepare("DELETE FROM tentatives WHERE type = :type AND cle = :cle")->execute(["type" => $type, "cle" => $cle]);
}

/**
 * Connexion bloquée ? Renvoie le nombre de secondes d'attente (0 = autorisée).
 *  - par identifiant : après 5 échecs, attente de 1 min, puis 2, 4, 8... jusqu'à 60 min (délai croissant) ;
 *  - par adresse IP  : 20 échecs en 15 minutes (tous identifiants confondus) = 15 minutes de blocage.
 */
function connexion_attente(string $login, string $type = "connexion"): int
{
    $attente = 0;
    if ($login !== "") {
        [$n, $derniere] = tentatives_compter($type, "cle", mb_strtolower($login), 86400);
        if ($n >= 5 && $derniere !== null) {
            $delai = min(3600, 60 * (2 ** min(6, $n - 5)));
            $attente = max($attente, $derniere + $delai - time());
        }
    }
    [$n_ip, $derniere_ip] = tentatives_compter($type, "ip", ip_client(), 900);
    if ($n_ip >= 20 && $derniere_ip !== null) {
        $attente = max($attente, $derniere_ip + 900 - time());
    }
    return max(0, $attente);
}

/** "3 minutes" à partir d'un nombre de secondes. */
function duree_fr(int $secondes): string
{
    $minutes = max(1, (int) ceil($secondes / 60));
    return $minutes . " minute" . ($minutes > 1 ? "s" : "");
}

/**
 * Hash d'un mot de passe que personne ne connaît. Quand l'identifiant n'existe pas, on vérifie
 * quand même le mot de passe contre ce hash : la réponse prend le même temps, et un attaquant
 * ne peut plus deviner quels identifiants existent en mesurant la durée.
 */
const HASH_FACTICE = '$2y$10$E.0jMkqoEcLs/xLeHlYMFeZHfKVxqCm3SwSTrP90Uq.QCDEtnZAB6';

/* =====================================================================
 * 3. Mots de passe
 * ===================================================================== */

/**
 * Règles communes à TOUS les comptes (personnel et étudiants). Renvoie la liste des erreurs.
 * $interdits : textes qui ne doivent pas apparaître dans le mot de passe (identifiant, matricule, nom).
 */
function erreurs_mot_de_passe(string $mdp, array $interdits = []): array
{
    $erreurs = [];
    if (mb_strlen($mdp) < 10) {
        $erreurs[] = "Le mot de passe doit contenir au moins 10 caractères.";
    }
    if (strlen($mdp) > 72) {
        $erreurs[] = "Le mot de passe est trop long (72 caractères au plus).";
    }
    if (!preg_match('/\p{L}/u', $mdp) || !preg_match('/\d/', $mdp)) {
        $erreurs[] = "Le mot de passe doit contenir au moins une lettre et un chiffre.";
    }
    $bas = mb_strtolower($mdp);
    $courants = ["123456789", "1234567890", "azertyuiop", "qwertyuiop", "motdepasse", "password", "azerty123",
                 "abcdef123", "abc123456", "000000000", "111111111", "iloveyou", "bienvenue", "soleil123",
                 "brazzaville", "congo", "gestion", "scolaire", "ecole", "etudiant", "directeur", "secretaire", "admin"];
    foreach ($courants as $c) {
        if (str_contains($bas, $c)) {
            $erreurs[] = "Ce mot de passe est trop courant ou trop facile à deviner.";
            break;
        }
    }
    if (preg_match('/^(.)\1+$/u', $mdp) || count(array_unique(mb_str_split($mdp))) < 4) {
        $erreurs[] = "Le mot de passe doit contenir des caractères variés.";
    }
    foreach ($interdits as $texte) {
        $texte = mb_strtolower(trim((string) $texte));
        if (mb_strlen($texte) >= 3 && str_contains($bas, $texte)) {
            $erreurs[] = "Le mot de passe ne doit pas contenir l'identifiant, le matricule ou le nom.";
            break;
        }
    }
    return array_values(array_unique($erreurs));
}

/* =====================================================================
 * 4. Portail public : code d'accès de l'élève, matricule non séquentiel, question anti-robot
 * ===================================================================== */

/** Texte aléatoire sans caractères ambigus (pas de 0/O, 1/I/L). random_int = générateur sûr. */
function texte_aleatoire(int $longueur, string $alphabet = "ABCDEFGHJKMNPQRSTUVWXYZ23456789"): string
{
    $texte = "";
    for ($i = 0; $i < $longueur; $i++) {
        $texte .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $texte;
}

/** Code d'accès au portail (8 caractères, environ 850 milliards de possibilités). */
function nouveau_code_portail(): string
{
    return texte_aleatoire(8);
}

/** Matricule proposé à l'inscription : E + année + 5 caractères au hasard (ex. E26K7Q4M), impossible à deviner à la suite. */
function matricule_suggere(): string
{
    return "E" . date("y") . texte_aleatoire(5, "ABCDEFGHJKMNPQRSTUVWXYZ23456789");
}

/** Petite question anti-robot (CAPTCHA simple) : la réponse est gardée dans la session. */
function captcha_question(): string
{
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $_SESSION["captcha"] = $a + $b;
    $mots = ["", "un", "deux", "trois", "quatre", "cinq", "six", "sept", "huit", "neuf"];
    return "Combien font " . $mots[$a] . " plus " . $mots[$b] . " ?";
}

function captcha_verifier(): bool
{
    $attendu = $_SESSION["captcha"] ?? null;
    unset($_SESSION["captcha"]);   // une question ne sert qu'une fois
    return $attendu !== null && post("captcha") !== "" && (int) post("captcha") === (int) $attendu;
}

/* =====================================================================
 * 5. Double authentification (TOTP), comme Google Authenticator
 *    Le téléphone et le serveur partagent un secret. Toutes les 30 secondes, chacun calcule
 *    un code à 6 chiffres à partir du secret et de l'heure : les deux codes doivent être égaux.
 * ===================================================================== */

function base32_encoder(string $octets): string
{
    $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
    $bits = "";
    foreach (str_split($octets) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, "0", STR_PAD_LEFT);
    }
    $texte = "";
    foreach (str_split($bits, 5) as $bloc) {
        $texte .= $alphabet[bindec(str_pad($bloc, 5, "0"))];
    }
    return $texte;
}

function base32_decoder(string $texte): string
{
    $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
    $bits = "";
    foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', "", $texte))) as $c) {
        $bits .= str_pad(decbin(strpos($alphabet, $c)), 5, "0", STR_PAD_LEFT);
    }
    $octets = "";
    foreach (str_split($bits, 8) as $bloc) {
        if (strlen($bloc) === 8) {
            $octets .= chr(bindec($bloc));
        }
    }
    return $octets;
}

function totp_nouveau_secret(): string
{
    return base32_encoder(random_bytes(20));   // 160 bits, format accepté par toutes les applications
}

/** Code à 6 chiffres pour une tranche de 30 secondes (RFC 6238). */
function totp_code(string $secret, int $tranche): string
{
    $hash = hash_hmac("sha1", pack("J", $tranche), base32_decoder($secret), true);
    $decalage = ord($hash[19]) & 0x0F;
    $nombre = ((ord($hash[$decalage]) & 0x7F) << 24) | (ord($hash[$decalage + 1]) << 16)
            | (ord($hash[$decalage + 2]) << 8) | ord($hash[$decalage + 3]);
    return str_pad((string) ($nombre % 1000000), 6, "0", STR_PAD_LEFT);
}

/** Accepte le code de la tranche actuelle, de la précédente et de la suivante (horloge du téléphone un peu décalée). */
function totp_verifier(string $secret, string $code): bool
{
    $code = preg_replace('/\D/', "", $code);
    if (strlen($code) !== 6) {
        return false;
    }
    $t = intdiv(time(), 30);
    foreach ([-1, 0, 1] as $d) {
        if (hash_equals(totp_code($secret, $t + $d), $code)) {
            return true;
        }
    }
    return false;
}
