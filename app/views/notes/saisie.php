<?php
// app/views/notes/saisie.php
// Variables reçues du contrôleur : $titre, $etudiant (avec cycle et classe), $trimestre, $grille, $saisies, $erreurs
// Université : colonne "Rattrapage" en plus, et le coefficient s'appelle "Crédits".
$universite = ($etudiant["cycle"] ?? null) === "universite";
$saisies_ratt = $saisies_ratt ?? [];
$fmt = fn($v) => $v === null ? "" : str_replace(".", ",", rtrim(rtrim((string) $v, "0"), "."));
ob_start();
?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h1 class="h4 mb-0"><?= e($titre) ?></h1>
                    <span class="badge text-bg-light border"><?= e($etudiant["matricule"]) ?></span>
                </div>

                <ul class="nav nav-pills mb-3">
                    <?php foreach (periodes($etudiant["cycle"], $etudiant["classe"]) as $t => $libelle): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $t === $trimestre ? "active" : "" ?>"
                               href="<?= BASE_URL ?>/index.php?action=notes&amp;id=<?= (int) $etudiant["id"] ?>&amp;t=<?= $t ?>"><?= e($libelle) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="small mb-2"><span class="badge text-bg-light border"><?= e($etudiant["classe"] ?? "Non affecté") ?></span>
                    <?php if ($universite): ?>Unités d'enseignement (UE) du <?= e(mb_strtolower(libelle_periode("universite", $trimestre, $etudiant["classe"]))) ?>. Remplissez « Rattrapage » seulement si l'étudiant a passé la session de rattrapage : la meilleure note est retenue.<?php endif; ?></p>

                <?php if (!empty($erreurs)): ?>
                    <div class="alert alert-danger">
                        <strong>Rien n'a été enregistré.</strong> Corrigez :
                        <ul class="mb-0">
                            <?php foreach ($erreurs as $erreur): ?>
                                <li><?= e($erreur) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (empty($grille)): ?>
                    <div class="alert alert-info">
                        Aucune matière n'existe encore. Un administrateur doit d'abord créer les matières.
                    </div>
                <?php else: ?>
                    <p class="text-muted small">Notes sur 20. La virgule est acceptée (ex. 12,5). Laissez la case vide s'il n'y a pas de note.</p>
                    <?php if ($publiee): ?>
                        <div class="alert alert-warning">🔒 Les résultats de cette période sont <strong>publiés</strong> : les notes sont verrouillées.
                            Pour corriger une erreur, le directeur retire d'abord la publication (menu « Publier les résultats »).</div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>/index.php?action=notes_enregistrer" method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="etudiant_id" value="<?= (int) $etudiant["id"] ?>">
                        <input type="hidden" name="trimestre" value="<?= (int) $trimestre ?>">

                        <fieldset <?= $publiee ? "disabled" : "" ?>>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Matière</th>
                                        <th class="text-center"><?= $universite ? "Crédits" : "Coef." ?></th>
                                        <th style="width: 9rem;"><?= $universite ? "Session normale" : "Note / 20" ?></th>
                                        <?php if ($universite): ?><th style="width: 9rem;">Rattrapage</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grille as $ligne): ?>
                                        <?php
                                        $mid = (int) $ligne["matiere_id"];
                                        // Après une erreur : la saisie de l'utilisateur. Sinon : la note de la base.
                                        $valeur = array_key_exists($mid, $saisies)
                                            ? $saisies[$mid]
                                            : $fmt($ligne["valeur"]);
                                        $valeur_ratt = array_key_exists($mid, $saisies_ratt) ? $saisies_ratt[$mid] : $fmt($ligne["rattrapage"] ?? null);
                                        ?>
                                        <tr>
                                            <td><label for="note_<?= $mid ?>" class="fw-semibold"><?= e($ligne["matiere"]) ?></label></td>
                                            <td class="text-center"><span class="badge text-bg-primary"><?= (int) $ligne["coefficient"] ?></span></td>
                                            <td>
                                                <input type="text" inputmode="decimal" maxlength="5"
                                                       id="note_<?= $mid ?>" name="notes[<?= $mid ?>]"
                                                       value="<?= e($valeur) ?>"
                                                       class="form-control <?= isset($erreurs[$mid]) ? "is-invalid" : "" ?>"
                                                       placeholder="—">
                                            </td>
                                            <?php if ($universite): ?>
                                                <td>
                                                    <input type="text" inputmode="decimal" maxlength="5" name="rattrapage[<?= $mid ?>]"
                                                           value="<?= e($valeur_ratt) ?>" class="form-control" placeholder="—"
                                                           aria-label="Rattrapage <?= e($ligne["matiere"]) ?>">
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        </fieldset>

                        <div class="d-flex flex-wrap gap-2">
                            <?php if (!$publiee): ?><button type="submit" class="btn btn-primary">💾 Enregistrer les notes</button><?php endif; ?>
                            <a href="<?= BASE_URL ?>/index.php?action=bulletin&amp;id=<?= (int) $etudiant["id"] ?>&amp;t=<?= (int) $trimestre ?>" class="btn btn-outline-secondary">Voir le bulletin</a>
                            <a href="<?= BASE_URL ?>/index.php?action=liste" class="btn btn-link">Retour à la liste</a>
                        </div>
                    </form>

                    <?php if (!empty($historique)): ?>
                        <!-- Historique (version 7) : qui a changé quelle note, quand, ancienne et nouvelle valeur -->
                        <details class="mt-4">
                            <summary class="fw-semibold">🕵️ Historique des modifications (<?= count($historique) ?>)</summary>
                            <div class="table-responsive mt-2"><table class="table table-sm small align-middle">
                                <thead class="table-light"><tr><th>Date</th><th>Par</th><th>Matière</th><th>Avant</th><th>Après</th></tr></thead>
                                <tbody>
                                <?php foreach ($historique as $h): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= e(date_heure_fr($h["le"])) ?></td>
                                        <td><?= e($h["par"]) ?> <span class="text-muted">(<?= e(libelle_role($h["role"])) ?>)</span></td>
                                        <td><?= e($h["matiere"]) ?></td>
                                        <td><?= note_fr($h["ancienne"] !== null ? (float) $h["ancienne"] : null) ?><?= $h["ancien_rattrapage"] !== null ? " / R " . note_fr((float) $h["ancien_rattrapage"]) : "" ?></td>
                                        <td class="fw-semibold"><?= note_fr($h["nouvelle"] !== null ? (float) $h["nouvelle"] : null) ?><?= $h["nouveau_rattrapage"] !== null ? " / R " . note_fr((float) $h["nouveau_rattrapage"]) : "" ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table></div>
                        </details>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
