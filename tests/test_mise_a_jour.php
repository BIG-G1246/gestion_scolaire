<?php
// tests/test_mise_a_jour.php : vérifie qu'une école qui travaille déjà peut être mise à jour sans rien perdre.
//     php tests/test_mise_a_jour.php        (variables : TEST_DB_HOTE, TEST_DB_USER, TEST_DB_MDP)
// Travaille dans une base et un dossier TEMPORAIRES : ni votre base ni votre .env ne sont touchés.
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    exit;
}
$source = dirname(__DIR__);
$copie = sys_get_temp_dir() . "/gs_test_" . bin2hex(random_bytes(4));
$base = basename($copie);
$hote = getenv("TEST_DB_HOTE") ?: "127.0.0.1";
$user = getenv("TEST_DB_USER") ?: "root";
$mdp = getenv("TEST_DB_MDP") ?: "";
$port = random_int(20000, 40000);
$url = "http://127.0.0.1:$port";
$nb = 0;

function verifier(string $quoi, bool $ok): void
{
    global $nb;
    echo($ok ? "  ok     " : "  ÉCHEC  ") . $quoi . "\n";
    if (!$ok) {
        exit(1);
    }
    $nb++;
}

/** Un petit navigateur : garde les cookies. Renvoie [code HTTP, page]. */
function page(string $chemin, ?array $post = null, string $qui = "directeur"): array
{
    global $url, $copie;
    $c = curl_init($url . $chemin);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_PROXY => "",
        CURLOPT_COOKIEJAR => "$copie/$qui.cookies", CURLOPT_COOKIEFILE => "$copie/$qui.cookies", CURLOPT_TIMEOUT => 120]);
    if ($post !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $html = (string) curl_exec($c);
    return [(int) curl_getinfo($c, CURLINFO_HTTP_CODE), $html];
}
function jeton(string $html): string
{
    return preg_match('/name="csrf" value="([^"]+)/', $html, $m) ? $m[1] : "";
}

