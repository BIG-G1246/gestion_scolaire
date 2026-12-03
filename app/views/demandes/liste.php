<?php
// app/views/demandes/liste.php — Variables : $titre, $en_attente, $historique
// Pour chaque demande : ce que l'étudiant a payé pendant le mois de la demande (paye_mois).
ob_start();
$mois_fr = ["", "janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"];
?>
<div class="mb-3">
    <h1 class="h3 mb-0">📄 <?= e($titre) ?></h1>
    <small class="text-muted">Validez si les frais de scolarité du mois sont payés, sinon déclinez. Valider = <strong>signer</strong> : votre signature, le cachet et la signature du professeur principal / responsable pédagogique sont posés sur le bulletin (<a href="<?= BASE_URL ?>/index.php?action=signatures">✍️ Signatures et cachet</a>). Les paiements viennent de la <a href="<?= BASE_URL ?>/index.php?action=caisse">caisse</a>.</small>
</div>

<h2 class="h5 mt-4">En attente <span class="badge text-bg-warning"><?= count($en_attente) ?></span></h2>
<?php if (empty($en_attente)): ?>
    <div class="alert alert-success">Aucune demande en attente. 👍</div>
<?php endif; ?>
<div class="row row-cols-1 row-cols-lg-2 g-3 mb-4">
    <?php foreach ($en_attente as $d): ?>
        <?php $paye = (int) $d["paye_mois"] > 0; $mois = $mois_fr[(int) date("n", strtotime($d["cree_le"]))] . " " . date("Y", strtotime($d["cree_le"])); ?>
        <div class="col">
            <div class="card shadow-sm border-0 h-100 border-start border-4 <?= $paye ? "border-success" : "border-danger" ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h3 class="h6 fw-bold mb-0"><?= e($d["prenom"]) ?> <?= e($d["nom"]) ?></h3>
                        <span class="badge text-bg-primary"><?= e(libelle_periode($d["cycle"], (int) $d["trimestre"], $d["classe"])) ?></span>
                    </div>
                    <div class="small text-muted mb-2"><?= e($d["matricule"]) ?> · <?= e($d["classe"] ?? "Sans classe") ?> · demandé le <?= e(date_heure_fr($d["cree_le"])) ?></div>
                    <?php if ($paye): ?>
                        <div class="alert alert-success py-2 small mb-2">✅ Frais de <?= e($mois) ?> payés : <strong><?= e(fcfa((int) $d["paye_mois"])) ?></strong></div>
                    <?php else: ?>
                        <div class="alert alert-danger py-2 small mb-2">❌ Aucun paiement en <?= e($mois) ?>.</div>
                    <?php endif; ?>
                    <?php $dus = frais_dus($d); $reste = max(0, $dus - (int) $d["paye_total"]); ?>
                    <div class="small text-muted">Total payé depuis la rentrée : <?= e(fcfa((int) $d["paye_total"])) ?> sur <?= e(fcfa($dus)) ?> dus à ce jour
                        <?= $reste > 0 ? '· <span class="text-danger fw-semibold">reste ' . e(fcfa($reste)) . '</span>' : '· <span class="text-success fw-semibold">à jour</span>' ?></div>
                </div>
                <div class="card-footer bg-white border-0 pt-0">
                    <form method="post" action="<?= BASE_URL ?>/index.php?action=demande_traiter" class="d-flex flex-wrap gap-2">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $d["id"] ?>">
                        <input type="text" name="motif" class="form-control form-control-sm" style="flex:1 1 180px" maxlength="255"
                               placeholder="Motif si déclinée (par défaut : frais non réglés)" aria-label="Motif">
                        <button name="decision" value="valider" class="btn btn-sm <?= $paye ? "btn-success" : "btn-outline-success" ?>">✍ Valider et signer</button>
                        <button name="decision" value="decliner" class="btn btn-sm <?= $paye ? "btn-outline-danger" : "btn-danger" ?>">✖ Décliner</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="h5">Dernières décisions</h2>
<div class="table-responsive">
    <table class="table table-sm table-striped align-middle bg-white">
        <thead><tr><th>Étudiant</th><th>Classe</th><th>Trim.</th><th>Décision</th><th>Motif</th><th>Le</th><th>Signature</th></tr></thead>
        <tbody>
            <?php foreach ($historique as $d): ?>
                <tr>
                    <td><?= e($d["prenom"]) ?> <?= e($d["nom"]) ?> <small class="text-muted"><?= e($d["matricule"]) ?></small></td>
                    <td><?= e($d["classe"] ?? "—") ?></td>
                    <td><?= e(libelle_periode($d["cycle"], (int) $d["trimestre"], $d["classe"], true)) ?></td>
                    <td><?= badge_statut($d["statut"]) ?></td>
                    <td class="small"><?= e($d["motif"] ?? "") ?></td>
                    <td class="small"><?= e(date_fr($d["traite_le"])) ?></td>
                    <td class="small">
                        <?php if ($d["statut"] === "validee" && $d["signe_le"] !== null): ?>
                            <span class="text-success">✍ Signé</span>
                        <?php elseif ($d["statut"] === "validee"): ?>
                            <form method="post" action="<?= BASE_URL ?>/index.php?action=demande_signer">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $d["id"] ?>">
                                <button class="btn btn-sm btn-outline-primary py-0">✍ Signer</button>
                            </form>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($historique)): ?><tr><td colspan="7" class="text-muted">Aucune décision pour le moment.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
