<?php
/**
 * Gabarit des pages légales (politique de confidentialité, conditions générales).
 * Variables : $seo (titre, description, action), $titre_page, $mise_a_jour, $contenu (HTML de la page).
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($seo["titre"]) ?></title>
<?= balises_seo($seo) ?>
    <link href="<?= BASE_URL ?>/css/bootstrap.min.css?v=<?= VERSION_APPLICATION ?>" rel="stylesheet">
    <style>
        :root { --bleu: #0b3d91; --bleu-fonce: #062a66; }
        body { color: #1d2433; background: #f5f7fb; }
        .bande-congo { height: 6px; background: linear-gradient(110deg, #009543 0 40%, #fbde4a 40% 60%, #dc241f 60% 100%); }
        .nav-legal { background: var(--bleu-fonce); }
        .page-legale { max-width: 860px; }
        .page-legale h2 { font-size: 1.25rem; color: var(--bleu); margin-top: 2rem; padding-top: .5rem; }
        .page-legale h3 { font-size: 1.05rem; margin-top: 1.25rem; }
        .page-legale p, .page-legale li { line-height: 1.65; }
        .sommaire a { text-decoration: none; }
        .pied { background: var(--bleu-fonce); color: rgba(255,255,255,.8); }
        .pied a { color: rgba(255,255,255,.85); text-decoration: none; }
        .pied a:hover { color: #fff; }
    </style>
</head>
<body>
<div class="bande-congo"></div>
<nav class="navbar navbar-dark nav-legal">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php">🎓 <?= e(nom_site()) ?></a>
        <a href="<?= BASE_URL ?>/index.php?action=connexion" class="btn btn-sm btn-light">Se connecter</a>
    </div>
</nav>

<main class="container page-legale py-5">
    <a href="<?= BASE_URL ?>/index.php" class="small">← Retour à l'accueil</a>
    <h1 class="h2 fw-bold mt-3 mb-1" style="color:#0b3d91;"><?= e($titre_page) ?></h1>
    <p class="text-muted small">Dernière mise à jour : <?= e($mise_a_jour) ?></p>
    <div class="bg-white rounded-3 shadow-sm p-4 p-md-5">
        <?= $contenu ?>
    </div>
</main>

<footer class="pied pt-4 pb-3">
    <div class="container small text-center">
        <a href="<?= BASE_URL ?>/index.php?action=confidentialite" class="me-3">Politique de confidentialité</a>
        <a href="<?= BASE_URL ?>/index.php?action=conditions" class="me-3">Conditions générales</a>
        <a href="<?= BASE_URL ?>/index.php?action=connexion">Connexion</a>
        <div class="mt-2 opacity-75">© <?= date("Y") ?> <?= e(nom_site()) ?></div>
    </div>
</footer>
<div class="bande-congo"></div>
<?php require RACINE . "/app/views/_cookies.php"; ?>
</body>
</html>
