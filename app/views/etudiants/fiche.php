<?php
// app/views/etudiants/fiche.php : fiche complète d'un étudiant (lecture seule).
// Variables : $titre, $etudiant, $resultats (période => données du bulletin), $frais, $paiements, $demandes, $cours, $semestre
$id = (int) $etudiant["id"];
$universite = $etudiant["cycle"] === "universite";
$reste = max(0, $frais["dus"] - $frais["paye"]);
$ligne = fn(string $lib, ?string $val) => '<div class="col-sm-6 col-lg-4"><div class="text-muted small">' . e($lib) . '</div><div class="fw-semibold">' . ($val !== null && $val !== "" ? e($val) : '<span class="text-muted">—</span>') . '</div></div>';
ob_start();
?>
<nav aria-label="fil d'Ariane" class="mb-2 d-print-none">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php?action=liste">Étudiants</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($titre) ?></li>
    </ol>
</nav>

<!-- En-tête : photo, nom, statut et boutons d'action -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <?php if (!empty($etudiant["photo"])): ?>
            <img src="<?= e(url_photo($etudiant["photo"])) ?>" alt="" class="rounded-circle" style="width:88px;height:88px;object-fit:cover;">
        <?php else: ?>
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold fs-3" style="width:88px;height:88px;background:#0b3d91;">
                <?= e(mb_strtoupper(mb_substr($etudiant["prenom"], 0, 1) . mb_substr($etudiant["nom"], 0, 1))) ?>
            </span>
        <?php endif; ?>
        <div class="flex-grow-1">
            <h1 class="h3 mb-1"><?= e($etudiant["nom"] . " " . $etudiant["prenom"]) ?></h1>
            <div class="text-muted"><?= e($etudiant["matricule"]) ?> · <?= e($etudiant["classe"] ?? "Non affecté") ?> · <?= e(libelle_cycle($etudiant["cycle"])) ?></div>
            <div class="mt-1"><?= badge_statut($etudiant["statut"]) ?>
                <span class="badge <?= $etudiant["mdp_hash"] !== null ? "text-bg-dark" : "text-bg-light border" ?>"><?= $etudiant["mdp_hash"] !== null ? "🔑 Accès espace étudiant" : "Pas d'accès à l'espace étudiant" ?></span></div>
        </div>
        <div class="d-flex flex-wrap gap-2 d-print-none">
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/index.php?action=modifier&amp;id=<?= $id ?>">✏️ Modifier</a>
            <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/index.php?action=notes&amp;id=<?= $id ?>">Notes</a>
            <a class="btn btn-outline-success" href="<?= BASE_URL ?>/index.php?action=bulletin&amp;id=<?= $id ?>">Bulletin</a>
            <?php if (est_admin()): ?>
                <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/index.php?action=acces&amp;id=<?= $id ?>">🔑 Accès</a>
            <?php endif; ?>
            <button type="button" class="btn btn-primary" data-imprimer>🖨️ Imprimer la fiche</button>
        </div>
    </div>
</div>