// ----- Préparation : une école en version 6, avec des données, des accents et des apostrophes -----
exec("cp -r " . escapeshellarg($source) . " " . escapeshellarg($copie));
exec("rm -rf " . escapeshellarg("$copie/.env") . " " . escapeshellarg("$copie/.git"));
array_map("unlink", glob("$copie/stockage/sauvegardes/base_*") ?: []);
require $copie . "/app/mises_a_jour.php";
date_default_timezone_set("Africa/Brazzaville");
$pdo = new PDO("mysql:host=$hote;charset=utf8mb4", $user, $mdp, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
$pdo->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$base`");
$serveur = null;
register_shutdown_function(function () use ($pdo, $base, $copie, &$serveur): void {
    if ($serveur) {
        proc_terminate($serveur);
    }
    $pdo->exec("DROP DATABASE IF EXISTS `$base`");
    $pdo->exec("DROP USER IF EXISTS '{$base}'@'%'");
    exec("rm -rf " . escapeshellarg($copie));
});

function lancer(PDO $pdo, string $fichier): void
{
    global $copie;
    foreach (sql_decouper(file_get_contents("$copie/sql/$fichier")) as $r) {
        if (!sql_requete_ignoree($r)) {
            $pdo->exec($r);
        }
    }
}
foreach (["gestion_scolaire.sql", "jeu_essai.sql", "migration_validations.sql", "migration_v5_congo.sql", "migration_signatures.sql"] as $f) {
    lancer($pdo, $f);
}
$pdo->prepare("INSERT INTO membres (login, mdp_hash, role) VALUES ('chef', ?, 'admin'), ('secretaire1', ?, 'membre')")
    ->execute([password_hash("Lumiere2938x", PASSWORD_DEFAULT), password_hash("Lumiere2938x", PASSWORD_DEFAULT)]);
$texte = "L'élève N'Goma \\ \"cité\" ;\nligne 2 -- pas un commentaire ✅";
$pdo->prepare("INSERT INTO rapports (auteur, titre, categorie, points_positifs, points_negatifs) VALUES ('secretaire1', 'Essai', 'Autre', ?, '')")->execute([$texte]);
$pdo->exec("CREATE USER '$base'@'%' IDENTIFIED BY 'motdepasse12345'");
$pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `$base`.* TO '$base'@'%'");
file_put_contents("$copie/.env", "APP_ENV=local\nBASE_URL=\nEDITION=premium\nNOM_ECOLE=\"École test\"\nDB_HOTE=$hote\nDB_BASE=$base\n"
    . "DB_UTILISATEUR=$base\nDB_MOT_DE_PASSE=motdepasse12345\nCLE_SECRETE=" . bin2hex(random_bytes(32)) . "\n");

/** Structure et contenu de toute la base, pour comparer « avant » et « après ». */
function photo(PDO $pdo): array
{
    $p = [];
    foreach (tables_base($pdo) as $t) {
        // Le compteur AUTO_INCREMENT avance même quand un INSERT est refusé : ce n'est pas une donnée.
        $p[$t] = [preg_replace('/ AUTO_INCREMENT=\d+/', "", $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1]), $pdo->query("CHECKSUM TABLE `$t`")->fetch()["Checksum"]];
    }
    return $p;
}

echo "1) Sauvegarde et restauration\n";
$avant = photo($pdo);
$s = sauvegarder_base($pdo);
$pdo->exec("DELETE FROM etudiants");
$pdo->exec("CREATE TABLE en_trop (id INT)");
restaurer_base($pdo, $s);
verifier("la base restaurée est identique, structure et contenu", photo($pdo) === $avant);
verifier("le texte avec accents, apostrophes et retours à la ligne est intact",
    $pdo->query("SELECT points_positifs FROM rapports WHERE titre = 'Essai'")->fetchColumn() === $texte);
file_put_contents(dossier_sauvegardes() . "/base_coupee.sql", "SET NAMES utf8mb4;\nDROP TABLE membres;\n");
try {
    restaurer_base($pdo, "base_coupee.sql");
    $refuse = false;
} catch (RuntimeException) {
    $refuse = true;
}
verifier("une sauvegarde coupée est refusée sans toucher à la base", $refuse && photo($pdo) === $avant);
unlink(dossier_sauvegardes() . "/base_coupee.sql");

echo "2) Mises à jour ratées : tout doit revenir comme avant\n";
$pannes = [
    "erreur SQL au milieu" => "ALTER TABLE etudiants ADD COLUMN essai INT; CREATE TABLE neuve (id INT); UPDATE notes SET valeur = 0; REQUETE IMPOSSIBLE;",
    "des lignes supprimées" => "ALTER TABLE etudiants ADD COLUMN essai INT; DELETE FROM notes LIMIT 1;",
    "script incomplet"      => "CREATE TABLE neuve (id INT);",
];
foreach ($pannes as $nom => $sql) {
    file_put_contents("$copie/sql/panne.sql", $sql);
    $message = "";
    try {
        appliquer_mises_a_jour($pdo, ["panne" => ["titre" => "x", "fichier" => "panne.sql", "preuves" => ["etudiants" => ["essai"]]]]);
    } catch (RuntimeException $ex) {
        $message = $ex->getMessage();
    }
    verifier($nom, str_contains($message, "remise exactement comme avant") && photo($pdo) === $avant && !maintenance_active());
}
unlink("$copie/sql/panne.sql");

echo "3) Anciens scripts relancés par erreur\n";
foreach (["gestion_scolaire.sql", "jeu_essai.sql", "migration_v5_congo.sql"] as $f) {
    try {
        lancer($pdo, $f);
        $arret = false;
    } catch (PDOException) {
        $arret = true;
    }
    verifier("$f s'arrête sans rien changer", $arret && photo($pdo) === $avant);
}
verifier("aucun script ne supprime la base", !preg_match('/^\s*DROP\s+DATABASE/mi', implode("\n", array_map("file_get_contents", glob("$copie/sql/*.sql")))));

echo "4) Mise à jour réelle dans le navigateur : version 6 vers version " . VERSION_APPLICATION . "\n";
$serveur = proc_open(["php", "-S", "127.0.0.1:$port", "-t", "$copie/public"], [1 => ["file", "/dev/null", "w"], 2 => ["file", "/dev/null", "w"]], $tubes);
for ($i = 0; $i < 50 && !@fsockopen("127.0.0.1", $port); $i++) {
    usleep(100000);
}
$compte = compter_lignes($pdo);
[$code, $h] = page("/index.php");
verifier("les visiteurs voient la page d'attente (503)", $code === 503 && str_contains($h, "Mise à jour en cours"));
[$code, $h] = page("/maj.php");
verifier("maj.php liste la version 7", $code === 200 && str_contains($h, "(version 7)"));
$envoi = ["csrf" => jeton($h), "login" => "chef", "mdp" => "Lumiere2938x", "mysql_admin" => "", "mysql_mdp" => ""];
verifier("mauvais mot de passe refusé", str_contains(page("/maj.php", ["mdp" => "faux"] + $envoi)[1], "incorrect"));
verifier("la secrétaire est refusée", str_contains(page("/maj.php", ["login" => "secretaire1"] + $envoi)[1], "incorrect"));
verifier("sans administrateur MySQL : message clair", str_contains(page("/maj.php", $envoi)[1], "pas le droit de modifier"));
rename("$copie/sql/migration_v7_securite.sql", "$copie/v7.sql");
verifier("fichier oublié pendant l'envoi : mise à jour bloquée", str_contains(page("/maj.php", $envoi)[1], "pas complet"));
rename("$copie/v7.sql", "$copie/sql/migration_v7_securite.sql");
verifier("rien n'a changé après ces refus", photo($pdo) === $avant);
[$code, $h] = page("/maj.php", ["mysql_admin" => $user, "mysql_mdp" => $mdp] + $envoi);
verifier("mise à jour réussie", str_contains($h, "Mise à jour terminée"));
$apres = compter_lignes($pdo);
verifier("aucune ligne perdue", array_filter($compte, fn($n, $t) => $apres[$t] < $n, ARRAY_FILTER_USE_BOTH) === []);
verifier("relancer ne fait rien", str_contains(page("/maj.php")[1], "rien à faire"));

echo "5) L'application après la mise à jour\n";
[$code, $h] = page("/index.php?action=connexion");
page("/index.php?action=connexion", ["csrf" => jeton($h), "login" => "chef", "mdp" => "Lumiere2938x"]);
$vues = [];
$a_voir = ["/index.php?action=tableau_bord"];
$par_action = [];
while ($a_voir !== []) {
    $u = array_shift($a_voir);
    preg_match('/action=(\w+)/', $u, $m);
    $action = $m[1] ?? "";
    if (isset($vues[$u]) || $action === "deconnexion" || ($par_action[$action] ?? 0) >= 6) {
        continue;
    }
    $par_action[$action] = ($par_action[$action] ?? 0) + 1;
    [$code, $h] = page($u);
    $vues[$u] = $code;
    if ($code !== 200) {
        verifier("page $u (code $code)", false);
    }
    preg_match_all('/href="([^"]*index\.php\?action=[^"#]*)/', $h, $liens);
    foreach ($liens[1] as $l) {
        $l = html_entity_decode($l);
        if (str_starts_with($l, "/")) {
            $a_voir[] = $l;
        }
    }
}
verifier(count($vues) . " pages du directeur ouvertes sans erreur", count($vues) > 50 && isset($par_action["sauvegardes"]));
[$code, $h] = page("/index.php?action=sauvegardes");
[$code, $h] = page("/index.php?action=sauvegarde_creer", ["csrf" => jeton($h)]);
verifier("sauvegarde depuis le menu", str_contains($h, "Sauvegarde créée") && str_contains($h, "Tous les fichiers de la version sont présents"));
preg_match('/name="nom" value="([^"]+)/', $h, $m);
[$code, $zip] = page("/index.php?action=sauvegarde_telecharger", ["csrf" => jeton($h), "nom" => $m[1], "images" => class_exists("ZipArchive") ? 1 : 0]);
verifier("téléchargement", $code === 200 && in_array(substr($zip, 0, 2), ["PK", "\x1f\x8b"], true));
[$code, $h] = page("/index.php?action=sauvegarde_telecharger", ["csrf" => jeton($h), "nom" => "../../.env"]);
verifier("impossible de télécharger un autre fichier", !str_contains($h, "CLE_SECRETE"));
verifier("une page réservée reste fermée au public", !str_contains(page("/index.php?action=sauvegardes", null, "visiteur")[1], "Faire une sauvegarde"));
$erreurs = array_filter(@file("$copie/stockage/logs/php_erreurs.log") ?: [], fn($l) => str_contains($l, "PHP ") || str_contains($l, "[gestion_scolaire]"));
verifier("aucune erreur dans le journal PHP" . ($erreurs ? " : " . implode("", $erreurs) : ""), $erreurs === []);
echo "\n$nb vérifications réussies.\n";
