<?php
// bin/preparer_version.php : à lancer par le DÉVELOPPEUR avant de livrer une version.
// Écrit app/manifeste.json, la liste des fichiers de la version avec leur empreinte.
// L'application s'en sert pour repérer un fichier oublié ou coupé pendant l'envoi (FileZilla).
//     php bin/preparer_version.php             écrit le manifeste
//     php bin/preparer_version.php --verifier  échoue si le manifeste n'est plus à jour
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Réservé à la ligne de commande.");
}
$racine = dirname(__DIR__);
require $racine . "/app/mises_a_jour.php";

$fichiers = [];
foreach (["app", "bin", "config", "public", "sql"] as $dossier) {
    $parcours = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$racine/$dossier", FilesystemIterator::SKIP_DOTS));
    foreach ($parcours as $f) {
        $chemin = str_replace("\\", "/", substr($f->getPathname(), strlen($racine) + 1));
        // Pas le manifeste lui-même, ni les photos des élèves d'avant la version 7.
        if ($chemin !== "app/manifeste.json" && !str_starts_with($chemin, "public/uploads/")) {
            $fichiers[$chemin] = empreinte_fichier("$racine/$chemin");
        }
    }
}
$fichiers[".htaccess"] = empreinte_fichier("$racine/.htaccess");
ksort($fichiers);
$json = json_encode(["version" => VERSION_APPLICATION, "fichiers" => $fichiers], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";

if (in_array("--verifier", $argv, true)) {
    if ((string) @file_get_contents("$racine/app/manifeste.json") !== $json) {
        fwrite(STDERR, "app/manifeste.json n'est plus à jour : lancez php bin/preparer_version.php\n");
        exit(1);
    }
    exit("Manifeste à jour.\n");
}
file_put_contents("$racine/app/manifeste.json", $json);
echo count($fichiers) . " fichiers, version " . VERSION_APPLICATION . ".\n";
