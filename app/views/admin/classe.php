<?php
// Variables : $titre, $classe (toutes les colonnes + effectif), $etudiants, $filles, $garcons, $programme
$universite = $classe["cycle"] === "universite";
$modifiable = est_admin() && fonction_disponible("programme");
ob_start();
?>
<nav aria-label="fil d'Ariane" class="mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php?action=classes">Classes</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($classe["nom"]) ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">🏫 <?= e($titre) ?></h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/index.php?action=emploi_du_temps&amp;classe=<?= (int) $classe["id"] ?>">🗓️ Emploi du temps</a>
        <button type="button" class="btn btn-outline-primary" onclick="window.print()">🖨️ Imprimer la liste</button>
    </div>
</div>

<!-- Effectif de la classe -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <div class="card carte-stat shadow-sm"><div class="card-body">
            <div class="text-muted small">Effectif</div>
            <div class="valeur"><?= (int) $classe["effectif"] ?></div>
        </div></div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="card carte-stat shadow-sm"><div class="card-body">
            <div class="text-muted small">Garçons</div>
            <div class="valeur"><?= (int) $garcons ?></div>
        </div></div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="card carte-stat shadow-sm"><div class="card-body">
            <div class="text-muted small">Filles</div>
            <div class="valeur"><?= (int) $filles ?></div>
        </div></div>
    </div>
</div>

<!-- Programme de la classe et frais de scolarité (version 5) -->
<div class="row g-4 mb-4">
    <div class="col-12 col-xl-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">📚 Programme <?= $universite ? "(UE, crédits et semestres)" : "(matières et coefficients)" ?>
                <?php if ($classe["filiere"]): ?><span class="badge text-bg-light border ms-1"><?= e($classe["filiere"]) ?></span><?php endif; ?></div>
            <?php if (empty($programme)): ?>
                <div class="card-body text-muted">Aucun programme pour cette classe : toutes les matières sont proposées avec leur coefficient par défaut.</div>
            <?php else: ?>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=programme_enregistrer">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="classe_id" value="<?= (int) $classe["id"] ?>">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th class="ps-3"><?= $universite ? "UE" : "Matière" ?></th><?php if ($universite): ?><th>Semestre</th><?php endif; ?><th class="text-center"><?= $universite ? "Crédits" : "Coef." ?></th><th class="text-center">Heures / semaine</th></tr></thead>
                            <tbody>
                            <?php foreach ($programme as $p): ?>
                                <tr>
                                    <td class="ps-3"><?= e($p["nom"]) ?></td>
                                    <?php if ($universite): ?><td class="small"><?= e(libelle_periode("universite", (int) $p["semestre"], $classe["nom"])) ?></td><?php endif; ?>
                                    <?php if ($modifiable): ?>
                                        <td class="text-center" style="width:6rem"><input type="number" min="1" max="20" name="coef[<?= (int) $p["id"] ?>]" value="<?= (int) $p["coefficient"] ?>" class="form-control form-control-sm text-center" aria-label="Coefficient"></td>
                                        <td class="text-center" style="width:7rem"><input type="number" min="0" max="12" name="heures[<?= (int) $p["id"] ?>]" value="<?= (int) $p["heures"] ?>" class="form-control form-control-sm text-center" aria-label="Heures"></td>
                                    <?php else: ?>
                                        <td class="text-center"><span class="badge text-bg-primary"><?= (int) $p["coefficient"] ?></span></td>
                                        <td class="text-center"><?= (int) $p["heures"] ?> h</td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light"><tr><th class="ps-3">Total</th><?php if ($universite): ?><th></th><?php endif; ?>
                                <th class="text-center"><?= array_sum(array_column($programme, "coefficient")) ?></th>
                                <th class="text-center"><?= array_sum(array_column($programme, "heures")) ?> h</th></tr></tfoot>
                        </table>
                    </div>
                    <?php if ($modifiable): ?>
                        <div class="card-body border-top">
                            <h3 class="h6">💰 Frais de scolarité (FCFA)</h3>
                            <div class="row g-2 align-items-end">
                                <div class="col-6 col-md-4"><label class="form-label small" for="fi">Inscription</label>
                                    <input id="fi" name="frais_inscription" class="form-control" inputmode="numeric" value="<?= (int) $classe["frais_inscription"] ?>"></div>
                                <div class="col-6 col-md-3"><label class="form-label small" for="fm">Mensualité</label>
                                    <input id="fm" name="frais_mensuel" class="form-control" inputmode="numeric" value="<?= (int) $classe["frais_mensuel"] ?>"></div>
                                <div class="col-6 col-md-2"><label class="form-label small" for="nb">Nb de mois</label>
                                    <input id="nb" name="nb_mensualites" type="number" min="1" max="12" class="form-control" value="<?= (int) $classe["nb_mensualites"] ?>"></div>
                                <div class="col-6 col-md-3 d-grid"><button class="btn btn-primary">💾 Enregistrer</button></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card shadow-sm border-0 h-100"><div class="card-body">
            <h2 class="h6 fw-semibold">💰 Frais de l'année <?= e(annee_scolaire()) ?></h2>
            <ul class="list-unstyled mb-2">
                <li>Inscription : <strong><?= e(fcfa((int) $classe["frais_inscription"])) ?></strong></li>
                <li>Mensualité : <strong><?= e(fcfa((int) $classe["frais_mensuel"])) ?></strong> × <?= (int) $classe["nb_mensualites"] ?> mois</li>
                <li>Total de l'année : <strong><?= e(fcfa(frais_annuels($classe))) ?></strong></li>
                <li>Dû à ce jour par élève : <strong><?= e(fcfa(frais_dus($classe))) ?></strong></li>
            </ul>
            <p class="small text-muted mb-0">Salle principale : <?= e($classe["salle"] ?? "—") ?>.
                <?= $universite ? "Mensualités d'octobre à juillet." : "Mensualités d'octobre à juin." ?></p>
        </div></div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover align-middle bg-white shadow-sm">
        <thead class="table-primary">
            <tr><th>N°</th><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Sexe</th><th>Téléphone</th><th class="text-end d-print-none">Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($etudiants)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Aucun étudiant dans cette classe.</td></tr>
        <?php endif; ?>
        <?php foreach ($etudiants as $i => $etu): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($etu["matricule"]) ?></td>
                <td class="fw-semibold"><?= e($etu["nom"]) ?></td>
                <td><?= e($etu["prenom"]) ?></td>
                <td><?= $etu["sexe"] === "Feminin" ? "F" : ($etu["sexe"] === "Masculin" ? "M" : "—") ?></td>
                <td><?= e($etu["tel"] ?? "—") ?></td>
                <td class="text-end text-nowrap d-print-none">
                    <a href="<?= BASE_URL ?>/index.php?action=voir&amp;id=<?= (int) $etu["id"] ?>" class="btn btn-sm btn-info text-white">👁️ Voir</a>
                    <a href="<?= BASE_URL ?>/index.php?action=notes&amp;id=<?= (int) $etu["id"] ?>" class="btn btn-sm btn-outline-primary">Notes</a>
                    <a href="<?= BASE_URL ?>/index.php?action=bulletin&amp;id=<?= (int) $etu["id"] ?>" class="btn btn-sm btn-outline-success">Bulletin</a>
                    <a href="<?= BASE_URL ?>/index.php?action=modifier&amp;id=<?= (int) $etu["id"] ?>" class="btn btn-sm btn-outline-secondary">Modifier</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
