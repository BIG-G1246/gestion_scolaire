<?php
// app/views/notes/bulletin.php
// Variables : voir NoteController::donneesBulletin() ($etudiant, $trimestre, $grille, $moyenne, $rang,
// $effectif, $mention, $decision, $moyennes, $moyenne_annuelle, $credits_total, $credits_acquis, $universite)
// Utilisée par le personnel ET par l'espace étudiant (est_etudiant() change les liens).
$base_lien = est_etudiant() ? "action=mon_bulletin" : "action=bulletin&amp;id=" . (int) $etudiant["id"];
$cycle   = $etudiant["cycle"];
$periode = libelle_periode($cycle, $trimestre, $etudiant["classe"]);
$code    = fonction_disponible("verification") ? code_verification($etudiant["matricule"], $trimestre, $moyenne) : null;
$nom_pdf = "Bulletin_" . $etudiant["matricule"] . "_" . libelle_periode($cycle, $trimestre, $etudiant["classe"], true) . ".pdf";
ob_start();
?>
<style>
    /* À l'impression : on cache le menu, les boutons, le pied de page et le message flash. */
    @media print {
        nav, footer, aside, .no-print, .alert { display: none !important; }
        .avec-menu { margin-left: 0 !important; }
        body { background: #fff !important; }
        .card { box-shadow: none !important; border: 1px solid #000 !important; }
    }
    .bulletin { position: relative; overflow: hidden; }
    .bulletin .filigrane { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
        font-size: 5rem; font-weight: 800; color: rgba(220, 53, 69, .12); transform: rotate(-30deg); pointer-events: none; }
    .bulletin .entete-pays { font-size: .8rem; letter-spacing: .05em; }
    /* Signatures : "multiply" fait disparaître le fond blanc d'une signature scannée ; le cachet chevauche la signature. */
    .signatures .zone-sig { position: relative; height: 90px; width: 220px; max-width: 100%; }
    .signatures .col-6:first-child .zone-sig { margin-right: auto; }
    .signatures .img-sig { position: absolute; bottom: 0; max-height: 70px; max-width: 200px; mix-blend-mode: multiply; }
    .signatures .col-6:first-child .img-sig { left: 0; }
    .signatures .col-6:last-child .img-sig { right: 0; }
    .signatures .img-cachet { position: absolute; right: 70px; top: 0; max-height: 90px; max-width: 110px;
        opacity: .85; transform: rotate(-12deg); mix-blend-mode: multiply; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <ul class="nav nav-pills">
        <?php foreach (periodes($cycle, $etudiant["classe"]) as $t => $libelle): ?>
            <li class="nav-item">
                <a class="nav-link <?= $t === $trimestre ? "active" : "" ?>" href="<?= BASE_URL ?>/index.php?<?= $base_lien ?>&amp;t=<?= $t ?>"><?= e($libelle) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!est_etudiant()): ?>
            <a href="<?= BASE_URL ?>/index.php?action=notes&amp;id=<?= (int) $etudiant["id"] ?>&amp;t=<?= (int) $trimestre ?>" class="btn btn-outline-primary">✏️ Saisir les notes</a>
            <?php if (fonction_disponible("parents") && $moyenne !== null):
                $msg = "Bonjour " . ($etudiant["parent_nom"] ?? "") . ", " . NOM_ECOLE . " vous informe que le bulletin du "
                     . mb_strtolower($periode) . " de " . $etudiant["prenom"] . " " . $etudiant["nom"] . " (" . $etudiant["classe"] . ") est disponible. "
                     . "Moyenne : " . note_fr($moyenne) . "/20" . ($rang !== null ? ", rang " . $rang . "/" . $effectif : "") . ". " . $decision["texte"] . ".";
                $wa = lien_whatsapp($etudiant["parent_tel"] ?? null, $msg); ?>
                <?php if ($wa !== null): ?>
                    <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-outline-success"
                       title="Ouvre WhatsApp avec le message prêt à envoyer au parent">📲 Prévenir le parent</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/index.php?action=modifier&amp;id=<?= (int) $etudiant["id"] ?>" class="btn btn-outline-secondary" title="Ajoutez le téléphone du parent dans la fiche">📲 Parent : ajouter un numéro</a>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" data-imprimer>🖨️ Imprimer</button>
        <?php if (fonction_disponible("pdf")): ?>
            <button type="button" class="btn btn-success" id="btn-pdf">⬇️ Télécharger le PDF</button>
        <?php endif; ?>
    </div>
</div>
<?php if (!fonction_disponible("pdf")): ?>
    <p class="small text-muted no-print">Pour un PDF : « Imprimer », puis choisissez <strong>Enregistrer au format PDF</strong>. (Téléchargement direct du PDF : édition Premium.)</p>
<?php endif; ?>

<div class="card shadow-sm border-0 mx-auto bulletin" style="max-width: 820px;" id="bulletin">
    <?php if (edition() === "demo"): ?><div class="filigrane">DÉMO</div><?php endif; ?>
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3 gap-3">
            <div class="entete-pays text-uppercase">
                <strong>République du Congo</strong><br>
                <span class="text-muted">Unité * Travail * Progrès</span><br>
                <?= $universite ? "Enseignement supérieur" : "Enseignement général" ?>
            </div>
            <div class="text-end">
                <div class="fw-bold" style="color: #0b3d91;">🎓 <?= e(NOM_ECOLE) ?></div>
                <small class="text-muted"><?= e(VILLE_ECOLE) ?></small>
            </div>
        </div>
        <div class="text-center mb-3">
            <h1 class="h4 mb-0"><?= $universite ? "Relevé de notes" : "Bulletin de notes" ?> : <?= e(mb_strtolower($periode)) ?></h1>
            <small class="text-muted"><?= $universite ? "Année universitaire" : "Année scolaire" ?> <?= e(annee_scolaire()) ?></small>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-sm-6"><span class="text-muted">Nom :</span> <strong><?= e($etudiant["nom"] . " " . $etudiant["prenom"]) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted">Matricule :</span> <strong><?= e($etudiant["matricule"]) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted"><?= $universite ? "Parcours" : "Classe" ?> :</span> <strong><?= $etudiant["classe"] !== null ? e($etudiant["classe"]) : "Non affecté" ?></strong></div>
            <?php if ($rang !== null): ?>
                <div class="col-sm-6"><span class="text-muted">Rang :</span> <strong><?= (int) $rang ?><?= $rang === 1 ? "er" : "e" ?> sur <?= (int) $effectif ?></strong></div>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-3">
                <thead class="table-light">
                    <tr>
                        <th><?= $universite ? "Unité d'enseignement (UE)" : "Matière" ?></th>
                        <th class="text-center"><?= $universite ? "Crédits" : "Coef." ?></th>
                        <th class="text-center"><?= $universite ? "Session normale" : "Note / 20" ?></th>
                        <?php if ($universite): ?><th class="text-center">Rattrapage</th><th class="text-center">Note retenue</th><?php endif; ?>
                        <th class="text-center"><?= $universite ? "Résultat" : "Note × coef." ?></th>
                        <th>Appréciation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $total_coef = 0; $total_points = 0.0; ?>
                    <?php foreach ($grille as $ligne): ?>
                        <?php
                        $normale = $ligne["valeur"] === null ? null : (float) $ligne["valeur"];
                        $ratt = ($ligne["rattrapage"] ?? null) === null ? null : (float) $ligne["rattrapage"];
                        $note = $normale === null ? null : max($normale, $ratt ?? 0);
                        $coef = (int) $ligne["coefficient"];
                        if ($note !== null) {
                            $total_coef   += $coef;
                            $total_points += $note * $coef;
                        }
                        ?>
                        <tr>
                            <td><?= e($ligne["matiere"]) ?></td>
                            <td class="text-center"><?= $coef ?></td>
                            <td class="text-center <?= $normale !== null && $normale < 10 ? "text-danger fw-semibold" : "" ?>"><?= note_fr($normale) ?></td>
                            <?php if ($universite): ?>
                                <td class="text-center"><?= note_fr($ratt) ?></td>
                                <td class="text-center fw-semibold"><?= note_fr($note) ?></td>
                                <td class="text-center">
                                    <?php if ($note === null): ?>—
                                    <?php elseif ($note >= 10): ?><span class="badge text-bg-success">UE acquise</span>
                                    <?php elseif ($moyenne !== null && $moyenne >= 10): ?><span class="badge text-bg-info">Compensée</span>
                                    <?php else: ?><span class="badge text-bg-danger">Non acquise</span><?php endif; ?>
                                </td>
                            <?php else: ?>
                                <td class="text-center"><?= $note === null ? "—" : note_fr($note * $coef) ?></td>
                            <?php endif; ?>
                            <td class="small"><?= e(appreciation($note)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th>Total (<?= $universite ? "UE notées" : "matières notées" ?>)</th>
                        <th class="text-center"><?= (int) $total_coef ?></th>
                        <th colspan="<?= $universite ? 3 : 1 ?>"></th>
                        <th class="text-center"><?= $universite ? (int) $credits_acquis . " / " . (int) $credits_total . " crédits" : note_fr($total_points) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="row g-2 p-3 rounded mx-0" style="background: #eef3fb;">
            <div class="col-6 col-md-3">
                <div class="text-muted small">Moyenne <?= $universite ? "du semestre" : "du trimestre" ?></div>
                <div class="fs-3 fw-bold" style="color: #0b3d91;"><?= note_fr($moyenne) ?> <small class="fs-6 text-muted">/ 20</small></div>
            </div>
            <div class="col-6 col-md-3">
                <?php if ($universite): ?>
                    <div class="text-muted small">Crédits acquis</div>
                    <div class="fs-4 fw-bold"><?= (int) $credits_acquis ?> / <?= (int) $credits_total ?></div>
                <?php else: ?>
                    <div class="text-muted small">Moyenne annuelle (provisoire)</div>
                    <div class="fs-4 fw-bold"><?= note_fr($moyenne_annuelle) ?></div>
                    <div class="small text-muted"><?php foreach ($moyennes as $p => $m): ?>T<?= $p ?> : <?= note_fr($m) ?> &nbsp;<?php endforeach; ?></div>
                <?php endif; ?>
            </div>
            <div class="col-6 col-md-2">
                <div class="text-muted small">Mention</div>
                <span class="badge fs-6 text-bg-<?= e($mention["couleur"]) ?>"><?= e($mention["texte"]) ?></span>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small"><?= $universite ? "Décision du jury" : "Décision du conseil de classe" ?></div>
                <span class="badge text-wrap text-start fs-6 text-bg-<?= e($decision["couleur"]) ?>"><?= e($decision["texte"]) ?></span>
            </div>
        </div>

        <?php
        // Signatures : images copiées au moment où le directeur a validé et signé la demande.
        $sig_second = url_signature($signature["sig_second"] ?? null);
        $sig_dir    = url_signature($signature["sig_directeur"] ?? null);
        $sig_cachet = url_signature($signature["sig_cachet"] ?? null);
        ?>
        <div class="row mt-4 small signatures">
            <div class="col-6">
                <?= e(libelle_second_signataire($cycle)) ?>
                <div class="zone-sig">
                    <?php if ($sig_second !== null): ?><img src="<?= e($sig_second) ?>" alt="Signature" class="img-sig"><?php else: ?><br>…………………………<?php endif; ?>
                </div>
                <?php if (!empty($signature["sig_second_nom"])): ?><strong><?= e($signature["sig_second_nom"]) ?></strong><?php endif; ?>
            </div>
            <div class="col-6 text-end">
                <?= $universite ? "Le directeur des études" : "Le chef d'établissement" ?>
                <div class="zone-sig ms-auto">
                    <?php if ($sig_cachet !== null): ?><img src="<?= e($sig_cachet) ?>" alt="Cachet de l'établissement" class="img-cachet"><?php endif; ?>
                    <?php if ($sig_dir !== null): ?><img src="<?= e($sig_dir) ?>" alt="Signature du directeur" class="img-sig"><?php else: ?><br>…………………………<?php endif; ?>
                </div>
                <?php if (!empty($signature["sig_directeur_nom"])): ?><strong><?= e($signature["sig_directeur_nom"]) ?></strong><?php endif; ?>
            </div>
        </div>
        <?php if ($signature !== null): ?>
            <p class="small text-success mt-2 mb-0">✅ Bulletin validé et signé par la direction le <?= e(date_heure_fr($signature["signe_le"])) ?>.</p>
        <?php elseif (!est_etudiant()): ?>
            <p class="small text-muted mt-2 mb-0 no-print">Pas encore signé : la signature et le cachet apparaissent quand le directeur valide la demande de bulletin de l'étudiant.</p>
        <?php endif; ?>

        <p class="text-muted small mt-3 mb-0">
            Édité le <?= date("d/m/Y") ?>. Moyenne = somme (note × <?= $universite ? "crédits" : "coefficient" ?>) ÷ somme des <?= $universite ? "crédits" : "coefficients" ?> notés.
            <?php if ($universite): ?>La meilleure note entre session normale et rattrapage est retenue. Semestre validé si moyenne ≥ 10 (compensation entre UE).<?php endif; ?>
            <?php if ($code !== null): ?>
                <br>🔒 Code de vérification : <strong><?= e($code) ?></strong> — à contrôler sur le portail public des résultats.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if (fonction_disponible("pdf")): ?>
    <!-- html2pdf.js (Premium) : transforme le bloc #bulletin en vrai fichier PDF, dans le navigateur. -->
    <script src="<?= BASE_URL ?>/js/html2pdf.bundle.min.js?v=<?= VERSION_APPLICATION ?>"></script>
    <script <?= nonce_attr() ?>>
        document.getElementById("btn-pdf").addEventListener("click", function () {
            html2pdf().set({
                margin: 8,
                filename: <?= json_encode($nom_pdf) ?>,
                image: { type: "jpeg", quality: 0.95 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: "mm", format: "a4", orientation: "portrait" }
            }).from(document.getElementById("bulletin")).save();
        });
    </script>
<?php endif; ?>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
