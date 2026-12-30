<?php
// app/mises_a_jour.php  (version 11 : mises à jour protégées)
// Tout ce qui permet d'installer une nouvelle version dans une école qui travaille déjà,
// sans perdre de données :
//   1. savoir quelles mises à jour de la base manquent (table mises_a_jour) ;
//   2. SAUVEGARDER toute la base dans stockage/sauvegardes/ avant de toucher à quoi que ce soit ;
//   3. appliquer les changements dans l'ordre, puis vérifier qu'aucune ligne n'a disparu ;
//   4. en cas de problème, REMETTRE la base exactement comme avant.
// Utilisé par public/maj.php (mise à jour) et par la page « Sauvegardes » du directeur.
//
// ----- AJOUTER UNE MISE À JOUR DE LA BASE (pour le développeur) -----
//   a) créer sql/migration_v12_xxx.sql : seulement des ajouts (CREATE TABLE IF NOT EXISTS,
//      ADD COLUMN IF NOT EXISTS...). Jamais DROP, TRUNCATE ni DELETE ; ni vue, ni trigger (InfinityFree) ;
//   b) ajouter une ligne à la fin de MISES_A_JOUR, avec "preuves" : les tables et colonnes que le
//      script ajoute (la dernière ajoutée doit y figurer) ;
//   c) ajouter le fichier à la fin de INSTALLATION_SCRIPTS (app/installation.php) pour les écoles neuves ;
//   d) changer VERSION_APPLICATION, puis lancer : php bin/preparer_version.php

require_once __DIR__ . "/installation.php";   // sql_decouper(), sql_requete_ignoree()

const VERSION_APPLICATION = "11.0";

const MISES_A_JOUR = [
    "v6_signatures" => [
        "titre"   => "Bulletins signés et cachetés (version 6)",
        "fichier" => "migration_signatures.sql",
        "preuves" => ["signatures" => ["fichier"], "demandes_bulletin" => ["signe_par", "sig_second_nom"]],
    ],
    "v7_securite" => [
        "titre"   => "Sécurité : code du portail, double authentification, historique des notes (version 7)",
        "fichier" => "migration_v7_securite.sql",
        "preuves" => ["tentatives" => ["cle"], "historique_notes" => ["ancienne"],
                      "etudiants" => ["code_portail", "version_session"], "membres" => ["mdp_a_changer", "totp_secret"]],
    ],
];

/** Une maintenance oubliée (serveur coupé en plein travail) ne bloque pas l'école plus de 15 minutes. */
const MAINTENANCE_DUREE_MAX = 900;

/* =====================================================================
 * 1. Où en est la base ?
 * ===================================================================== */

/** Toutes ces tables et colonnes existent-elles ? $preuves = [table => [colonnes]] */
function base_contient(PDO $pdo, array $preuves): bool
{
    foreach ($preuves as $table => $colonnes) {
        try {
            $pdo->query("SELECT `" . implode("`, `", $colonnes) . "` FROM `$table` LIMIT 0")->closeCursor();
        } catch (PDOException $ex) {
            if (in_array($ex->errorInfo[1] ?? 0, [1146, 1054], true)) {   // table ou colonne inconnue
                return false;
            }
            throw $ex;   // panne de MySQL : ce n'est pas une mise à jour manquante
        }
    }
    return true;
}

/** Noms des mises à jour déjà enregistrées (vide si la table n'existe pas encore). */
function mises_a_jour_faites(PDO $pdo): array
{
    try {
        return $pdo->query("SELECT nom FROM mises_a_jour")->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) === 1146) {
            return [];
        }
        throw $ex;
    }
}

/** Les mises à jour qui manquent, dans l'ordre. Vide = la base correspond au code. */
function mises_a_jour_en_attente(PDO $pdo, array $liste = MISES_A_JOUR): array
{
    $faites = mises_a_jour_faites($pdo);
    return array_filter($liste, fn(array $m, string $nom): bool =>
        !in_array($nom, $faites, true) && !base_contient($pdo, $m["preuves"]), ARRAY_FILTER_USE_BOTH);
}

/** Avant la version 5, la mise à jour remplace des emplois du temps : elle reste manuelle. */
function base_trop_ancienne(PDO $pdo): bool
{
    return !base_contient($pdo, ["programme" => ["coefficient"], "notes" => ["rattrapage"], "publications" => ["cycle"]]);
}

