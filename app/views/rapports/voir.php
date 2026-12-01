<?php
// app/views/rapports/voir.php — Variables : $titre, $rapport
ob_start();
$r = $rapport;
?>
<div class="mb-3"><a href="<?= BASE_URL ?>/index.php?action=rapports" class="text-decoration-none">← Tous les rapports</a></div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0"><?= e($r["titre"]) ?></h1>
            <small class="text-muted"><?= e($r["categorie"]) ?> · par <?= e($r["auteur"]) ?> · le <?= e(date_heure_fr($r["cree_le"])) ?>
                <?= $r["modifie_le"] !== null ? " · corrigé le " . e(date_heure_fr($r["modifie_le"])) : "" ?></small>
        </div>
        <?= badge_statut($r["statut"]) ?>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="p-3 rounded bg-success-subtle h-100">
                    <h2 class="h6 fw-bold">👍 Ce qui marche</h2>
                    <div><?= texte_long($r["points_positifs"]) ?></div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="p-3 rounded bg-danger-subtle h-100">
                    <h2 class="h6 fw-bold">👎 Ce qui ne marche pas</h2>
                    <div><?= texte_long($r["points_negatifs"]) ?></div>
                </div>
            </div>
            <?php if ($r["propositions"] !== null): ?>
                <div class="col-12">
                    <div class="p-3 rounded bg-primary-subtle">
                        <h2 class="h6 fw-bold">💡 Propositions</h2>
                        <div><?= texte_long($r["propositions"]) ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($r["statut"] !== "envoye"): ?>
    <!-- Réponse du directeur -->
    <div class="card shadow-sm border-0 mb-4 border-start border-4 <?= $r["statut"] === "valide" ? "border-success" : "border-danger" ?>">
        <div class="card-body">
            <h2 class="h6 fw-bold mb-1">Réponse du directeur (<?= e($r["traite_par"]) ?>, le <?= e(date_heure_fr($r["traite_le"])) ?>)</h2>
            <div><?= $r["reponse"] !== null ? texte_long($r["reponse"]) : '<span class="text-muted">Pas de commentaire.</span>' ?></div>
            <?php if ($r["statut"] === "decline" && !est_admin()): ?>
                <a class="btn btn-primary mt-3" href="<?= BASE_URL ?>/index.php?action=rapport_formulaire&amp;id=<?= (int) $r["id"] ?>">✏️ Corriger et renvoyer</a>
            <?php endif; ?>
        </div>
    </div>
<?php elseif (est_admin()): ?>
    <!-- Décision du directeur -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h2 class="h5">Votre décision</h2>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=rapport_traiter">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $r["id"] ?>">
                <label for="reponse" class="form-label">Commentaire pour la secrétaire <small class="text-muted">(obligatoire pour décliner)</small></label>
                <textarea name="reponse" id="reponse" rows="4" class="form-control mb-3" maxlength="5000"
                          placeholder="ex. Merci, je fais réparer les tables de la salle 4 cette semaine."></textarea>
                <div class="d-flex flex-wrap gap-2">
                    <button name="decision" value="valider" class="btn btn-success">✔ Valider le rapport</button>
                    <button name="decision" value="decliner" class="btn btn-outline-danger">↩️ Décliner et renvoyer</button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-warning">⏳ Rapport envoyé : en attente de la réponse du directeur.</div>
<?php endif; ?>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
