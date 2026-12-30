<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<?php
    $seo = [
        "titre"       => "Connexion à votre espace | " . nom_site(),
        "description" => "Connectez-vous à votre espace : direction, secrétariat ou élève. Les élèves se connectent avec leur matricule.",
        "action"      => "connexion",
        "indexer"     => true,
    ];
    ?>
    <title><?= e($seo["titre"]) ?></title>
<?= balises_seo($seo) ?>
    <link href="<?= BASE_URL ?>/css/bootstrap.min.css?v=<?= VERSION_APPLICATION ?>" rel="stylesheet">
    <style>
        :root { --couleur-ecole: #0b3d91; }
        body { background: linear-gradient(135deg, var(--couleur-ecole), #1e6bd6); }
    </style>
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center p-3">

    <main class="card shadow-lg border-0 rounded-4 w-100" style="max-width: 420px;">
        <div class="card-body p-4 p-md-5">

            <div class="text-center mb-4">
                <div class="display-4 mb-2">🎓</div>
                <h1 class="h4 fw-bold mb-1" style="color: var(--couleur-ecole);">Connexion</h1>
                <p class="text-muted mb-0">Personnel : votre identifiant. Étudiant : votre matricule.</p>
            </div>

            <?php if ($expire): ?>
                <div class="alert alert-warning py-2 text-center">Votre session a expiré. Reconnectez-vous.</div>
            <?php elseif ($deconnecte): ?>
                <div class="alert alert-success py-2 text-center">Vous êtes déconnecté.</div>
            <?php endif; ?>

            <?php if ($erreur !== ""): ?>
                <div class="alert alert-danger py-2 text-center" role="alert"><?= e($erreur) ?></div>
            <?php endif; ?>

            <?php if ($etape_totp): ?>
                <!-- Étape 2 : double authentification (code à 6 chiffres de l'application du téléphone) -->
                <form action="<?= BASE_URL ?>/index.php?action=connexion" method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <p class="text-center">📱 Ouvrez votre application d'authentification et tapez le code à 6 chiffres.</p>
                    <div class="form-floating mb-4">
                        <input type="text" name="code_totp" id="code_totp" class="form-control text-center fs-4"
                               placeholder="123456" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus>
                        <label for="code_totp">Code de vérification</label>
                    </div>
                    <button type="submit" class="btn btn-lg w-100 text-white" style="background-color: var(--couleur-ecole);">Valider</button>
                </form>
                <form action="<?= BASE_URL ?>/index.php?action=connexion" method="post" class="text-center mt-2">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="annuler_totp" value="1">
                    <button class="btn btn-link btn-sm">Annuler</button>
                </form>
            <?php else: ?>
                <form action="<?= BASE_URL ?>/index.php?action=connexion" method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                    <div class="form-floating mb-3">
                        <input type="text" name="login" id="login" class="form-control"
                               placeholder="Identifiant" autocomplete="username" required maxlength="50"
                               value="<?= e($login) ?>" <?= $erreur === "" ? "autofocus" : "" ?>>
                        <label for="login">Identifiant ou matricule</label>
                    </div>

                    <div class="form-floating mb-4">
                        <input type="password" name="mdp" id="mdp" class="form-control"
                               placeholder="Mot de passe" autocomplete="current-password" required
                               <?= $erreur !== "" ? "autofocus" : "" ?>>
                        <label for="mdp">Mot de passe</label>
                    </div>

                    <button type="submit" class="btn btn-lg w-100 text-white"
                            style="background-color: var(--couleur-ecole);">
                        Se connecter
                    </button>
                </form>
            <?php endif; ?>

            <?php if (fonction_disponible("portail")): ?>
                <a href="<?= BASE_URL ?>/index.php?action=resultats" class="btn btn-outline-secondary w-100 mt-3">📢 Consulter les résultats (parents)</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/index.php?action=accueil" class="d-block text-center small mt-3">← Retour à l'accueil</a>
            <div class="text-center small mt-2">
                <a href="<?= BASE_URL ?>/index.php?action=confidentialite" class="text-muted me-2">Confidentialité</a>
                <a href="<?= BASE_URL ?>/index.php?action=conditions" class="text-muted">Conditions générales</a>
            </div>
        </div>
    </main>

<?php require RACINE . "/app/views/_cookies.php"; ?>
</body>
</html>