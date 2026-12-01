<?php
// app/views/notifications/index.php — Variables : $titre, $rappels (étudiant), $liste
// Les notifications sont marquées "lues" par le contrôleur après leur lecture : on garde ici leur ancien état
// pour montrer en gras celles qui étaient nouvelles.
ob_start();
?>
<h1 class="h3 mb-3">🔔 <?= e($titre) ?></h1>

<?php if (est_etudiant()): ?>
    <h2 class="h6 text-uppercase text-muted">Rappels</h2>
    <div class="list-group shadow-sm mb-4">
        <?php foreach ($rappels as $r): ?>
            <a class="list-group-item list-group-item-action d-flex gap-2 align-items-start <?= $r["urgent"] ? "list-group-item-warning" : "" ?>"
               href="<?= BASE_URL ?>/index.php?<?= e($r["lien"]) ?>">
                <span><?= $r["icone"] ?></span><span><?= e($r["texte"]) ?></span>
            </a>
        <?php endforeach; ?>
        <?php if (empty($rappels)): ?><div class="list-group-item text-muted">Aucun cours ni composition à venir.</div><?php endif; ?>
    </div>
<?php endif; ?>

<h2 class="h6 text-uppercase text-muted">Messages</h2>
<div class="list-group shadow-sm">
    <?php foreach ($liste as $n): ?>
        <a class="list-group-item list-group-item-action d-flex justify-content-between gap-3 <?= (int) $n["lue"] === 0 ? "fw-semibold" : "" ?>"
           href="<?= BASE_URL ?>/index.php?<?= e($n["lien"] ?? "action=accueil") ?>">
            <span><?= (int) $n["lue"] === 0 ? '<span class="badge text-bg-primary me-1">Nouveau</span>' : "" ?><?= e($n["message"]) ?></span>
            <small class="text-muted text-nowrap"><?= e(date_heure_fr($n["cree_le"])) ?></small>
        </a>
    <?php endforeach; ?>
    <?php if (empty($liste)): ?><div class="list-group-item text-muted">Aucune notification.</div><?php endif; ?>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
