<?php
// app/views/resultats/portail.php : portail public (sans connexion).
// Variables : $titre, $matricule, $erreur, $resultats (null ou ["etudiant", "periodes"]), $verification
ob_start();
?>
<div class="mx-auto" style="max-width: 760px;">
    <div class="text-center mb-4">
        <div class="display-5">🎓</div>
        <h1 class="h3 fw-bold mb-1" style="color:#0b3d91;">Résultats scolaires</h1>
        <p class="text-muted mb-0"><?= e(NOM_ECOLE) ?> · <?= e(VILLE_ECOLE) ?></p>
    </div>

    <div class="card shadow-sm border-0 mb-4"><div class="card-body p-4">
        <form method="post" action="<?= BASE_URL ?>/index.php?action=resultats" class="row g-2">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <div class="col-12 col-md-8">
                <label for="matricule" class="form-label">Matricule de l'élève ou de l'étudiant</label>
                <input type="text" id="matricule" name="matricule" class="form-control form-control-lg text-uppercase" required maxlength="20"
                       placeholder="ex. E2026001" value="<?= e($matricule) ?>">
            </div>
            <div class="col-12 col-md-4 d-grid align-items-end">
                <button class="btn btn-primary btn-lg mt-md-4">🔎 Voir les résultats</button>
            </div>
            <?php if (fonction_disponible("verification")): ?>
                <details class="col-12 mt-2" <?= $verification !== null ? "open" : "" ?>>
                    <summary class="small">🔒 Vérifier l'authenticité d'un bulletin (code imprimé en bas du bulletin)</summary>
                    <div class="row g-2 mt-1">
                        <div class="col-6 col-md-4"><select name="periode" class="form-select" aria-label="Période">
                            <option value="1">Période 1 (T1 / S1)</option><option value="2">Période 2 (T2 / S2)</option><option value="3">Période 3 (T3)</option>
                        </select></div>
                        <div class="col-6 col-md-4"><input name="code" class="form-control text-uppercase" maxlength="11" placeholder="ex. 3FA9C-71B02" aria-label="Code de vérification"></div>
                    </div>
                </details>
            <?php endif; ?>
        </form>
        <?php if ($erreur !== ""): ?><div class="alert alert-danger mt-3 mb-0"><?= e($erreur) ?></div><?php endif; ?>
    </div></div>

    <?php if ($verification === true): ?>
        <div class="alert alert-success">✅ <strong>Bulletin authentique</strong> : le code correspond aux résultats enregistrés par l'établissement.</div>
    <?php elseif ($verification === false): ?>
        <div class="alert alert-danger">❌ <strong>Code invalide</strong> : ce bulletin ne correspond pas aux résultats officiels (ou la période n'est pas publiée).</div>
    <?php endif; ?>

    <?php if ($resultats !== null): $et = $resultats["etudiant"]; ?>
        <div class="card shadow-sm border-0"><div class="card-body p-4">
            <h2 class="h5 mb-1"><?= e($et["nom"] . " " . $et["prenom"]) ?></h2>
            <p class="text-muted"><?= e($et["matricule"]) ?> · <?= e($et["classe"] ?? "Non affecté") ?> · <?= e(libelle_cycle($et["cycle"])) ?></p>
            <?php if (empty($resultats["periodes"])): ?>
                <div class="alert alert-info mb-0">Aucun résultat n'est encore publié pour cet élève. Revenez après la proclamation des résultats.</div>
            <?php else: ?>
                <div class="table-responsive"><table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Période</th><th class="text-center">Moyenne</th><th class="text-center">Rang</th><th>Mention</th><th>Décision</th></tr></thead>
                    <tbody>
                    <?php foreach ($resultats["periodes"] as $p => $d): ?>
                        <tr>
                            <td><?= e(libelle_periode($et["cycle"], $p, $et["classe"])) ?></td>
                            <td class="text-center fw-bold"><?= note_fr($d["moyenne"]) ?> / 20</td>
                            <td class="text-center"><?= $d["rang"] !== null ? (int) $d["rang"] . ($d["rang"] === 1 ? "er" : "e") . " / " . (int) $d["effectif"] : "—" ?></td>
                            <td><span class="badge text-bg-<?= e($d["mention"]["couleur"]) ?>"><?= e($d["mention"]["texte"]) ?></span></td>
                            <td><span class="badge text-wrap text-bg-<?= e($d["decision"]["couleur"]) ?>"><?= e($d["decision"]["texte"]) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
                <p class="small text-muted mt-3 mb-0">Le détail des notes est dans le bulletin officiel, délivré par l'établissement.</p>
            <?php endif; ?>
        </div></div>
    <?php endif; ?>

    <p class="text-center mt-4"><a href="<?= BASE_URL ?>/index.php?action=connexion">← Espace personnel et étudiants</a></p>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
