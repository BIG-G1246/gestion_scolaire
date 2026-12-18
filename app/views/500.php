<?php
// Page 500 autonome (sans layout) : elle doit s'afficher même si la base de données est en panne.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Erreur | Gestion Scolaire</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="<?= BASE_URL ?>/favicon.ico" sizes="any">
    <link href="<?= BASE_URL ?>/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="text-center">
        <h1 class="display-4">500</h1>
        <p class="lead">Un problème technique est survenu. Réessayez dans un instant.</p>
        <p class="text-muted small">Si le problème continue, prévenez l'administrateur (le détail est dans le journal d'erreurs du serveur).</p>
        <a href="<?= BASE_URL ?>/index.php?action=accueil" class="btn btn-primary">Retour à l'accueil</a>
    </div>
</body>
</html>
