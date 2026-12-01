<?php
// app/views/validations/index.php
// Directeur : inscriptions en attente, avec Valider / Refuser (motif obligatoire pour refuser).
// Secrétaire : ses inscriptions en attente ou refusées (lecture, et "Corriger" si refusée).
// Variables : $titre, $inscriptions
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">✅ <?= e($titre) ?></h1>
        <small class="text-muted">
            <?= est_admin()
                ? "Un étudiant inscrit par la secrétaire n'apparaît dans les listes qu'après votre validation."
                : "Vos inscriptions attendent la validation du directeur avant d'apparaître dans la liste." ?>
        </small>
    </div>
    <?php if (!est_admin()): ?>
        <a href="<?= BASE_URL ?>/index.php?action=formulaire" class="btn btn-success">➕ Inscrire un étudiant</a>
    <?php endif; ?>
</div>

<?php if (empty($inscriptions)): ?>
    <div class="alert alert-success">Aucune inscription en attente. 👍</div>
<?php endif; ?>

<div class="row row-cols-1 row-cols-lg-2 g-3">
    <?php foreach ($inscriptions as $i): ?>
        <div class="col">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-start">
                        <?php if (!empty($i["photo"])): ?>
                            <img src="<?= BASE_URL ?>/uploads/<?= e($i["photo"]) ?>" alt="" class="rounded" style="width:56px;height:56px;object-fit:cover;">
                        <?php else: ?>
                            <span class="d-inline-flex align-items-center justify-content-center rounded bg-primary-subtle fw-bold" style="width:56px;height:56px;">
                                <?= e(mb_strtoupper(mb_substr($i["prenom"], 0, 1) . mb_substr($i["nom"], 0, 1))) ?>
                            </span>
                        <?php endif; ?>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between">
                                <h2 class="h6 fw-bold mb-0"><?= e($i["prenom"]) ?> <?= e($i["nom"]) ?></h2>
                                <?= badge_statut($i["statut"]) ?>
                            </div>
                            <div class="small text-muted">
                                <?= e($i["matricule"]) ?> · <?= e($i["classe"] ?? "Sans classe") ?> · <?= e($i["sexe"] ?? "Sexe non précisé") ?>
                            </div>
                            <div class="small text-muted">
                                Inscrit le <?= e(date_heure_fr($i["inscrit_le"])) ?><?= $i["inscrit_par"] !== null ? " par " . e($i["inscrit_par"]) : "" ?>
                                <?= $i["tel"] !== null ? " · 📞 " . e($i["tel"]) : "" ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($i["statut"] === "refuse"): ?>
                        <div class="alert alert-danger small mt-3 mb-0"><strong>Motif du refus :</strong> <?= e($i["motif_refus"]) ?></div>
                    <?php endif; ?>
                </div>

                <div class="card-footer bg-white border-0 pt-0">
                    <?php if (est_admin()): ?>
                        <!-- Deux boutons dans le même formulaire : la valeur du bouton cliqué arrive dans $_POST["decision"] -->
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=validation_traiter" class="d-flex flex-wrap gap-2">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $i["id"] ?>">
                            <input type="text" name="motif" class="form-control form-control-sm" style="flex:1 1 180px" maxlength="255"
                                   placeholder="Motif (obligatoire pour refuser)" aria-label="Motif du refus">
                            <button name="decision" value="valider" class="btn btn-sm btn-success">✔ Valider</button>
                            <button name="decision" value="refuser" class="btn btn-sm btn-outline-danger">✖ Refuser</button>
                            <a class="btn btn-sm btn-link" href="<?= BASE_URL ?>/index.php?action=modifier&amp;id=<?= (int) $i["id"] ?>">Voir la fiche</a>
                        </form>
                    <?php elseif ($i["statut"] === "refuse"): ?>
                        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/index.php?action=modifier&amp;id=<?= (int) $i["id"] ?>">✏️ Corriger et renvoyer</a>
                    <?php else: ?>
                        <small class="text-muted">⏳ En attente de la décision du directeur.</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
