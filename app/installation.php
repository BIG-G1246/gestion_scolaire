<?php
// app/installation.php  (version 10 : assistant d'installation)
// Les fonctions qui installent l'application dans une base de données VIDE :
//   - découper un fichier .sql en requêtes ;
//   - exécuter les scripts du dossier sql/ dans le bon ordre (schéma + toutes les mises à jour) ;
//   - vider les données de démonstration pour une école neuve ;
//   - créer le compte du directeur et écrire le fichier .env.
// Utilisé par public/installer.php (l'assistant dans le navigateur).
// Aucune vue, aucun déclencheur (trigger), aucune procédure : interdits chez les hébergeurs gratuits.

/** Les scripts SQL, dans l'ordre où l'application les a reçus (version 1 à version 7). */
const INSTALLATION_SCRIPTS = [
    "gestion_scolaire.sql",       // tables de base
    "jeu_essai.sql",              // (la V2 est déjà dans gestion_scolaire.sql) premières classes et matières (les élèves sont retirés ensuite si école neuve)
    "migration_validations.sql",  // V4 : validations, rapports, demandes, toutes les classes
    "migration_v5_congo.sql",     // V5 : programmes du Congo, université, emplois du temps
    "migration_signatures.sql",   // V6 : signatures et cachet
    "migration_v7_securite.sql",  // V7 : sécurité
];

/** Tables vidées pour une école neuve. Classes, matières, programmes et emplois du temps sont gardés. */
const INSTALLATION_TABLES_DEMO = [
    "historique_notes", "notes", "demandes_bulletin", "notifications", "rapports", "mouvements",
    "journal", "tentatives", "publications", "etudiants", "membres",
];

/**
 * Découpe le texte d'un fichier .sql en requêtes séparées par « ; ».
 * Les « ; » écrits à l'intérieur d'un texte entre apostrophes ne coupent pas la requête,
 * et les commentaires (-- ..., # ..., /* ... *\/) sont retirés.
 */
function sql_decouper(string $sql): array
{
    $requetes = [];
    $courante = "";
    $longueur = strlen($sql);
    $guillemet = null;   // ' ou " ou ` quand on est dans un texte

    for ($i = 0; $i < $longueur; $i++) {
        $c = $sql[$i];
        $suivant = $sql[$i + 1] ?? "";

        if ($guillemet !== null) {
            $courante .= $c;
            if ($c === "\\" && $guillemet !== "`") {          // caractère échappé : \' ou \\
                $courante .= $suivant;
                $i++;
            } elseif ($c === $guillemet) {
                if ($suivant === $guillemet) {                // '' = apostrophe dans le texte
                    $courante .= $suivant;
                    $i++;
                } else {
                    $guillemet = null;
                }
            }
            continue;
        }

        if ($c === "'" || $c === '"' || $c === "`") {
            $guillemet = $c;
            $courante .= $c;
        } elseif (($c === "-" && $suivant === "-") || $c === "#") {
            $fin = strpos($sql, "\n", $i);                    // commentaire jusqu'au bout de la ligne
            $i = $fin === false ? $longueur : $fin - 1;
        } elseif ($c === "/" && $suivant === "*") {
            $fin = strpos($sql, "*/", $i + 2);
            $i = $fin === false ? $longueur : $fin + 1;
        } elseif ($c === ";") {
            if (trim($courante) !== "") {
                $requetes[] = trim($courante);
            }
            $courante = "";
        } else {
            $courante .= $c;
        }
    }
    if (trim($courante) !== "") {
        $requetes[] = trim($courante);
    }
    return $requetes;
}

/**
 * Les requêtes à NE PAS exécuter : l'assistant travaille dans la base déjà choisie,
 * il ne doit ni la supprimer, ni en créer une autre, ni changer de base (USE).
 */
function sql_requete_ignoree(string $requete): bool
{
    return (bool) preg_match('/^\s*(USE\s|DROP\s+DATABASE|CREATE\s+DATABASE|SELECT\s)/i', $requete);
}

/** La base est-elle vide (aucune table) ? */
function base_est_vide(PDO $pdo): bool
{
    return $pdo->query("SHOW TABLES")->fetchColumn() === false;
}

/**
 * Exécute tous les scripts de sql/ dans la base ouverte par $pdo.
 * Renvoie le nombre de requêtes exécutées. Lève une exception claire en cas d'erreur.
 */
function installer_schema(PDO $pdo, string $dossier_sql): int
{
    $total = 0;
    foreach (INSTALLATION_SCRIPTS as $fichier) {
        $texte = file_get_contents($dossier_sql . "/" . $fichier);
        if ($texte === false) {
            throw new RuntimeException("Fichier introuvable : sql/$fichier. Envoyez tout le dossier sql/ sur le serveur.");
        }
        foreach (sql_decouper($texte) as $n => $requete) {
            if (sql_requete_ignoree($requete)) {
                continue;
            }
            try {
                $pdo->exec($requete);
                $total++;
            } catch (PDOException $e) {
                throw new RuntimeException("Erreur dans sql/$fichier (requête n° " . ($n + 1) . ") : " . $e->getMessage(), 0, $e);
            }
        }
    }
    return $total;
}

/** École neuve : retire les élèves, notes, paiements et comptes de démonstration. */
function vider_donnees_demo(PDO $pdo): void
{
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach (INSTALLATION_TABLES_DEMO as $table) {
        $pdo->exec("DELETE FROM `$table`");
        $pdo->exec("ALTER TABLE `$table` AUTO_INCREMENT = 1");
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
}

/** Crée le compte du directeur (rôle admin). */
function creer_directeur(PDO $pdo, string $login, string $mdp): void
{
    $pdo->prepare("DELETE FROM membres WHERE login = :login")->execute(["login" => $login]);
    $pdo->prepare("INSERT INTO membres (login, mdp_hash, role) VALUES (:login, :hash, 'admin')")
        ->execute(["login" => $login, "hash" => password_hash($mdp, PASSWORD_DEFAULT)]);
}

/** Texte du fichier .env à partir des réponses de l'assistant. */
function contenu_env(array $r): string
{
    $propre = fn(string $v): string => str_replace(['"', "\n", "\r"], "", $v);
    return "# Fichier .env créé le " . date("d/m/Y à H:i") . " par l'assistant d'installation\n"
        . "# NE JAMAIS l'envoyer sur GitHub ni le partager. Gardez-en une copie en lieu sûr.\n"
        . "APP_ENV=" . ($r["env"] === "production" ? "production" : "local") . "\n"
        . "BASE_URL=" . $propre(rtrim($r["base_url"], "/")) . "\n"
        . "EDITION=" . $r["edition"] . "\n"
        . "NOM_ECOLE=\"" . $propre($r["ecole"]) . "\"\n"
        . "VILLE_ECOLE=\"" . $propre($r["ville"]) . "\"\n"
        . "FORCER_HTTPS=" . ($r["env"] === "production" ? "1" : "0") . "\n"
        . "APP_URL=" . $propre(rtrim($r["app_url"], "/")) . "\n"
        . "CONTACT_EMAIL=" . str_replace(["\n", "\r", " ", '"'], "", $r["contact"]) . "\n"
        . "DB_HOTE=" . $propre($r["db_hote"]) . "\n"
        . "DB_BASE=" . $propre($r["db_base"]) . "\n"
        . "DB_UTILISATEUR=" . $propre($r["db_user"]) . "\n"
        . "DB_MOT_DE_PASSE=\"" . $propre($r["db_mdp"]) . "\"\n"
        . "CLE_SECRETE=" . bin2hex(random_bytes(32)) . "\n";
}
