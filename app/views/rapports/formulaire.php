<?php
// app/views/rapports/formulaire.php — Variables : $titre, $valeurs, $categories, $erreurs
ob_start();
?>
<div class="mb-3"><a href="<?= BASE_URL ?>/index.php?action=rapports" class="text-decoration-none">← Mes rapports</a></div>
<div class="card shadow-sm border-0" style="max-width: 900px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">📋 <?= e($titre) ?></h1>
        <?php if (!empty($valeurs["reponse"])): ?>
            <div class="alert alert-warning"><strong>Remarque du directeur :</strong> <?= texte_long($valeurs["reponse"]) ?></div>
        <?php endif; ?>
        <?php require RACINE . "/app/views/_erreurs.php"; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?action=rapport_enregistrer">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $valeurs["id"] ?>">
            <div class="row g-3">
                <div class="col-12 col-md-8">
                    <label for="titre" class="form-label">Titre</label>
                    <input type="text" name="titre" id="titre" class="form-control" required maxlength="150"
                           value="<?= e($valeurs["titre"]) ?>" placeholder="ex. Bilan de la semaine du 23 novembre">
                </div>
                <div class="col-12 col-md-4">
                    <label for="categorie" class="form-label">Catégorie</label>
                    <select name="categorie" id="categorie" class="form-select" required>
                        <option value="">Choisir…</option>
                        <?php foreach ($categories as $cat): ?>
                            <option <?= $valeurs["categorie"] === $cat ? "selected" : "" ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="points_positifs" class="form-label">👍 Ce qui marche</label>
                    <textarea name="points_positifs" id="points_positifs" rows="6" class="form-control" required maxlength="5000"
                              placeholder="ex. Les cours ont commencé à l'heure, bonne présence des élèves…"><?= e($valeurs["points_positifs"]) ?></textarea>
                </div>
                <div class="col-12 col-md-6">
                    <label for="points_negatifs" class="form-label">👎 Ce qui ne marche pas</label>
                    <textarea name="points_negatifs" id="points_negatifs" rows="6" class="form-control" required maxlength="5000"
                              placeholder="ex. Coupure d'électricité en salle 4, manque de craie…"><?= e($valeurs["points_negatifs"]) ?></textarea>
                </div>
                <div class="col-12">
                    <label for="propositions" class="form-label">💡 Propositions <small class="text-muted">(facultatif)</small></label>
                    <textarea name="propositions" id="propositions" rows="3" class="form-control" maxlength="5000"><?= e($valeurs["propositions"] ?? "") ?></textarea>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">📤 <?= (int) $valeurs["id"] > 0 ? "Renvoyer au directeur" : "Envoyer au directeur" ?></button>
                <a href="<?= BASE_URL ?>/index.php?action=rapports" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
