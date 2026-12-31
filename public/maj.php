<?php
// public/maj.php  (version 11) : termine une mise à jour, en un clic, sans phpMyAdmin.
// 1) on envoie les nouveaux fichiers par-dessus les anciens ; 2) le directeur ouvre cette page ;
// 3) elle sauvegarde la base, ajoute ce qui manque, vérifie, et remet tout comme avant en cas de problème.
// Page autonome : elle doit marcher alors que le reste du site attend la mise à jour.
declare(strict_types=1);
ini_set("display_errors", "0");
error_reporting(E_ALL);

require __DIR__ . "/../config/config.php";
if (is_writable(RACINE . "/stockage/logs")) {
    ini_set("log_errors", "1");
    ini_set("error_log", RACINE . "/stockage/logs/php_erreurs.log");
}
require RACINE . "/app/helpers.php";
require RACINE . "/app/securite.php";
require RACINE . "/app/mises_a_jour.php";

forcer_https();
envoyer_entetes_securite();
header("Cache-Control: no-store");
demarrer_session();

$erreur = "";
$resultat = null;
$attente = mises_a_jour_en_attente($pdo);
$trop_ancienne = $attente !== [] && base_trop_ancienne($pdo);
$fichiers = $attente !== [] ? verifier_fichiers() : ["manquants" => [], "differents" => []];
// Un script SQL abîmé pendant l'envoi ne doit jamais être lancé.
$bloquants = array_merge($fichiers["manquants"], array_filter($fichiers["differents"], fn($f) => str_starts_with($f, "sql/")));

/** Limite des essais : la table tentatives n'existe qu'à partir de la version 7. */
function essais(callable $f): int
{
    try {
        return (int) $f();
    } catch (PDOException) {
        sleep(2);
        return 0;
    }
}

