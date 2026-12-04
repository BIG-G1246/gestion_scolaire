<?php
// Variables : $titre, $classes, $erreurs, $nom
// Secrétaire et directeur voient la liste ; seul le directeur crée ou supprime une classe.
$total = array_sum(array_column($classes, "effectif"));
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">🏫 Classes</h1>
    <span class="text-muted"><?= count($classes) ?> classe<?= count($classes) > 1 ? "s" : "" ?> · <?= (int) $total ?> étudiant<?= $total > 1 ? "s" : "" ?> affecté<?= $total > 1 ? "s" : "" ?></span>
</div>

<div class="row g-4">
    <div class="col-12 <?= est_admin() ? "col-xl-8" : "" ?>">
        <?php if (empty($classes)): ?>
            <div class="alert alert-info">Aucune classe pour le moment.</div>
        <?php endif; ?>
        <!-- Filtre rapide par cycle (JavaScript) : les boutons cachent les autres cycles sans recharger la page -->
        <div class="btn-group flex-wrap mb-3" role="group" aria-label="Filtrer par cycle">
            <button type="button" class="btn btn-outline-primary active" data-cycle="tous">Toutes</button>
            <?php foreach (array_unique(array_column($classes, "cycle")) as $cy): ?>
                <button type="button" class="btn btn-outline-primary" data-cycle="<?= e($cy ?? "autre") ?>"><?= e(libelle_cycle($cy)) ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Les classes sont regroupées par cycle (collège, lycée, université), dans l'ordre des niveaux -->
        <?php $groupes = [];
        foreach ($classes as $c) { $groupes[$c["cycle"] ?? "autre"][] = $c; } ?>
        <?php foreach ($groupes as $cy => $liste): ?>
            <section class="mb-4 groupe-cycle" data-cycle="<?= e($cy) ?>">
                <h2 class="h6 text-uppercase text-muted mb-2">
                    <?= e(libelle_cycle($cy === "autre" ? null : $cy)) ?>
                    <span class="badge text-bg-light border"><?= count($liste) ?> classes · <?= array_sum(array_column($liste, "effectif")) ?> élèves</span>
                </h2>
                <!-- Une carte par classe : un clic ouvre la classe (effectif et liste des étudiants) -->
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3">
                    <?php foreach ($liste as $c): ?>
                        <div class="col">
                            <div class="card h-100 border-0 shadow-sm carte-stat">
                                <div class="card-body py-2">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h3 class="h6 fw-bold mb-1"><?= e($c["nom"]) ?></h3>
                                        <?php if (est_admin()): ?>
                                            <form method="post" action="<?= BASE_URL ?>/index.php?action=classe_supprimer" class="m-0"
                                                  data-confirmer="Supprimer cette classe ? Ses étudiants deviendront « non affectés ».">
                                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $c["id"] ?>">
                                                <button class="btn btn-sm btn-link text-danger p-0 text-decoration-none" title="Supprimer la classe">✖</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <div class="valeur fs-4"><?= (int) $c["effectif"] ?></div>
                                    <div class="text-muted small">étudiant<?= $c["effectif"] > 1 ? "s" : "" ?></div>
                                    <?php if ((int) ($c["frais_mensuel"] ?? 0) > 0): ?>
                                        <div class="small mt-1" title="Inscription + mensualité">💰 <?= e(fcfa((int) $c["frais_mensuel"])) ?>/mois</div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-white border-0 pt-0 d-flex flex-wrap gap-1">
                                    <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/index.php?action=classe&amp;id=<?= (int) $c["id"] ?>">Ouvrir</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/index.php?action=emploi_du_temps&amp;classe=<?= (int) $c["id"] ?>" title="Emploi du temps">🗓️</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <?php if (est_admin()): ?>
        <div class="col-12 col-xl-4">
            <div class="card shadow-sm border-0"><div class="card-body">
                <h2 class="h5">Nouvelle classe</h2>
                <?php require RACINE . "/app/views/_erreurs.php"; ?>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=classe_enregistrer" class="d-flex flex-wrap gap-2">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <select name="cycle" class="form-select" required aria-label="Cycle">
                        <option value="">Cycle…</option>
                        <option value="college">Collège</option>
                        <option value="lycee">Lycée</option>
                        <option value="universite">Université</option>
                    </select>
                    <input type="text" name="nom" class="form-control" required maxlength="50" placeholder="ex. 5e B" value="<?= e($nom) ?>" aria-label="Nom de la classe">
                    <button class="btn btn-primary">Créer</button>
                </form>
            </div></div>
        </div>
    <?php endif; ?>
</div>
<script <?= nonce_attr() ?>>
// Filtre par cycle : on affiche seulement les sections dont data-cycle correspond au bouton cliqué
document.querySelectorAll("[data-cycle]").forEach(function (bouton) {
    if (bouton.tagName !== "BUTTON") return;
    bouton.addEventListener("click", function () {
        document.querySelectorAll("button[data-cycle]").forEach(b => b.classList.remove("active"));
        bouton.classList.add("active");
        document.querySelectorAll(".groupe-cycle").forEach(function (section) {
            section.hidden = bouton.dataset.cycle !== "tous" && section.dataset.cycle !== bouton.dataset.cycle;
        });
    });
});
</script>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
