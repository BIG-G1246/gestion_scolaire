<?php
// app/views/rapports/liste.php — Variables : $titre, $rapports, $statut
ob_start();
$filtres = ["" => "Tous", "envoye" => "À traiter", "valide" => "Validés", "decline" => "Déclinés"];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">📋 <?= e($titre) ?></h1>
        <small class="text-muted"><?= est_admin()
            ? "Rapports de la secrétaire sur le fonctionnement de l'école."
            : "Signalez au directeur ce qui marche et ce qui ne marche pas dans l'école." ?></small>
    </div>
    <?php if (!est_admin()): ?>
        <a href="<?= BASE_URL ?>/index.php?action=rapport_formulaire" class="btn btn-success">➕ Nouveau rapport</a>
    <?php endif; ?>
</div>

<ul class="nav nav-pills mb-3">
    <?php foreach ($filtres as $cle => $libelle): ?>
        <li class="nav-item">
            <a class="nav-link <?= $statut === $cle ? "active" : "" ?>" href="<?= BASE_URL ?>/index.php?action=rapports<?= $cle !== "" ? "&amp;statut=" . e($cle) : "" ?>"><?= e($libelle) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if (empty($rapports)): ?>
    <div class="alert alert-info">Aucun rapport pour le moment.</div>
<?php else: ?>
    <div class="list-group shadow-sm">
        <?php foreach ($rapports as $r): ?>
            <a class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2"
               href="<?= BASE_URL ?>/index.php?action=rapport&amp;id=<?= (int) $r["id"] ?>">
                <div>
                    <div class="fw-semibold"><?= e($r["titre"]) ?></div>
                    <small class="text-muted">
                        <?= e($r["categorie"]) ?> · envoyé le <?= e(date_heure_fr($r["modifie_le"] ?? $r["cree_le"])) ?>
                        <?= est_admin() ? " par " . e($r["auteur"]) : "" ?>
                        <?= $r["traite_le"] !== null ? " · traité le " . e(date_fr($r["traite_le"])) : "" ?>
                    </small>
                </div>
                <?= badge_statut($r["statut"]) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
