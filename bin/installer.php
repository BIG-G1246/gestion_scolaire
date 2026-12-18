<?php
// bin/installer.php
// Crée le fichier .env de l'école : clé secrète aléatoire + mot de passe MySQL aléatoire.
// À lancer UNE fois par installation (sur Windows avec XAMPP) :
//     C:\xampp\php\php.exe bin\installer.php
// Il affiche ensuite les commandes SQL à coller dans phpMyAdmin pour créer l'utilisateur MySQL.

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Réservé à la ligne de commande.");
}

$racine = dirname(__DIR__);
$fichier = $racine . "/.env";

function demander(string $question, string $defaut = ""): string
{
    echo $question . ($defaut !== "" ? " [" . $defaut . "]" : "") . " : ";
    $reponse = trim((string) fgets(STDIN));
    return $reponse === "" ? $defaut : $reponse;
}

/** Mot de passe aléatoire lisible (sans caractères qui gênent dans un fichier ou en SQL). */
function aleatoire(int $longueur): string
{
    $alphabet = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789";
    $texte = "";
    for ($i = 0; $i < $longueur; $i++) {
        $texte .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $texte;
}

if (is_file($fichier) && strtolower(demander("Un fichier .env existe déjà. Le remplacer ? (oui/non)", "non")) !== "oui") {
    exit("Rien n'a été changé.\n");
}

echo "\n=== Installation de Gestion Scolaire ===\n";
echo "Appuyez sur Entrée pour garder la valeur proposée entre crochets.\n\n";

$env      = demander("Environnement (local ou production)", "local") === "production" ? "production" : "local";
$base_url = demander("Adresse du dossier public (vide si le site est à la racine)", $env === "local" ? "/gestion_scolaire/public" : "");
$edition  = demander("Édition (demo, finale ou premium)", "premium");
$ecole    = demander("Nom de l'établissement", "Complexe scolaire et universitaire BIG-G");
$ville    = demander("Ville et pays", "Brazzaville, République du Congo");
$https    = $env === "production" ? "1" : "0";
$app_url  = $env === "production" ? rtrim(demander("Adresse complète du site (ex. https://www.monecole.cg)", ""), "/") : "";
$contact  = demander("E-mail de contact de l'établissement (confidentialité)", "");
$hote     = demander("Serveur MySQL", "localhost");
$base     = demander("Nom de la base", "gestion_scolaire");
$user     = demander("Utilisateur MySQL dédié (pas root)", "gs_app");
$mdp_db   = demander("Mot de passe MySQL (Entrée = en générer un)", "");
if ($mdp_db === "") {
    $mdp_db = aleatoire(24);
}
$cle = bin2hex(random_bytes(32));   // 64 caractères hexadécimaux = 256 bits de hasard

$contenu = "# Fichier .env créé le " . date("d/m/Y à H:i") . " par bin/installer.php\n"
    . "# NE JAMAIS l'envoyer sur GitHub ni le partager.\n"
    . "APP_ENV=$env\n"
    . "BASE_URL=$base_url\n"
    . "EDITION=$edition\n"
    . "NOM_ECOLE=\"" . str_replace('"', "", $ecole) . "\"\n"
    . "VILLE_ECOLE=\"" . str_replace('"', "", $ville) . "\"\n"
    . "FORCER_HTTPS=$https\n"
    . "APP_URL=$app_url\n"
    . "CONTACT_EMAIL=" . str_replace(["\n", "\r", " "], "", $contact) . "\n"
    . "DB_HOTE=$hote\n"
    . "DB_BASE=$base\n"
    . "DB_UTILISATEUR=$user\n"
    . "DB_MOT_DE_PASSE=$mdp_db\n"
    . "CLE_SECRETE=$cle\n";

if (file_put_contents($fichier, $contenu) === false) {
    exit("Impossible d'écrire $fichier.\n");
}
@chmod($fichier, 0600);

echo "\n✔ Fichier .env créé : $fichier\n";
echo "  Clé secrète générée (64 caractères). Gardez une copie du fichier .env en lieu sûr.\n\n";
echo "=== À coller dans phpMyAdmin (onglet SQL), connecté en root ===\n\n";
echo "CREATE USER IF NOT EXISTS '$user'@'localhost' IDENTIFIED BY '$mdp_db';\n";
echo "ALTER USER '$user'@'localhost' IDENTIFIED BY '$mdp_db';\n";
echo "GRANT SELECT, INSERT, UPDATE, DELETE ON `$base`.* TO '$user'@'localhost';\n";
echo "FLUSH PRIVILEGES;\n\n";
echo "(Chez un hébergeur, créez plutôt l'utilisateur depuis son panneau et recopiez ses informations dans .env.)\n";
