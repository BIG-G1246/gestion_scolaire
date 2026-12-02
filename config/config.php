<?php
define("BASE_URL", "/gestion_scolaire/public");
define("RACINE", dirname(__DIR__));

// Édition de l'application : "demo", "finale" ou "premium".
//   demo    : pour présenter (filigrane sur les bulletins, 30 étudiants au plus) ;
//   finale  : école complète (+ portail public des résultats, programmes modifiables) ;
//   premium : + bulletin PDF direct, code de vérification, parents prévenus, statistiques avancées.
define("EDITION", "premium");

// Clé secrète des codes de vérification des bulletins : changez-la pour chaque école cliente.
define("CLE_SECRETE", "changez-moi-ecole-brazzaville-2026");

// Nom de l'établissement (bulletins, portail public)
define("NOM_ECOLE", "Complexe scolaire et universitaire BIG-G");
define("VILLE_ECOLE", "Brazzaville, République du Congo");

$hote = "localhost";
$base = "gestion_scolaire";
$user = "root";
$mdp  = "";

try {
    $pdo = new PDO(
        "mysql:host=$hote;dbname=$base;charset=utf8mb4",
        $user,
        $mdp,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Base indisponible.");
}