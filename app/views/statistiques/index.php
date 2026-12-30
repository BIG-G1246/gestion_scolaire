<?php
// app/views/statistiques/index.php (Premium). Variables : voir StatistiqueController::index()
$pct = fn(int $a, int $b) => $b > 0 ? (int) round($a * 100 / $b) : 0;
$labels_classes = array_column($par_classe, "nom");
$taux_classes   = array_map(fn($c) => $pct((int) $c["admis"], (int) $c["classes"]), $par_classe);
$moy_classes    = array_map(fn($c) => (float) $c["moyenne"], $par_classe);
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">📈 Statistiques avancées <span class="badge text-bg-warning fs-6 align-middle">Premium</span></h1>
        <small class="text-muted">Période <?= (int) $trimestre ?> (trimestre <?= (int) $trimestre ?><?= $trimestre <= 2 ? ", semestre " . (int) $trimestre . " à l'université" : "" ?>)</small>
    </div>
    <ul class="nav nav-pills">
        <?php for ($t = 1; $t <= 3; $t++): ?>
            <li class="nav-item"><a class="nav-link <?= $t === $trimestre ? "active" : "" ?>" href="<?= BASE_URL ?>/index.php?action=statistiques&amp;t=<?= $t ?>">T<?= $t ?><?= $t <= 2 ? " · S" . $t : "" ?></a></li>
        <?php endfor; ?>
    </ul>
</div>

<div class="row g-3 mb-4">
    <?php $cartes = [
        ["Moyenne de l'établissement", note_fr($globaux["moyenne"] !== null ? (float) $globaux["moyenne"] : null) . " / 20"],
        ["Élèves classés", (int) $globaux["classes"]],
        ["Taux de réussite (≥ 10)", $pct((int) $globaux["admis"], (int) $globaux["classes"]) . " %"],
        ["Meilleure moyenne", note_fr($globaux["meilleure"] !== null ? (float) $globaux["meilleure"] : null)],
    ]; ?>
    <?php foreach ($cartes as [$lib, $val]): ?>
        <div class="col-6 col-lg-3"><div class="card carte-stat shadow-sm border-0"><div class="card-body">
            <div class="text-muted small"><?= e($lib) ?></div><div class="valeur"><?= e((string) $val) ?></div>
        </div></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-8"><div class="card shadow-sm border-0 h-100"><div class="card-body">
        <h2 class="h6">Taux de réussite et moyenne par classe</h2>
        <canvas id="g_classes" height="140"></canvas>
    </div></div></div>
    <div class="col-12 col-xl-4"><div class="card shadow-sm border-0 h-100"><div class="card-body">
        <h2 class="h6">Répartition des mentions</h2>
        <canvas id="g_mentions"></canvas>
    </div></div></div>

    <div class="col-12 col-lg-6"><div class="card shadow-sm border-0 h-100"><div class="card-body">
        <h2 class="h6">💰 Recouvrement des frais à ce jour (FCFA)</h2>
        <canvas id="g_frais" height="180"></canvas>
        <ul class="small mt-2 mb-0">
            <?php foreach ($recouvrement as $cy => $r): ?>
                <li><?= e(libelle_cycle($cy === "autre" ? null : $cy)) ?> : <?= e(fcfa($r["encaisse"])) ?> sur <?= e(fcfa($r["attendu"])) ?>
                    (<?= $pct($r["encaisse"], $r["attendu"]) ?> %) · <span class="text-danger"><?= (int) $r["en_retard"] ?> élève(s) en retard</span></li>
            <?php endforeach; ?>
        </ul>
    </div></div></div>
    <div class="col-12 col-lg-6"><div class="card shadow-sm border-0 h-100"><div class="card-body">
        <h2 class="h6">Caisse : entrées et sorties par mois</h2>
        <canvas id="g_caisse" height="180"></canvas>
    </div></div></div>

    <div class="col-12 col-lg-4"><div class="card shadow-sm border-0 h-100"><div class="card-body">
        <h2 class="h6">Filles et garçons par cycle</h2>
        <table class="table table-sm mb-0"><thead><tr><th>Cycle</th><th>Sexe</th><th class="text-center">Moy.</th><th class="text-center">Réussite</th></tr></thead><tbody>
            <?php foreach ($par_sexe as $l): ?>
                <tr><td><?= e(libelle_cycle($l["cycle"])) ?></td><td><?= $l["sexe"] === "Feminin" ? "Filles" : ($l["sexe"] === "Masculin" ? "Garçons" : "—") ?></td>
                    <td class="text-center"><?= note_fr((float) $l["moyenne"]) ?></td><td class="text-center"><?= $pct((int) $l["admis"], (int) $l["classes"]) ?> %</td></tr>
            <?php endforeach; ?>
        </tbody></table>
    </div></div></div>
    <?php foreach (["🏆 Top 10 de l'établissement" => $meilleurs, "⚠️ Élèves à suivre" => $difficulte] as $lib => $liste): ?>
        <div class="col-12 col-lg-4"><div class="card shadow-sm border-0 h-100"><div class="card-body">
            <h2 class="h6"><?= e($lib) ?></h2>
            <ol class="small mb-0">
                <?php foreach ($liste as $l): ?>
                    <li><a href="<?= BASE_URL ?>/index.php?action=bulletin&amp;id=<?= (int) $l["id"] ?>&amp;t=<?= (int) $trimestre ?>"><?= e($l["nom"] . " " . $l["prenom"]) ?></a>
                        <span class="text-muted">(<?= e($l["classe"] ?? "—") ?>)</span> : <strong><?= note_fr((float) $l["moyenne"]) ?></strong></li>
                <?php endforeach; ?>
            </ol>
        </div></div></div>
    <?php endforeach; ?>
