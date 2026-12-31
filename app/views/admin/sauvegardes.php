<?php ob_start(); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Sauvegardes</h1>
    <form method="post" action="<?= BASE_URL ?>/index.php?action=sauvegarde_creer">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-primary">Faire une sauvegarde maintenant</button>
    </form>
</div>

<p>Une sauvegarde contient toute la base : étudiants, notes, paiements, comptes. Faites-en une chaque semaine et
    gardez-la sur une clé USB. Les 10 plus récentes restent sur le serveur.</p>
<div class="alert alert-warning small">Ces fichiers contiennent des données personnelles : ne les envoyez à personne.
    Gardez aussi une copie du fichier <code>.env</code>, qui n'est pas dans la sauvegarde.</div>

<div class="card shadow-sm mb-4"><div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr><th>Date</th><th>Type</th><th>Taille</th><th class="text-end">Télécharger</th></tr></thead>
        <tbody>
        <?php foreach ($sauvegardes as $s): ?>
            <tr>
                <td><?= e(date("d/m/Y à H\hi", $s["date"])) ?></td>
                <td><?= str_contains($s["nom"], "_avantmaj_") ? "Avant une mise à jour" : "Manuelle" ?></td>
                <td><?= e(number_format($s["taille"] / 1024, 0, ",", " ")) ?> Ko</td>
                <td class="text-end">
                    <form method="post" action="<?= BASE_URL ?>/index.php?action=sauvegarde_telecharger" class="d-inline">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="nom" value="<?= e($s["nom"]) ?>">
                        <button class="btn btn-sm btn-outline-primary">Base</button>
                        <?php if (class_exists("ZipArchive")): ?>
                            <button class="btn btn-sm btn-primary" name="images" value="1">Base et photos (ZIP)</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($sauvegardes === []): ?>
            <tr><td colspan="4" class="text-muted text-center py-4">Aucune sauvegarde pour le moment.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>

<div class="card shadow-sm"><div class="card-body">
    <h2 class="h5">État de l'application</h2>
    <p class="mb-1">Version <?= e(VERSION_APPLICATION) ?>, base de données à jour.</p>
    <?php if ($fichiers["manquants"] === [] && $fichiers["differents"] === []): ?>
        <p class="mb-0 text-success">✔ Tous les fichiers de la version sont présents et complets.</p>
    <?php else: ?>
        <p class="mb-1 text-danger">Des fichiers sont absents ou différents de la version d'origine. Si vous ne les avez pas
            modifiés vous-même, renvoyez-les sur le serveur :</p>
        <ul class="small mb-0">
            <?php foreach (array_slice($fichiers["manquants"], 0, 30) as $f): ?><li>absent : <code><?= e($f) ?></code></li><?php endforeach; ?>
            <?php foreach (array_slice($fichiers["differents"], 0, 30) as $f): ?><li>différent : <code><?= e($f) ?></code></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <hr>
    <p class="small mb-0"><strong>Remettre une sauvegarde :</strong> dans phpMyAdmin, choisissez la base de l'école, onglet
        Importer, puis ce fichier. La base revient exactement au jour de la sauvegarde ; ce qui a été saisi depuis est remplacé.</p>
</div></div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
