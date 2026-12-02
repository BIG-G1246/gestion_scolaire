<?php
// app/views/espace/bulletins.php : "Mes bulletins" de l'étudiant.
// Le bulletin n'est plus donné directement : l'étudiant le demande, la direction valide
// (frais du mois payés) ou décline. Variables : $titre, $resultats (1..3), $demandes (indexé par trimestre)
$periodes = periodes($moi["cycle"], $moi["classe"]);
ob_start();
?>
<h1 class="h3 mb-1">📄 <?= e($titre) ?></h1>
<p class="text-muted">Pour obtenir votre bulletin, envoyez une demande à la direction. Elle est validée si vos frais de scolarité du mois sont réglés.</p>

<div class="row g-3">
    <?php foreach ($periodes as $t => $libelle): ?>
        <?php $r = $resultats[$t]; $d = $demandes[$t] ?? null; ?>
        <div class="col-12 col-md-<?= count($periodes) === 2 ? 6 : 4 ?>">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h5 mb-0"><?= e($libelle) ?></h2>
                        <?= $d !== null ? badge_statut($d["statut"]) : "" ?>
                    </div>

                    <?php if ($r["moyenne"] === null): ?>
                        <p class="text-muted mb-0">Pas encore de notes pour cette période.</p>
                    <?php elseif ($d !== null && $d["statut"] === "validee"): ?>
                        <p class="small text-success">Demande validée le <?= e(date_fr($d["traite_le"])) ?>.</p>
                        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=mon_bulletin&amp;t=<?= $t ?>">📄 Voir et imprimer</a>
                    <?php elseif ($d !== null && $d["statut"] === "en_attente"): ?>
                        <p class="small mb-0">⏳ Demande envoyée le <?= e(date_heure_fr($d["cree_le"])) ?>. La direction va l'examiner.</p>
                    <?php else: ?>
                        <?php if ($d !== null): ?>
                            <div class="alert alert-danger small py-2">Demande déclinée : <?= e($d["motif"]) ?></div>
                        <?php endif; ?>
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=demander_bulletin" class="m-0">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="trimestre" value="<?= $t ?>">
                            <button class="btn btn-outline-primary">📨 <?= $d !== null ? "Refaire la demande" : "Demander mon bulletin" ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
