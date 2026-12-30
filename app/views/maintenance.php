<?php
// Page d'attente autonome (503) pendant une mise à jour. $en_cours : le travail est-il commencé ?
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
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="text-center" style="max-width: 32rem">
        <h1 class="h2">Mise à jour en cours</h1>
        <p class="lead">L'application revient dans quelques minutes. Vos données sont en sécurité.</p>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary">Réessayer</a>
        <?php if (!$en_cours): ?>
            <p class="mt-4 small"><a href="<?= BASE_URL ?>/maj.php">Vous êtes le directeur ? Terminer la mise à jour</a></p>
        <?php endif; ?>
    </div>
</body>
</html>