</div>

<!-- Chart.js : bibliothèque JavaScript gratuite qui dessine des graphiques dans une balise <canvas>. -->
<script src="<?= BASE_URL ?>/js/chart.umd.min.js?v=<?= VERSION_APPLICATION ?>"></script>
<script <?= nonce_attr() ?>>
    // Les données viennent du PHP : json_encode() les écrit au format JavaScript.
    const classes = <?= json_encode($labels_classes) ?>;
    new Chart(document.getElementById("g_classes"), {
        data: {
            labels: classes,
            datasets: [
                { type: "bar", label: "Réussite (%)", data: <?= json_encode($taux_classes) ?>, backgroundColor: "#1e6bd6", yAxisID: "y" },
                { type: "line", label: "Moyenne /20", data: <?= json_encode($moy_classes) ?>, borderColor: "#f39c12", backgroundColor: "#f39c12", yAxisID: "y2" }
            ]
        },
        options: { scales: { y: { min: 0, max: 100, title: { display: true, text: "%" } }, y2: { min: 0, max: 20, position: "right", grid: { drawOnChartArea: false } } } }
    });
    new Chart(document.getElementById("g_mentions"), {
        type: "doughnut",
        data: {
            labels: ["Très bien", "Bien", "Assez bien", "Passable", "Insuffisant"],
            datasets: [{ data: <?= json_encode(array_values($mentions)) ?>, backgroundColor: ["#198754", "#0d6efd", "#0dcaf0", "#ffc107", "#dc3545"] }]
        }
    });
    new Chart(document.getElementById("g_frais"), {
        type: "bar",
        data: {
            labels: <?= json_encode(array_map(fn($c) => libelle_cycle($c === "autre" ? null : $c), array_keys($recouvrement))) ?>,
            datasets: [
                { label: "Attendu", data: <?= json_encode(array_column($recouvrement, "attendu")) ?>, backgroundColor: "#adb5bd" },
                { label: "Encaissé", data: <?= json_encode(array_column($recouvrement, "encaisse")) ?>, backgroundColor: "#198754" }
            ]
        }
    });
    new Chart(document.getElementById("g_caisse"), {
        type: "line",
        data: {
            labels: <?= json_encode(array_column($caisse, "mois")) ?>,
            datasets: [
                { label: "Entrées", data: <?= json_encode(array_map("intval", array_column($caisse, "entrees"))) ?>, borderColor: "#198754", tension: .3 },
                { label: "Sorties", data: <?= json_encode(array_map("intval", array_column($caisse, "sorties"))) ?>, borderColor: "#dc3545", tension: .3 }
            ]
        }
    });
</script>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