<?php if ($code_portail !== null && fonction_disponible("portail")): ?>
    <!-- Code d'accès au portail public des résultats (version 7) : à remettre à l'élève ou au parent -->
    <div class="alert alert-info d-flex flex-wrap align-items-center gap-3">
        <div class="flex-grow-1">
            🔐 <strong>Code d'accès aux résultats en ligne :</strong>
            <span class="font-monospace fs-5 fw-bold ms-1"><?= e($code_portail) ?></span>
            <div class="small">À remettre à l'élève ou au parent avec le matricule. Sans ce code, personne ne peut voir ses résultats sur le portail.</div>
        </div>
        <form method="post" action="<?= BASE_URL ?>/index.php?action=code_portail_renouveler" class="d-print-none"
              data-confirmer="Créer un nouveau code ? L'ancien ne fonctionnera plus.">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-sm btn-outline-primary">Nouveau code</button>
        </form>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Identité -->
    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">🪪 Identité et inscription</div>
            <div class="card-body row g-3">
                <?= $ligne("Nom", $etudiant["nom"]) ?>
                <?= $ligne("Prénom", $etudiant["prenom"]) ?>
                <?= $ligne("Sexe", $etudiant["sexe"] === "Feminin" ? "Féminin" : $etudiant["sexe"]) ?>
                <?= $ligne("Téléphone", $etudiant["tel"]) ?>
                <?= $ligne("E-mail", $etudiant["email"]) ?>
                <?= $ligne($universite ? "Filière" : "Classe", $universite ? ($etudiant["filiere"] ?? $etudiant["classe"]) : $etudiant["classe"]) ?>
                <?= $ligne("Inscrit le", date_fr($etudiant["inscrit_le"])) ?>
                <?= $ligne("Inscrit par", $etudiant["inscrit_par"]) ?>
                <?= $ligne("Validé par", $etudiant["valide_par"] ? $etudiant["valide_par"] . " le " . date_fr($etudiant["valide_le"]) : null) ?>
                <?php if ($etudiant["statut"] === "refuse"): ?>
                    <div class="col-12"><div class="alert alert-danger py-2 mb-0">Motif du refus : <?= e($etudiant["motif_refus"]) ?></div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Parent -->
    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">👨‍👩‍👧 Parent ou tuteur</div>
            <div class="card-body row g-3">
                <?= $ligne("Nom", $etudiant["parent_nom"]) ?>
                <?= $ligne("Téléphone", $etudiant["parent_tel"]) ?>
                <?= $ligne("E-mail", $etudiant["parent_email"]) ?>
                <?php if (!empty($etudiant["parent_tel"])): ?>
                    <div class="col-12 d-print-none">
                        <a class="btn btn-sm btn-outline-success" href="tel:<?= e(preg_replace('/[^\d+]/', "", $etudiant["parent_tel"])) ?>">📞 Appeler</a>
                        <?php $wa = lien_whatsapp($etudiant["parent_tel"], "Bonjour, " . NOM_ECOLE . " au sujet de " . $etudiant["prenom"] . " " . $etudiant["nom"] . " : "); ?>
                        <?php if ($wa !== null): ?><a class="btn btn-sm btn-outline-success" target="_blank" rel="noopener" href="<?= e($wa) ?>">📲 WhatsApp</a><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Frais de scolarité -->
    <div class="col-12">
        <div class="card border-0 shadow-sm <?= $reste > 0 ? "border-start border-4 border-warning" : "" ?>">
            <div class="card-header bg-white fw-semibold">💰 Frais de scolarité <?= e(annee_scolaire()) ?></div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-4 mb-2">
                    <div><div class="text-muted small">Total de l'année</div><div class="fw-bold"><?= e(fcfa($frais["annuels"])) ?></div>
                        <div class="small text-muted">Inscription <?= e(fcfa((int) $etudiant["frais_inscription"])) ?> + <?= (int) $etudiant["nb_mensualites"] ?> × <?= e(fcfa((int) $etudiant["frais_mensuel"])) ?></div></div>
                    <div><div class="text-muted small">Dû à ce jour</div><div class="fw-bold"><?= e(fcfa($frais["dus"])) ?></div></div>
                    <div><div class="text-muted small">Payé</div><div class="fw-bold text-success"><?= e(fcfa($frais["paye"])) ?></div></div>
                    <div><div class="text-muted small">Reste à payer</div><div class="fw-bold <?= $reste > 0 ? "text-danger" : "text-success" ?>"><?= $reste > 0 ? e(fcfa($reste)) : "À jour ✅" ?></div></div>
                </div>
                <?php if (est_admin()): ?>
                    <div class="table-responsive"><table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Motif</th><th class="text-end">Montant</th><th>Saisi par</th></tr></thead>
                        <tbody>
                            <?php foreach ($paiements as $pm): ?>
                                <tr><td><?= e(date_fr($pm["date_mvt"])) ?></td><td><?= e($pm["motif"]) ?></td><td class="text-end"><?= e(fcfa((int) $pm["montant"])) ?></td><td><?= e($pm["cree_par"]) ?></td></tr>
                            <?php endforeach; ?>
                            <?php if (empty($paiements)): ?><tr><td colspan="4" class="text-muted">Aucun paiement enregistré dans la caisse.</td></tr><?php endif; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Résultats par période -->
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">📊 Résultats <?= $universite ? "par semestre" : "par trimestre" ?></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">Période</th><th class="text-center">Moyenne</th><th class="text-center">Rang</th><th>Mention</th><th><?= $universite ? "Décision du jury" : "Décision du conseil" ?></th><?php if ($universite): ?><th class="text-center">Crédits</th><?php endif; ?><th>Bulletin demandé</th><th class="d-print-none"></th></tr></thead>
                    <tbody>
                    <?php foreach ($resultats as $p => $r): $dem = $demandes[$p] ?? null; ?>
                        <tr>
                            <td class="ps-3 fw-semibold"><?= e(libelle_periode($etudiant["cycle"], $p, $etudiant["classe"])) ?></td>
                            <td class="text-center fw-bold"><?= note_fr($r["moyenne"]) ?></td>
                            <td class="text-center"><?= $r["rang"] !== null ? (int) $r["rang"] . ($r["rang"] === 1 ? "er" : "e") . " / " . (int) $r["effectif"] : "—" ?></td>
                            <td><span class="badge text-bg-<?= e($r["mention"]["couleur"]) ?>"><?= e($r["mention"]["texte"]) ?></span></td>
                            <td><span class="badge text-wrap text-bg-<?= e($r["decision"]["couleur"]) ?>"><?= e($r["decision"]["texte"]) ?></span></td>
                            <?php if ($universite): ?><td class="text-center"><?= (int) $r["credits_acquis"] ?> / <?= (int) $r["credits_total"] ?></td><?php endif; ?>
                            <td><?= $dem !== null ? badge_statut($dem["statut"]) : '<span class="text-muted small">Non</span>' ?></td>
                            <td class="text-end text-nowrap d-print-none pe-3">
                                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/index.php?action=notes&amp;id=<?= $id ?>&amp;t=<?= $p ?>">Notes</a>
                                <a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>/index.php?action=bulletin&amp;id=<?= $id ?>&amp;t=<?= $p ?>">Bulletin</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php $derniere = array_filter($resultats, fn($r) => $r["moyenne"] !== null); $derniere = end($derniere); ?>
            <?php if ($derniere): ?>
                <!-- Détail des notes de la dernière période notée -->
                <div class="card-body border-top">
                    <h2 class="h6">Notes du <?= e(mb_strtolower(libelle_periode($etudiant["cycle"], $derniere["trimestre"], $etudiant["classe"]))) ?></h2>
                    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2">
                        <?php foreach ($derniere["grille"] as $g): $n = $g["valeur"] === null ? null : max((float) $g["valeur"], (float) ($g["rattrapage"] ?? 0)); ?>
                            <div class="col"><div class="border rounded p-2 h-100 small">
                                <div class="text-truncate" title="<?= e($g["matiere"]) ?>"><?= e($g["matiere"]) ?></div>
                                <strong class="<?= $n !== null && $n < 10 ? "text-danger" : "" ?>"><?= note_fr($n) ?></strong>
                                <span class="text-muted">· <?= $universite ? (int) $g["coefficient"] . " cr." : "coef " . (int) $g["coefficient"] ?></span>
                            </div></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Emploi du temps -->
    <div class="col-12 d-print-none">
        <h2 class="h5">🗓️ Emploi du temps<?= $semestre !== null ? " (" . e(mb_strtolower(libelle_periode("universite", $semestre, $etudiant["classe"]))) . ")" : "" ?></h2>
        <?php if ($etudiant["classe_id"] === null): ?>
            <div class="alert alert-info">L'étudiant n'est affecté à aucune classe.</div>
        <?php else: ?>
            <?php $peut_supprimer = false; $classe_id = (int) $etudiant["classe_id"]; require RACINE . "/app/views/planning/_grille.php"; ?>
        <?php endif; ?>
    </div>
</div>
<?php
$contenu = ob_get_clean();
require RACINE . "/app/views/layout.php";