if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST" && $attente !== [] && !$trop_ancienne && $bloquants === []) {
    csrf_verifier();
    $login = mb_substr(post("login"), 0, 50);
    $cle = mb_strtolower($login);
    $mdp = is_string($_POST["mdp"] ?? null) ? $_POST["mdp"] : "";
    $attendre = essais(fn() => connexion_attente($cle));

    // SELECT * : les colonnes de la double authentification n'existent pas dans une ancienne base.
    $req = $pdo->prepare("SELECT * FROM membres WHERE login = :login AND role = 'admin'");
    $req->execute(["login" => $login]);
    $membre = $req->fetch() ?: null;

    if ($attendre > 0) {
        $erreur = "Trop de tentatives. Réessayez dans " . duree_fr($attendre) . ".";
    } elseif (!password_verify($mdp, $membre["mdp_hash"] ?? HASH_FACTICE) || $membre === null
              || (!empty($membre["totp_secret"]) && !totp_verifier($membre["totp_secret"], post("code_totp")))) {
        essais(function () use ($cle) { tentative_ajouter("connexion", $cle); return 0; });
        $erreur = "Identifiant, mot de passe ou code incorrect. Seul le directeur peut faire la mise à jour.";
    } else {
        $connexion = $pdo;
        $admin = post("mysql_admin");
        try {
            if ($admin !== "") {
                $connexion = connecter_base($admin, is_string($_POST["mysql_mdp"] ?? null) ? $_POST["mysql_mdp"] : "");
            }
            if (!peut_modifier_tables($connexion)) {
                $erreur = "L'utilisateur MySQL de l'application n'a pas le droit de modifier les tables (c'est normal sur XAMPP). "
                        . "Remplissez « Administrateur MySQL » : sur XAMPP, c'est root, avec un mot de passe vide.";
            } else {
                $resultat = appliquer_mises_a_jour($connexion);
                journaliser("Mise à jour vers la version " . VERSION_APPLICATION, $membre["login"], "admin");
            }
        } catch (PDOException $ex) {
            error_log("[maj] " . $ex->getMessage());
            $erreur = "Connexion à MySQL refusée : vérifiez l'administrateur MySQL et son mot de passe.";
        } catch (RuntimeException $ex) {
            $erreur = $ex->getMessage();
        }
    }
}
$local = ENVIRONNEMENT === "local";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mise à jour | Gestion Scolaire</title>
    <meta name="robots" content="noindex">
    <link href="<?= BASE_URL ?>/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width: 640px">
    <h1 class="h3 mb-4">Mise à jour de Gestion Scolaire <span class="text-muted">V<?= e(VERSION_APPLICATION) ?></span></h1>

    <?php if ($resultat !== null): ?>
        <div class="alert alert-success"><strong>✔ Mise à jour terminée.</strong> Aucune donnée n'a été perdue.</div>
        <ul><?php foreach ($resultat["faites"] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
        <?php if ($resultat["sauvegarde"] !== null): ?>
            <p>Copie de la base d'avant la mise à jour : <code>stockage/sauvegardes/<?= e($resultat["sauvegarde"]) ?></code></p>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php">Ouvrir l'application</a>

    <?php elseif ($attente === []): ?>
        <div class="alert alert-success">✔ L'application et la base sont à jour. Il n'y a rien à faire.</div>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php">Ouvrir l'application</a>

    <?php elseif ($trop_ancienne): ?>
        <div class="alert alert-warning"><strong>Cette base est plus ancienne que la version 5.</strong>
            Rien n'a été modifié. Exportez d'abord la base dans phpMyAdmin, puis suivez <code>MISE_A_JOUR_V5.md</code>
            et rouvrez cette page.</div>

    <?php else: ?>
        <?php if ($erreur !== ""): ?><div class="alert alert-danger" role="alert"><?= e($erreur) ?></div><?php endif; ?>
        <?php if ($bloquants !== []): ?>
            <div class="alert alert-danger"><strong>L'envoi des fichiers n'est pas complet.</strong> Renvoyez ces fichiers, puis rechargez la page :
                <ul class="mb-0"><?php foreach (array_slice($bloquants, 0, 30) as $f): ?><li><code><?= e($f) ?></code></li><?php endforeach; ?></ul></div>
        <?php else: ?>
            <p>Changements à faire dans la base de données :</p>
            <ul><?php foreach ($attente as $m): ?><li><?= e($m["titre"]) ?></li><?php endforeach; ?></ul>
            <p>Une copie complète de la base est faite avant. En cas de problème, tout est remis comme avant.</p>
            <?php if ($fichiers["differents"] !== []): ?>
                <div class="alert alert-warning small">Fichiers différents de la version d'origine (envoi incomplet, ou modifiés par vous) :
                    <?= e(implode(", ", array_slice($fichiers["differents"], 0, 15))) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= BASE_URL ?>/maj.php" class="card card-body shadow-sm">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <label class="form-label" for="login">Identifiant du directeur</label>
                <input class="form-control mb-3" id="login" name="login" required maxlength="50" autocomplete="username" value="<?= e(post("login")) ?>">
                <label class="form-label" for="mdp">Mot de passe</label>
                <input class="form-control mb-3" id="mdp" name="mdp" type="password" required autocomplete="current-password">
                <label class="form-label" for="code_totp">Code du téléphone (seulement si la double authentification est activée)</label>
                <input class="form-control mb-3" id="code_totp" name="code_totp" inputmode="numeric" maxlength="6" autocomplete="one-time-code">
                <details class="mb-3" <?= $local || $erreur !== "" ? "open" : "" ?>>
                    <summary>Administrateur MySQL</summary>
                    <p class="small text-muted mt-2">Sur XAMPP : root, mot de passe vide. Chez un hébergeur : laissez les deux cases vides.</p>
                    <input class="form-control mb-2" name="mysql_admin" aria-label="Administrateur MySQL" maxlength="80" autocomplete="off" value="<?= $local ? "root" : "" ?>">
                    <input class="form-control" name="mysql_mdp" type="password" aria-label="Mot de passe MySQL" placeholder="Mot de passe MySQL" autocomplete="off">
                </details>
                <button class="btn btn-primary btn-lg">Sauvegarder et mettre à jour</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