function creer_table_mises_a_jour(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS mises_a_jour (
        nom VARCHAR(60) NOT NULL PRIMARY KEY,
        version VARCHAR(20) NOT NULL,
        faite_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function noter_mise_a_jour(PDO $pdo, string $nom): void
{
    $pdo->prepare("INSERT IGNORE INTO mises_a_jour (nom, version) VALUES (:nom, :version)")
        ->execute(["nom" => $nom, "version" => VERSION_APPLICATION]);
}

/* =====================================================================
 * 2. Mode maintenance : personne n'écrit dans la base pendant le travail
 * ===================================================================== */

function fichier_maintenance(): string
{
    return dirname(__DIR__) . "/stockage/maintenance.lock";
}

function maintenance_active(): bool
{
    clearstatcache(true, fichier_maintenance());
    $depuis = @filemtime(fichier_maintenance());
    return $depuis !== false && time() - $depuis < MAINTENANCE_DUREE_MAX;
}

/** Appelée au début de chaque page : base pas à jour ou travail en cours = page d'attente. */
function bloquer_si_mise_a_jour(PDO $pdo): void
{
    $en_cours = maintenance_active();
    if (!$en_cours && mises_a_jour_en_attente($pdo) === []) {
        return;
    }
    http_response_code(503);
    header("Retry-After: 300");
    header("Content-Type: text/html; charset=UTF-8");
    require dirname(__DIR__) . "/app/views/maintenance.php";
    exit;
}

/* =====================================================================
 * 3. Sauvegarder et restaurer la base
 * ===================================================================== */

function dossier_sauvegardes(): string
{
    return dirname(__DIR__) . "/stockage/sauvegardes";
}

/** Les vraies tables de la base (une ancienne vue v_notes est laissée de côté). */
function tables_base(PDO $pdo): array
{
    return $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
}

/** Nombre de lignes de chaque table : [table => nombre]. */
function compter_lignes(PDO $pdo): array
{
    $n = [];
    foreach (tables_base($pdo) as $table) {
        $n[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    }
    return $n;
}

/** Ouvre un fichier .sql ou .sql.gz (compressé) de la même façon. */
function ouvrir_sauvegarde(string $chemin, string $mode)
{
    $f = @fopen((str_ends_with($chemin, ".gz") ? "compress.zlib://" : "") . $chemin, $mode);
    if ($f === false) {
        throw new RuntimeException("Impossible d'ouvrir le fichier de sauvegarde. Vérifiez que le dossier stockage/sauvegardes/ est modifiable.");
    }
    return $f;
}

/**
 * Copie toute la base (structure + données) dans stockage/sauvegardes/. Renvoie le nom du fichier.
 * Une requête par ligne : le fichier se restaure ici, ou dans phpMyAdmin (onglet Importer).
 */
function sauvegarder_base(PDO $pdo, string $raison = "manuelle"): string
{
    $dossier = dossier_sauvegardes();
    if (!is_dir($dossier) && !@mkdir($dossier, 0750, true)) {
        throw new RuntimeException("Impossible de créer le dossier stockage/sauvegardes/.");
    }
    if (!is_file($dossier . "/.htaccess")) {
        @file_put_contents($dossier . "/.htaccess", "Require all denied\n");
    }
    // Nom avec du hasard : même si la protection .htaccess manquait, l'adresse serait introuvable.
    $nom = "base_" . date("Y-m-d_H\hi") . "_" . preg_replace('/[^a-z]/', "", $raison) . "_" . bin2hex(random_bytes(8))
         . (function_exists("gzopen") ? ".sql.gz" : ".sql");
    $chemin = $dossier . "/" . $nom;
    $f = ouvrir_sauvegarde($chemin, "wb");
    $ecrire = function (string $ligne) use ($f): void {
        if (fwrite($f, $ligne . "\n") !== strlen($ligne) + 1) {
            throw new RuntimeException("Écriture de la sauvegarde impossible (espace disque plein ?).");
        }
    };

    try {
        $pdo->exec("START TRANSACTION WITH CONSISTENT SNAPSHOT");   // photo de la base à un instant précis
        $ecrire("-- Sauvegarde Gestion Scolaire V" . VERSION_APPLICATION . " du " . date("d/m/Y H:i"));
        $ecrire("SET NAMES utf8mb4;");
        $ecrire("SET FOREIGN_KEY_CHECKS = 0;");
        $ecrire("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO';");
        foreach (tables_base($pdo) as $table) {
            $creation = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
            $ecrire("DROP TABLE IF EXISTS `$table`;");
            $ecrire(str_replace(["\r", "\n"], " ", $creation) . ";");
            $req = $pdo->query("SELECT * FROM `$table`", PDO::FETCH_ASSOC);
            $paquet = [];
            $taille = 0;
            foreach ($req as $ligne) {
                $debut = "INSERT INTO `$table` (`" . implode("`, `", array_keys($ligne)) . "`) VALUES ";
                // quote() remplace aussi les retours à la ligne par \n : une requête tient sur une ligne.
                $valeurs = "(" . implode(", ", array_map(fn($v) => $v === null ? "NULL" : $pdo->quote((string) $v), $ligne)) . ")";
                $paquet[] = $valeurs;
                $taille += strlen($valeurs);
                if ($taille > 200000) {
                    $ecrire($debut . implode(", ", $paquet) . ";");
                    $paquet = [];
                    $taille = 0;
                }
            }
            if ($paquet !== []) {
                $ecrire($debut . implode(", ", $paquet) . ";");
            }
        }
        $ecrire("SET FOREIGN_KEY_CHECKS = 1;");
        $ecrire("-- FIN DE LA SAUVEGARDE");
        $pdo->exec("COMMIT");
        if (!fclose($f)) {
            throw new RuntimeException("La sauvegarde n'a pas pu être terminée.");
        }
        verifier_sauvegarde($chemin);
    } catch (Throwable $ex) {
        if (is_resource($f)) {
            fclose($f);
        }
        @unlink($chemin);   // une sauvegarde incomplète est pire que pas de sauvegarde
        throw $ex;
    }
    @chmod($chemin, 0600);
    return $nom;
}

/** Relit le fichier jusqu'au bout : la dernière ligne prouve qu'il est complet. */
function verifier_sauvegarde(string $chemin): void
{
    $f = ouvrir_sauvegarde($chemin, "rb");
    $derniere = "";
    while (($ligne = fgets($f)) !== false) {
        $derniere = $ligne;
    }
    fclose($f);
    if (trim($derniere) !== "-- FIN DE LA SAUVEGARDE") {
        throw new RuntimeException("Le fichier de sauvegarde est incomplet.");
    }
}

/** Remet la base EXACTEMENT comme dans la sauvegarde (les tables ajoutées depuis sont retirées). */
function restaurer_base(PDO $pdo, string $nom): void
{
    $chemin = dossier_sauvegardes() . "/" . basename($nom);
    verifier_sauvegarde($chemin);   // on ne supprime rien avant d'être sûr que le fichier est complet
    $mode = $pdo->query("SELECT @@SESSION.sql_mode")->fetchColumn();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $f = ouvrir_sauvegarde($chemin, "rb");
    try {
        foreach (tables_base($pdo) as $table) {
            $pdo->exec("DROP TABLE `$table`");
        }
        while (($ligne = fgets($f)) !== false) {
            $ligne = trim($ligne);
            if ($ligne !== "" && !str_starts_with($ligne, "--")) {
                $pdo->exec($ligne);
            }
        }
    } finally {
        fclose($f);
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        $pdo->exec("SET SESSION sql_mode = " . $pdo->quote((string) $mode));
    }
}

/** Sauvegardes présentes, de la plus récente à la plus ancienne. */
function liste_sauvegardes(): array
{
    $liste = [];
    foreach (glob(dossier_sauvegardes() . "/base_*.sql*") ?: [] as $chemin) {
        $liste[] = ["nom" => basename($chemin), "taille" => (int) filesize($chemin), "date" => (int) filemtime($chemin)];
    }
    usort($liste, fn($a, $b) => [$b["date"], $b["nom"]] <=> [$a["date"], $a["nom"]]);
    return $liste;
}

/** Garde les $garder sauvegardes les plus récentes (l'espace est limité chez l'hébergeur). */
function nettoyer_sauvegardes(int $garder = 10): void
{
    foreach (array_slice(liste_sauvegardes(), $garder) as $s) {
        @unlink(dossier_sauvegardes() . "/" . $s["nom"]);
    }
}

/* =====================================================================
 * 4. Vérifier que tous les fichiers de la version sont bien arrivés (FileZilla)
 * ===================================================================== */

/** Empreinte d'un fichier ; les fins de ligne Windows/Linux ne comptent pas. */
function empreinte_fichier(string $chemin): string
{
    return md5(str_replace("\r", "", (string) file_get_contents($chemin)));
}

/** ["manquants" => [...], "differents" => [...]] par rapport à app/manifeste.json. */
function verifier_fichiers(): array
{
    $racine = dirname(__DIR__);
    $r = ["manquants" => [], "differents" => []];
    $manifeste = json_decode((string) @file_get_contents($racine . "/app/manifeste.json"), true);
    if (!is_array($manifeste) || ($manifeste["version"] ?? "") !== VERSION_APPLICATION) {
        return ["manquants" => ["app/manifeste.json (absent ou d'une autre version)"], "differents" => []];
    }
    foreach ($manifeste["fichiers"] as $fichier => $empreinte) {
        if (!is_file("$racine/$fichier")) {
            $r["manquants"][] = $fichier;
        } elseif (empreinte_fichier("$racine/$fichier") !== $empreinte) {
            $r["differents"][] = $fichier;
        }
    }
    return $r;
}

/* =====================================================================
 * 5. La mise à jour elle-même
 * ===================================================================== */

/** L'utilisateur MySQL a-t-il le droit de modifier les tables ? (gs_app, non : il faut root sur XAMPP) */
function peut_modifier_tables(PDO $pdo): bool
{
    $t = "gs_test_" . bin2hex(random_bytes(4));
    try {
        $pdo->exec("CREATE TABLE `$t` (id INT PRIMARY KEY)");
        $pdo->exec("ALTER TABLE `$t` ADD COLUMN x INT NULL");
        $pdo->exec("CREATE INDEX ix ON `$t` (x)");
        $pdo->exec("DROP TABLE `$t`");
        return true;
    } catch (PDOException) {
        try {
            $pdo->exec("DROP TABLE IF EXISTS `$t`");
        } catch (PDOException) {
            // pas le droit non plus : rien n'a été créé
        }
        return false;
    }
}

/**
 * Sauvegarde, applique ce qui manque, vérifie. Au moindre problème, la base est remise comme avant.
 * Renvoie ["sauvegarde" => nom du fichier, "faites" => [titres]]. Lève une exception avec un message clair.
 */
function appliquer_mises_a_jour(PDO $pdo, array $liste = MISES_A_JOUR, ?string $dossier_sql = null): array
{
    $dossier_sql ??= dirname(__DIR__) . "/sql";
    @set_time_limit(600);
    ignore_user_abort(true);   // fermer l'onglet n'arrête pas le travail au milieu

    // Un seul travail à la fois, même si deux directeurs cliquent ensemble. MySQL libère ce verrou tout seul.
    $verrou = "gs_maj_" . substr(md5((string) $pdo->query("SELECT DATABASE()")->fetchColumn()), 0, 16);
    if ((int) $pdo->query("SELECT GET_LOCK('$verrou', 0)")->fetchColumn() !== 1) {
        throw new RuntimeException("Une mise à jour est déjà en cours. Attendez une minute puis rechargez la page.");
    }
    try {
        $attente = mises_a_jour_en_attente($pdo, $liste);
        if ($attente === []) {
            return ["sauvegarde" => null, "faites" => []];
        }
        // On lit tous les scripts AVANT de commencer : un fichier absent ne doit pas arrêter le travail au milieu.
        $scripts = [];
        foreach ($attente as $nom => $m) {
            $texte = @file_get_contents($dossier_sql . "/" . $m["fichier"]);
            if ($texte === false || trim($texte) === "") {
                throw new RuntimeException("Fichier absent ou vide : sql/" . $m["fichier"] . ". Renvoyez tout le dossier sql/.");
            }
            $scripts[$nom] = array_filter(sql_decouper($texte), fn($r) => !sql_requete_ignoree($r));
        }

        if (@file_put_contents(fichier_maintenance(), date("c")) === false) {
            throw new RuntimeException("Le dossier stockage/ n'est pas modifiable.");
        }
        $avant = compter_lignes($pdo);
        $sauvegarde = sauvegarder_base($pdo, "avantmaj");

        try {
            foreach ($scripts as $nom => $requetes) {
                foreach ($requetes as $requete) {
                    $pdo->exec($requete);
                }
                if (!base_contient($pdo, $attente[$nom]["preuves"])) {
                    throw new RuntimeException("le script " . $attente[$nom]["fichier"] . " n'a pas tout ajouté");
                }
            }
            $apres = compter_lignes($pdo);
            foreach ($avant as $table => $n) {
                if (($apres[$table] ?? -1) < $n) {
                    throw new RuntimeException("des lignes ont disparu dans la table $table");
                }
            }
            creer_table_mises_a_jour($pdo);
            foreach ($liste as $nom => $m) {
                noter_mise_a_jour($pdo, $nom);
            }
        } catch (Throwable $ex) {
            error_log("[mise à jour] " . $ex->getMessage());
            try {
                restaurer_base($pdo, $sauvegarde);
                if (compter_lignes($pdo) !== $avant) {
                    throw new RuntimeException("le nombre de lignes n'est pas le même qu'avant");
                }
            } catch (Throwable $ex2) {
                error_log("[mise à jour] restauration : " . $ex2->getMessage());
                throw new RuntimeException("La mise à jour a échoué (" . $ex->getMessage() . ") et la remise en état automatique aussi ("
                    . $ex2->getMessage() . "). Vos données sont dans stockage/sauvegardes/$sauvegarde : importez ce fichier dans phpMyAdmin.", 0, $ex);
            }
            throw new RuntimeException("La mise à jour a échoué : " . $ex->getMessage()
                . ". La base a été remise exactement comme avant : aucune donnée n'est perdue.", 0, $ex);
        }
        nettoyer_sauvegardes();
        return ["sauvegarde" => $sauvegarde, "faites" => array_column($attente, "titre")];
    } finally {
        @unlink(fichier_maintenance());
        try {
            $pdo->query("SELECT RELEASE_LOCK('$verrou')")->closeCursor();
        } catch (PDOException) {
            // connexion perdue : MySQL a déjà libéré le verrou
        }
    }
}
