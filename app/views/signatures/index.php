<?php
// app/views/signatures/index.php — Variables : $titre, $signatures (par clé), $classes
// Trois sortes d'images : le cachet, la signature du directeur, la signature du second signataire de chaque classe.
ob_start();

/** Petit formulaire d'envoi réutilisé pour chaque image. */
$formulaire = function (string $cible, ?array $sig, string $libelle_nom = "", ?int $classe_id = null): void {
    $url = url_signature($sig["fichier"] ?? null); ?>
    <form method="post" action="<?= BASE_URL ?>/index.php?action=signature_enregistrer" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="cible" value="<?= e($cible) ?>">
        <?php if ($classe_id !== null): ?><input type="hidden" name="classe_id" value="<?= $classe_id ?>"><?php endif; ?>
        <div class="apercu-sig border rounded bg-white d-flex align-items-center justify-content-center">
            <?php if ($url !== null): ?><img src="<?= e($url) ?>" alt="Image actuelle"><?php else: ?><small class="text-muted">Aucune</small><?php endif; ?>
        </div>
        <?php if ($libelle_nom !== ""): ?>
            <input type="text" name="nom" class="form-control form-control-sm" style="flex:1 1 160px" maxlength="100"
                   value="<?= e($sig["nom"] ?? "") ?>" placeholder="<?= e($libelle_nom) ?>" aria-label="<?= e($libelle_nom) ?>">
        <?php endif; ?>
        <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm" style="flex:1 1 200px" aria-label="Image">
        <button class="btn btn-sm btn-primary">💾 Enregistrer</button>
        <?php if ($url !== null): ?><button name="retirer" value="1" class="btn btn-sm btn-outline-danger">Retirer l'image</button><?php endif; ?>
    </form>
<?php };
?>
<style>
    .apercu-sig { width: 120px; height: 56px; }
    .apercu-sig img { max-width: 116px; max-height: 52px; mix-blend-mode: multiply; }
</style>

<div class="mb-3">
    <h1 class="h3 mb-0">✍️ <?= e($titre) ?></h1>
    <small class="text-muted">Ces images sont posées sur un bulletin quand vous <strong>validez et signez</strong> une
        <a href="<?= BASE_URL ?>/index.php?action=demandes_bulletin">demande de bulletin</a>.
        Conseil : photo ou scan sur fond blanc, ou mieux un <strong>PNG à fond transparent</strong> (1 Mo maximum).</small>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h6 fw-bold">🔵 Cachet de l'établissement</h2>
            <?php $formulaire("cachet", $signatures["cachet"] ?? null); ?>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h6 fw-bold">🖋️ Signature du directeur</h2>
            <?php $formulaire("directeur", $signatures["directeur"] ?? null, "Nom du directeur"); ?>
        </div></div>
    </div>
</div>

<h2 class="h5">Par classe : professeur principal (collège, lycée) ou responsable pédagogique (université)</h2>
<div class="table-responsive">
    <table class="table align-middle bg-white">
        <thead><tr><th style="width: 180px">Classe</th><th>Signataire et signature</th></tr></thead>
        <tbody>
            <?php foreach ($classes as $c): ?>
                <tr>
                    <td><strong><?= e($c["nom"]) ?></strong><br><small class="text-muted"><?= e(libelle_second_signataire($c["cycle"])) ?></small></td>
                    <td><?php $formulaire("classe", $signatures["classe_" . (int) $c["id"]] ?? null, "Nom du signataire", (int) $c["id"]); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
