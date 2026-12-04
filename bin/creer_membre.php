<?php
// bin/creer_membre.php
// Crée un compte du personnel, ou RÉINITIALISE un compte existant (directeur qui a perdu
// son mot de passe ou son téléphone de double authentification). Ligne de commande uniquement :
//     C:\xampp\php\php.exe bin\creer_membre.php
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Réservé à la ligne de commande.");
}

require __DIR__ . "/../config/config.php";
require RACINE . "/app/securite.php";

function demander(string $question): string
{
    echo $question;
    return rtrim((string) fgets(STDIN), "\r\n");
}

$login = trim(demander("Identifiant : "));
if ($login === "" || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $login)) {
    exit("Identifiant invalide (3 à 50 lettres, chiffres, point, tiret).\n");
}

$req = $pdo->prepare("SELECT id FROM membres WHERE login = :login");
$req->execute(["login" => $login]);
$id = $req->fetchColumn();

if ($id !== false && strtolower(trim(demander("Ce compte existe. Le réinitialiser (nouveau mot de passe, double authentification retirée) ? (oui/non) : "))) !== "oui") {
    exit("Rien n'a été changé.\n");
}

$mdp = demander("Mot de passe (10 caractères minimum, lettres et chiffres) : ");
$erreurs = erreurs_mot_de_passe($mdp, [$login]);
if (!empty($erreurs)) {
    exit(implode("\n", $erreurs) . "\n");
}
$hash = password_hash($mdp, PASSWORD_DEFAULT);

if ($id !== false) {
    $pdo->prepare("UPDATE membres SET mdp_hash = :hash, mdp_a_changer = 0, totp_secret = NULL,
                   version_session = version_session + 1 WHERE id = :id")->execute(["hash" => $hash, "id" => $id]);
    $pdo->prepare("DELETE FROM tentatives WHERE cle = :cle")->execute(["cle" => mb_strtolower($login)]);
    exit("Compte réinitialisé. Les sessions ouvertes ont été fermées.\n");
}

$role = trim(demander("Rôle (membre ou admin) : "));
if (!in_array($role, ["membre", "admin"], true)) {
    exit("Rôle invalide.\n");
}
$pdo->prepare("INSERT INTO membres (login, mdp_hash, role) VALUES (:login, :hash, :role)")
    ->execute(["login" => $login, "hash" => $hash, "role" => $role]);
echo "Compte créé.\n";
