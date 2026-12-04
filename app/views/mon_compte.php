<?php
// app/views/mon_compte.php : changer son mot de passe, déconnecter ses autres appareils,
// double authentification (personnel). Variables : $titre, $compte, $type, $erreurs, $totp_nouveau
ob_start();
$oblige = !empty($_SESSION["mdp_a_changer"]);
?>
<h1 class="h3 mb-3">⚙️ Mon compte</h1>
<?php require RACINE . "/app/views/_erreurs.php"; ?>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 <?= $oblige ? "border-start border-4 border-warning" : "" ?>"><div class="card-body">
            <h2 class="h5">🔑 Changer mon mot de passe</h2>
            <?php if ($oblige): ?>
                <div class="alert alert-warning py-2">Votre mot de passe vous a été donné par le directeur. Choisissez-en un que vous seul connaissez.</div>
            <?php endif; ?>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=mon_compte">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="faire" value="mot_de_passe">
                <div class="mb-2"><label class="form-label small" for="actuel">Mot de passe actuel</label>
                    <input type="password" name="actuel" id="actuel" class="form-control" required autocomplete="current-password"></div>
                <div class="mb-2"><label class="form-label small" for="nouveau">Nouveau mot de passe</label>
                    <input type="password" name="nouveau" id="nouveau" class="form-control" required minlength="10" autocomplete="new-password">
                    <div class="form-text">10 caractères au moins, avec des lettres et des chiffres. Pas votre identifiant, votre nom ni « 123456789 ».</div></div>
                <div class="mb-3"><label class="form-label small" for="confirmation">Confirmer</label>
                    <input type="password" name="confirmation" id="confirmation" class="form-control" required minlength="10" autocomplete="new-password"></div>
                <button class="btn btn-primary">Enregistrer</button>
            </form>
        </div></div>
    </div>

    <?php if (!$oblige): ?>
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 mb-4"><div class="card-body">
            <h2 class="h5">💻 Mes appareils</h2>
            <p class="small text-muted">Vous avez oublié de vous déconnecter sur un autre ordinateur ou téléphone ? Fermez toutes les sessions sauf celle-ci.</p>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=mon_compte" class="row g-2">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="faire" value="deconnecter_partout">
                <div class="col-sm-7"><input type="password" name="actuel" class="form-control" required placeholder="Mot de passe actuel" aria-label="Mot de passe actuel" autocomplete="current-password"></div>
                <div class="col-sm-5 d-grid"><button class="btn btn-outline-danger">Déconnecter partout</button></div>
            </form>
        </div></div>

        <?php if ($type === "membre"): ?>
        <div class="card shadow-sm border-0"><div class="card-body">
            <h2 class="h5">📱 Double authentification</h2>
            <?php if (!empty($compte["totp_secret"])): ?>
                <p><span class="badge text-bg-success">Activée</span> Le code de votre téléphone est demandé à chaque connexion.</p>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=mon_compte" class="row g-2"
                      data-confirmer="Désactiver la double authentification ?">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="faire" value="totp_desactiver">
                    <div class="col-sm-7"><input type="password" name="actuel" class="form-control" required placeholder="Mot de passe actuel" aria-label="Mot de passe actuel" autocomplete="current-password"></div>
                    <div class="col-sm-5 d-grid"><button class="btn btn-outline-secondary">Désactiver</button></div>
                </form>
            <?php elseif ($totp_nouveau !== null): ?>
                <ol class="small">
                    <li>Installez <strong>Google Authenticator</strong> ou <strong>Microsoft Authenticator</strong> sur votre téléphone.</li>
                    <li>Touchez « + », puis « Saisir une clé de configuration ». Nom du compte : <strong><?= e($_SESSION["utilisateur"]) ?></strong>.</li>
                    <li>Clé : <code class="fs-6 user-select-all"><?= e(trim(chunk_split($totp_nouveau, 4, " "))) ?></code> (type : basé sur l'heure).</li>
                    <li>Tapez ci-dessous le code à 6 chiffres affiché par l'application.</li>
                </ol>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=mon_compte" class="row g-2">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="faire" value="totp_confirmer">
                    <div class="col-sm-7"><input type="text" name="code_totp" class="form-control" required inputmode="numeric" maxlength="7" placeholder="123456" aria-label="Code à 6 chiffres" autocomplete="one-time-code"></div>
                    <div class="col-sm-5 d-grid"><button class="btn btn-success">Activer</button></div>
                </form>
            <?php else: ?>
                <p class="small text-muted">Conseillé pour le directeur : même si quelqu'un découvre votre mot de passe, il lui faudra aussi votre téléphone.</p>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=mon_compte" class="row g-2">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="faire" value="totp_commencer">
                    <div class="col-sm-7"><input type="password" name="actuel" class="form-control" required placeholder="Mot de passe actuel" aria-label="Mot de passe actuel" autocomplete="current-password"></div>
                    <div class="col-sm-5 d-grid"><button class="btn btn-outline-primary">Activer</button></div>
                </form>
            <?php endif; ?>
        </div></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
