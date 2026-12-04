<?php
// app/views/resultats/portail.php : portail public (sans connexion).
// Variables : $titre, $matricule, $erreur, $resultats (null ou ["etudiant", "periodes"]), $verification, $onglet, $question
ob_start();
?>
<div class="mx-auto" style="max-width: 760px;">
    <div class="text-center mb-4">
        <div class="display-5">🎓</div>
        <h1 class="h3 fw-bold mb-1" style="color:#0b3d91;">Résultats scolaires</h1>
        <p class="text-muted mb-0"><?= e(NOM_ECOLE) ?> · <?= e(VILLE_ECOLE) ?></p>
    </div>

    <div class="card shadow-sm border-0 mb-4"><div class="card-body p-4">
        <?php $verif = fonction_disponible("verification"); ?>
        <?php if ($verif): ?>
            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item" role="presentation"><button class="nav-link <?= $onglet === "consulter" ? "active" : "" ?>" data-bs-toggle="tab" data-bs-target="#onglet-consulter" type="button" role="tab">🔎 Consulter les résultats</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link <?= $onglet === "verifier" ? "active" : "" ?>" data-bs-toggle="tab" data-bs-target="#onglet-verifier" type="button" role="tab">🔒 Vérifier un bulletin</button></li>
            </ul>
        <?php endif; ?>
        <div class="tab-content">
            <div class="tab-pane fade <?= $onglet === "consulter" ? "show active" : "" ?>" id="onglet-consulter" role="tabpanel">
                <form method="post" action="<?= BASE_URL ?>/index.php?action=resultats" class="row g-2">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="faire" value="consulter">
                    <div class="col-12 col-md-6">
                        <label for="matricule" class="form-label">Matricule</label>
                        <input type="text" id="matricule" name="matricule" class="form-control form-control-lg text-uppercase" required maxlength="20"
                               autocomplete="off" value="<?= $onglet === "consulter" ? e($matricule) : "" ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="code_acces" class="form-label">Code d'accès</label>
                        <input type="password" id="code_acces" name="code_acces" class="form-control form-control-lg text-uppercase" required maxlength="10"
                               autocomplete="off" placeholder="8 caractères">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="captcha1" class="form-label small"><?= e($question) ?> (en chiffres)</label>
                        <input type="text" id="captcha1" name="captcha" class="form-control" required inputmode="numeric" maxlength="2" autocomplete="off">
                    </div>
                    <div class="col-12 col-md-6 d-grid align-items-end">
                        <button class="btn btn-primary btn-lg mt-md-4">🔎 Voir les résultats</button>
                    </div>
                    <p class="small text-muted mb-0">Le code d'accès est remis par l'établissement (secrétariat). Il est différent du mot de passe de l'espace étudiant.</p>
                </form>
            </div>
            <?php if ($verif): ?>
                <div class="tab-pane fade <?= $onglet === "verifier" ? "show active" : "" ?>" id="onglet-verifier" role="tabpanel">
                    <p class="small text-muted">Pour une école ou un employeur : vérifiez qu'un bulletin papier est authentique avec le code imprimé en bas.</p>
                    <form method="post" action="<?= BASE_URL ?>/index.php?action=resultats" class="row g-2">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="faire" value="verifier">
                        <div class="col-12 col-md-4"><label class="form-label small" for="matricule2">Matricule</label>
                            <input type="text" id="matricule2" name="matricule" class="form-control text-uppercase" required maxlength="20" autocomplete="off"
                                   value="<?= $onglet === "verifier" ? e($matricule) : "" ?>"></div>
                        <div class="col-6 col-md-4"><label class="form-label small" for="periode">Période</label>
                            <select name="periode" id="periode" class="form-select">
                                <option value="1">Période 1 (T1 / S1)</option><option value="2">Période 2 (T2 / S2)</option><option value="3">Période 3 (T3)</option>
                            </select></div>
                        <div class="col-6 col-md-4"><label class="form-label small" for="code">Code du bulletin</label>
                            <input name="code" id="code" class="form-control text-uppercase" required maxlength="11" placeholder="ex. 3FA9C-71B02"></div>
                        <div class="col-12 col-md-6"><label for="captcha2" class="form-label small"><?= e($question) ?> (en chiffres)</label>
                            <input type="text" id="captcha2" name="captcha" class="form-control" required inputmode="numeric" maxlength="2" autocomplete="off"></div>
                        <div class="col-12 col-md-6 d-grid align-items-end"><button class="btn btn-outline-primary mt-md-4">🔒 Vérifier</button></div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($erreur !== ""): ?><div class="alert alert-danger mt-3 mb-0"><?= e($erreur) ?></div><?php endif; ?>
    </div></div>

    <?php if ($verification !== null && $verification["ok"]): $ve = $verification["etudiant"]; ?>
        <div class="alert alert-success">✅ <strong>Bulletin authentique</strong> : <?= e($ve["nom"] . " " . $ve["prenom"]) ?>,
            <?= e($ve["classe"] ?? "") ?>, <?= e(libelle_periode($ve["cycle"], (int) $verification["periode"], $ve["classe"])) ?>,
            moyenne <strong><?= note_fr($verification["moyenne"]) ?> / 20</strong>. Comparez avec le bulletin papier.</div>
    <?php elseif ($verification !== null): ?>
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
