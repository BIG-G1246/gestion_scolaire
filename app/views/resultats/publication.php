<?php
// app/views/resultats/publication.php (directeur). Variables : $titre, $publications
ob_start();
?>
<h1 class="h3 mb-1">📢 Publication des résultats</h1>
<p class="text-muted">Publiez une période quand les notes sont complètes : les élèves et les parents voient alors la moyenne,
    le rang, la mention et la décision sur le <a href="<?= BASE_URL ?>/index.php?action=resultats" target="_blank">portail public</a>, avec le matricule.</p>

<div class="row g-3">
    <?php foreach (["college", "lycee", "universite"] as $cycle): ?>
        <div class="col-12 col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold"><?= e(libelle_cycle($cycle)) ?></div>
                <ul class="list-group list-group-flush">
                    <?php foreach (periodes($cycle) as $p => $lib): $pub = $publications[$cycle][$p] ?? null; ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold"><?= e($cycle === "universite" ? "Semestre " . $p . " (S" . $p . ", S" . ($p + 2) . ", S" . ($p + 4) . ")" : $lib) ?></div>
                                <small class="<?= $pub ? "text-success" : "text-muted" ?>"><?= $pub ? "Publié le " . e(date_heure_fr($pub["publie_le"])) : "Non publié" ?></small>
                            </div>
                            <form method="post" class="m-0">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="cycle" value="<?= e($cycle) ?>">
                                <input type="hidden" name="periode" value="<?= (int) $p ?>">
                                <input type="hidden" name="faire" value="<?= $pub ? "retirer" : "publier" ?>">
                                <button class="btn btn-sm <?= $pub ? "btn-outline-danger" : "btn-success" ?>"><?= $pub ? "Retirer" : "Publier" ?></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
