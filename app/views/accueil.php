<?php
/**
 * Page d'accueil publique (visiteurs non connectés).
 * Présente l'application : fonctionnement, espaces (onglets), système scolaire congolais, éditions.
 * Couleur principale : bleu de l'école. Rappel du drapeau du Congo-Brazzaville (vert, jaune, rouge en diagonale).
 * Aucun <script> dans la page : les onglets et l'accordéon utilisent Bootstrap (data-bs-toggle), autorisé par la CSP.
 */
$nom_ecole = NOM_ECOLE !== "Mon établissement" ? NOM_ECOLE : "Gestion Scolaire";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<?php
    // Titre : environ 60 caractères au plus (au-delà, Google le coupe). Description : environ 155 caractères.
    $seo = [
        "titre"       => "Gestion scolaire au Congo | " . $nom_ecole,
        "description" => "Inscriptions, notes, bulletins signés, paiements en FCFA et résultats en ligne : l'application de gestion scolaire des écoles du Congo-Brazzaville.",
        "action"      => "",
        "indexer"     => true,
    ];
    ?>
    <title><?= e($seo["titre"]) ?></title>
<?= balises_seo($seo) ?>
    <link href="<?= BASE_URL ?>/css/bootstrap.min.css?v=<?= VERSION_APPLICATION ?>" rel="stylesheet">
    <style>
        :root {
            --bleu: #0b3d91; --bleu-fonce: #062a66; --bleu-clair: #e8f0fd;
            --vert-congo: #009543; --jaune-congo: #fbde4a; --rouge-congo: #dc241f;
        }
        html { scroll-behavior: smooth; }
        body { color: #1d2433; }
        .texte-bleu { color: var(--bleu); }
        .fond-bleu-clair { background: var(--bleu-clair); }

        /* Bande tricolore du drapeau, en diagonale (vert, jaune, rouge) */
        .bande-congo { height: 6px; background: linear-gradient(110deg, var(--vert-congo) 0 40%, var(--jaune-congo) 40% 60%, var(--rouge-congo) 60% 100%); }

        /* Barre de navigation */
        .nav-accueil { background: rgba(6, 42, 102, .97); backdrop-filter: blur(6px); }
        .nav-accueil .nav-link { color: rgba(255,255,255,.85); }
        .nav-accueil .nav-link:hover { color: #fff; }

        /* Bandeau principal */
        .hero { position: relative; overflow: hidden; color: #fff;
                background: radial-gradient(circle at 85% 15%, #1e6bd6 0, transparent 45%), linear-gradient(135deg, var(--bleu-fonce), var(--bleu)); }
        .hero::after { /* rappel du drapeau en diagonale, en bas à droite */
            content: ""; position: absolute; right: -120px; bottom: -120px; width: 420px; height: 420px; opacity: .22;
            background: linear-gradient(135deg, var(--vert-congo) 0 42%, var(--jaune-congo) 42% 58%, var(--rouge-congo) 58% 100%);
            transform: rotate(8deg); border-radius: 2rem; }
        .hero .badge-congo { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.25); }
        .drapeau { display: inline-block; width: 28px; height: 18px; border-radius: 3px; vertical-align: -3px;
                   background: linear-gradient(135deg, var(--vert-congo) 0 42%, var(--jaune-congo) 42% 58%, var(--rouge-congo) 58% 100%); }
        .btn-jaune { background: var(--jaune-congo); color: var(--bleu-fonce); font-weight: 600; border: 0; }
        .btn-jaune:hover { background: #ffe873; color: var(--bleu-fonce); }

        /* Carte "aperçu de bulletin" dans le bandeau */
        .apercu { background: #fff; color: #1d2433; border-radius: 1rem; box-shadow: 0 1.5rem 3rem rgba(0,0,0,.3); position: relative; z-index: 1; }
        .apercu .ligne { display: flex; justify-content: space-between; padding: .45rem 0; border-bottom: 1px dashed #dde3ee; font-size: .92rem; }

        /* Chiffres clés */
        .chiffre { font-size: 2.2rem; font-weight: 800; color: var(--bleu); line-height: 1; }

        /* Étapes "comment ça marche" */
        .etape { border: 0; border-top: 4px solid var(--bleu); transition: transform .2s; }
        .etape:hover { transform: translateY(-4px); }
        .numero { width: 2.6rem; height: 2.6rem; border-radius: 50%; background: var(--bleu); color: #fff;
                  display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }

        /* Onglets des espaces */
        .onglets .nav-link { color: var(--bleu); font-weight: 600; border-radius: 2rem; padding: .6rem 1.2rem; }
        .onglets .nav-link.active { background: var(--bleu); color: #fff; }
        .liste-coche li { padding: .35rem 0 .35rem 1.8rem; position: relative; }
        .liste-coche li::before { content: "✔"; position: absolute; left: 0; color: var(--vert-congo); font-weight: 700; }

        /* Cycles du système congolais */
        .cycle { border: 0; border-left: 5px solid var(--bleu); }
        .cycle.vert { border-left-color: var(--vert-congo); }
        .cycle.jaune { border-left-color: #e0b800; }
        .cycle.rouge { border-left-color: var(--rouge-congo); }

        /* Éditions */
        .edition.mise-en-avant { border: 2px solid var(--bleu); transform: scale(1.03); }

        .pied { background: var(--bleu-fonce); color: rgba(255,255,255,.8); }
        .pied a { color: #fff; }
        section { scroll-margin-top: 70px; }
    </style>
</head>
<body>

<div class="bande-congo"></div>

<!-- ===== Navigation ===== -->
<nav class="navbar navbar-expand-lg navbar-dark nav-accueil sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#haut">🎓 <?= e($nom_ecole) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuAccueil"
                aria-controls="menuAccueil" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuAccueil">
            <ul class="navbar-nav ms-auto me-lg-3">
                <li class="nav-item"><a class="nav-link" href="#fonctionnement">Comment ça marche</a></li>
                <li class="nav-item"><a class="nav-link" href="#espaces">Les espaces</a></li>
                <li class="nav-item"><a class="nav-link" href="#congo">Système congolais</a></li>
                <li class="nav-item"><a class="nav-link" href="#editions">Éditions</a></li>
                <li class="nav-item"><a class="nav-link" href="#questions">Questions</a></li>
            </ul>
            <a href="<?= BASE_URL ?>/index.php?action=connexion" class="btn btn-jaune">Se connecter</a>
        </div>
    </div>
</nav>

<!-- ===== Bandeau principal ===== -->
<header class="hero py-5" id="haut">
    <div class="container py-lg-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6" style="position: relative; z-index: 1;">
                <span class="badge badge-congo rounded-pill px-3 py-2 mb-3"><span class="drapeau me-2"></span>Conçue au Congo-Brazzaville, pour ses écoles</span>
                <h1 class="display-5 fw-bold mb-3">La gestion de votre école, simple, sûre et en ligne.</h1>
                <p class="lead mb-4 opacity-75">
                    Inscriptions, notes, bulletins signés, paiements en FCFA, emplois du temps et résultats publiés pour les parents :
                    tout le collège, le lycée et l'université réunis dans une seule application.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/index.php?action=connexion" class="btn btn-jaune btn-lg px-4">Se connecter</a>
                    <?php if (fonction_disponible("portail")): ?>
                        <a href="<?= BASE_URL ?>/index.php?action=resultats" class="btn btn-outline-light btn-lg px-4">📢 Voir les résultats</a>
                    <?php endif; ?>
                    <a href="#fonctionnement" class="btn btn-link text-white btn-lg">Comment ça marche ↓</a>
                </div>
            </div>
            <div class="col-lg-5 offset-lg-1">
                <div class="apercu p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <div class="small text-muted">Bulletin du 1er trimestre</div>
                            <div class="fw-bold">Terminale C · Série scientifique</div>
                        </div>
                        <span class="drapeau"></span>
                    </div>
                    <div class="ligne"><span>Mathématiques <small class="text-muted">(coef 5)</small></span><strong>15,50</strong></div>
                    <div class="ligne"><span>Sciences physiques <small class="text-muted">(coef 5)</small></span><strong>14,00</strong></div>
                    <div class="ligne"><span>SVT <small class="text-muted">(coef 2)</small></span><strong>13,25</strong></div>
                    <div class="ligne"><span>Français <small class="text-muted">(coef 3)</small></span><strong>12,00</strong></div>
                    <div class="d-flex justify-content-between align-items-center mt-3 p-2 rounded-3 fond-bleu-clair">
                        <span class="fw-semibold texte-bleu">Moyenne : 14,12 / 20</span>
                        <span class="badge bg-success">Mention Bien · 3e / 42</span>
                    </div>
                    <div class="small text-muted mt-2">✍️ Signé et cacheté par le directeur</div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- ===== Chiffres clés ===== -->
<section class="py-4 border-bottom bg-white">
    <div class="container">
        <div class="row text-center g-3">
            <div class="col-6 col-md-3"><div class="chiffre">3</div><div class="text-muted small">espaces : directeur, secrétaire, étudiant</div></div>
            <div class="col-6 col-md-3"><div class="chiffre">44</div><div class="text-muted small">classes du collège à la licence</div></div>
            <div class="col-6 col-md-3"><div class="chiffre">FCFA</div><div class="text-muted small">frais et caisse dans la monnaie locale</div></div>
            <div class="col-6 col-md-3"><div class="chiffre">24h/24</div><div class="text-muted small">résultats consultables par les parents</div></div>
        </div>
    </div>
</section>

<!-- ===== Comment ça marche ===== -->
<section class="py-5 bg-light" id="fonctionnement">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold texte-bleu">Comment ça marche ?</h2>
            <p class="text-muted mb-0">Du premier jour d'inscription jusqu'aux résultats, en quatre étapes.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card etape h-100 shadow-sm"><div class="card-body p-4">
                    <span class="numero mb-3">1</span>
                    <h3 class="h5 fw-bold">Inscription</h3>
                    <p class="text-muted mb-0">La secrétaire enregistre l'élève (photo, classe, parent) et encaisse les frais d'inscription en FCFA.</p>
                </div></div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card etape h-100 shadow-sm"><div class="card-body p-4">
                    <span class="numero mb-3">2</span>
                    <h3 class="h5 fw-bold">Validation</h3>
                    <p class="text-muted mb-0">Le directeur valide l'inscription. L'élève reçoit son matricule et ses accès à son espace personnel.</p>
                </div></div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card etape h-100 shadow-sm"><div class="card-body p-4">
                    <span class="numero mb-3">3</span>
                    <h3 class="h5 fw-bold">Notes et bulletins</h3>
                    <p class="text-muted mb-0">Les notes sont saisies par trimestre (ou semestre). Moyennes, coefficients, rangs et mentions sont calculés automatiquement.</p>
                </div></div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card etape h-100 shadow-sm"><div class="card-body p-4">
                    <span class="numero mb-3">4</span>
                    <h3 class="h5 fw-bold">Résultats publiés</h3>
                    <p class="text-muted mb-0">Le directeur publie les résultats. Parents et élèves les consultent en ligne avec le matricule et un code d'accès.</p>
                </div></div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Les espaces (onglets) ===== -->
<section class="py-5 bg-white" id="espaces">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold texte-bleu">Un espace pour chacun</h2>
            <p class="text-muted mb-0">Chaque personne ne voit que ce qui la concerne. Choisissez un onglet.</p>
        </div>

        <ul class="nav nav-pills onglets justify-content-center flex-wrap gap-2 mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="onglet-directeur" data-bs-toggle="pill" data-bs-target="#panneau-directeur" type="button" role="tab" aria-controls="panneau-directeur" aria-selected="true">👔 Directeur</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="onglet-secretaire" data-bs-toggle="pill" data-bs-target="#panneau-secretaire" type="button" role="tab" aria-controls="panneau-secretaire" aria-selected="false">🗂️ Secrétaire</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="onglet-etudiant" data-bs-toggle="pill" data-bs-target="#panneau-etudiant" type="button" role="tab" aria-controls="panneau-etudiant" aria-selected="false">🎒 Élève / Étudiant</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="onglet-parents" data-bs-toggle="pill" data-bs-target="#panneau-parents" type="button" role="tab" aria-controls="panneau-parents" aria-selected="false">👨‍👩‍👧 Parents</button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="panneau-directeur" role="tabpanel" aria-labelledby="onglet-directeur" tabindex="0">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <h3 class="h4 fw-bold">Piloter tout l'établissement</h3>
                        <ul class="list-unstyled liste-coche">
                            <li>Tableau de bord : effectifs, paiements, tâches « à traiter »</li>
                            <li>Caisse : entrées et sorties en FCFA, journal des opérations</li>
                            <li>Validation des inscriptions et des demandes de bulletin</li>
                            <li>Signature et cachet numériques sur les bulletins</li>
                            <li>Publication des résultats par cycle et par période</li>
                            <li>Comptes du personnel, double authentification (2FA)</li>
                        </ul>
                    </div>
                    <div class="col-lg-6"><div class="p-4 rounded-4 fond-bleu-clair">
                        <p class="fw-semibold texte-bleu mb-1">Exemple</p>
                        <p class="mb-0">Le matin, le directeur ouvre son tableau de bord, voit 5 inscriptions à valider et 2 demandes de bulletin, et règle tout en quelques clics.</p>
                    </div></div>
                </div>
            </div>
            <div class="tab-pane fade" id="panneau-secretaire" role="tabpanel" aria-labelledby="onglet-secretaire" tabindex="0">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <h3 class="h4 fw-bold">Le travail de tous les jours</h3>
                        <ul class="list-unstyled liste-coche">
                            <li>Inscrire les élèves avec photo et informations du parent</li>
                            <li>Rechercher un élève par nom ou par classe (ex. « 3e », « 6e A »)</li>
                            <li>Voir chaque classe : effectif et liste des élèves</li>
                            <li>Saisir les notes et préparer les bulletins</li>
                            <li>Gérer les emplois du temps</li>
                            <li>Envoyer des rapports au directeur</li>
                        </ul>
                    </div>
                    <div class="col-lg-6"><div class="p-4 rounded-4 fond-bleu-clair">
                        <p class="fw-semibold texte-bleu mb-1">Exemple</p>
                        <p class="mb-0">Un parent arrive au secrétariat : en tapant « Terminale C », la secrétaire retrouve l'élève, vérifie ses paiements et l'état de son bulletin.</p>
                    </div></div>
                </div>
            </div>
            <div class="tab-pane fade" id="panneau-etudiant" role="tabpanel" aria-labelledby="onglet-etudiant" tabindex="0">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <h3 class="h4 fw-bold">Son école dans la poche</h3>
                        <ul class="list-unstyled liste-coche">
                            <li>Connexion avec son matricule, depuis un téléphone</li>
                            <li>Notes et bulletins de chaque trimestre ou semestre</li>
                            <li>Emploi du temps de sa classe</li>
                            <li>Rappels de paiement et notifications</li>
                            <li>Demande de bulletin en ligne</li>
                        </ul>
                    </div>
                    <div class="col-lg-6"><div class="p-4 rounded-4 fond-bleu-clair">
                        <p class="fw-semibold texte-bleu mb-1">Exemple</p>
                        <p class="mb-0">Un étudiant de L2 Génie logiciel consulte ses crédits LMD et sa session de rattrapage directement sur son téléphone.</p>
                    </div></div>
                </div>
            </div>
            <div class="tab-pane fade" id="panneau-parents" role="tabpanel" aria-labelledby="onglet-parents" tabindex="0">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <h3 class="h4 fw-bold">Suivre son enfant, sans se déplacer</h3>
                        <ul class="list-unstyled liste-coche">
                            <li>Résultats publiés consultables en ligne, sans compte</li>
                            <li>Accès protégé par le matricule et un code donné par l'école</li>
                            <li>Bulletin vérifiable par un code (édition Premium)</li>
                            <li>Message WhatsApp quand les résultats sortent (édition Premium)</li>
                        </ul>
                        <?php if (fonction_disponible("portail")): ?>
                            <a href="<?= BASE_URL ?>/index.php?action=resultats" class="btn btn-primary mt-2" style="background: var(--bleu); border-color: var(--bleu);">📢 Consulter les résultats</a>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-6"><div class="p-4 rounded-4 fond-bleu-clair">
                        <p class="fw-semibold texte-bleu mb-1">Exemple</p>
                        <p class="mb-0">Un parent à Pointe-Noire consulte le soir même les résultats de son fils inscrit à Brazzaville.</p>
                    </div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Système éducatif congolais ===== -->
<section class="py-5 bg-light" id="congo">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold texte-bleu"><span class="drapeau me-2"></span>Pensée pour le système congolais</h2>
            <p class="text-muted mb-0">Classes, séries, coefficients et examens de la République du Congo, déjà prêts à l'emploi.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card cycle vert h-100 shadow-sm"><div class="card-body p-4">
                    <h3 class="h5 fw-bold">🏫 Collège</h3>
                    <p class="text-muted">De la 6e à la 3e, en trimestres. Préparation au <strong>BEPC</strong>.</p>
                    <span class="badge text-bg-light">6e · 5e · 4e · 3e</span>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card cycle jaune h-100 shadow-sm"><div class="card-body p-4">
                    <h3 class="h5 fw-bold">📚 Lycée</h3>
                    <p class="text-muted">Seconde, Première, Terminale, séries <strong>A, C et D</strong>, coefficients par série. Préparation au <strong>BAC</strong>.</p>
                    <span class="badge text-bg-light">Série A · Série C · Série D</span>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card cycle rouge h-100 shadow-sm"><div class="card-body p-4">
                    <h3 class="h5 fw-bold">🎓 Université</h3>
                    <p class="text-muted">Licence <strong>LMD</strong> (L1 à L3) en semestres, crédits, sessions normale et de rattrapage.</p>
                    <span class="badge text-bg-light">Génie logiciel · Réseaux · Économie…</span>
                </div></div>
            </div>
        </div>
        <div class="row g-3 mt-2 text-center">
            <div class="col-md-4"><div class="p-3 bg-white rounded-3 shadow-sm">💰 Frais en <strong>FCFA</strong>, par classe et par mois</div></div>
            <div class="col-md-4"><div class="p-3 bg-white rounded-3 shadow-sm">📱 Fonctionne sur les <strong>téléphones</strong> et petites connexions</div></div>
            <div class="col-md-4"><div class="p-3 bg-white rounded-3 shadow-sm">🇫🇷 Entièrement en <strong>français</strong></div></div>
        </div>
    </div>
</section>

<!-- ===== Éditions ===== -->
<section class="py-5 bg-white" id="editions">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold texte-bleu">Trois éditions, selon la taille de l'école</h2>
            <p class="text-muted mb-0">Commencez avec la démo, passez à la version qui vous convient.</p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-md-4">
                <div class="card edition h-100 shadow-sm"><div class="card-body p-4">
                    <h3 class="h5 fw-bold">Démo</h3>
                    <p class="text-muted small">Pour découvrir et présenter</p>
                    <ul class="list-unstyled liste-coche small">
                        <li>Les 3 espaces complets</li>
                        <li>Jusqu'à 30 élèves</li>
                        <li>Bulletins avec filigrane « Démo »</li>
                    </ul>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card edition mise-en-avant h-100 shadow"><div class="card-body p-4">
                    <span class="badge rounded-pill mb-2" style="background: var(--bleu);">Recommandée</span>
                    <h3 class="h5 fw-bold">Finale</h3>
                    <p class="text-muted small">Pour une école complète</p>
                    <ul class="list-unstyled liste-coche small">
                        <li>Élèves illimités</li>
                        <li>Portail public des résultats</li>
                        <li>Programmes et coefficients modifiables</li>
                        <li>Bulletins signés et cachetés</li>
                    </ul>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card edition h-100 shadow-sm"><div class="card-body p-4">
                    <h3 class="h5 fw-bold">Premium</h3>
                    <p class="text-muted small">Pour aller plus loin</p>
                    <ul class="list-unstyled liste-coche small">
                        <li>Tout de la Finale</li>
                        <li>Bulletin PDF en un clic</li>
                        <li>Code de vérification anti-fraude</li>
                        <li>Parents prévenus par WhatsApp</li>
                        <li>Statistiques et graphiques avancés</li>
                    </ul>
                </div></div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Questions fréquentes ===== -->
<section class="py-5 bg-light" id="questions">
    <div class="container" style="max-width: 820px;">
        <h2 class="fw-bold texte-bleu text-center mb-4">Questions fréquentes</h2>
        <div class="accordion shadow-sm" id="faq">
            <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#q1" aria-expanded="true" aria-controls="q1">Comment un élève se connecte-t-il ?</button></h3>
                <div id="q1" class="accordion-collapse collapse show" data-bs-parent="#faq"><div class="accordion-body">Avec son <strong>matricule</strong> et le mot de passe remis par l'école, sur la page « Se connecter ». Il choisit ensuite son propre mot de passe.</div></div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q2" aria-expanded="false" aria-controls="q2">Un parent a-t-il besoin d'un compte ?</button></h3>
                <div id="q2" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body">Non. Il consulte les résultats publiés avec le matricule de l'enfant et le code d'accès donné par l'école.</div></div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q3" aria-expanded="false" aria-controls="q3">Les données sont-elles protégées ?</button></h3>
                <div id="q3" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body">Oui : mots de passe chiffrés, connexion HTTPS, double authentification pour le personnel, sessions limitées dans le temps et protection contre les attaques courantes (CSRF, injections, scripts malveillants).</div></div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q4" aria-expanded="false" aria-controls="q4">J'ai perdu mon mot de passe, que faire ?</button></h3>
                <div id="q4" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body">Adressez-vous au secrétariat ou à la direction : ils peuvent réinitialiser votre mot de passe en toute sécurité.</div></div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Appel à l'action ===== -->
<section class="hero py-5 text-center">
    <div class="container" style="position: relative; z-index: 1;">
        <h2 class="fw-bold mb-3">Prêt à commencer ?</h2>
        <p class="opacity-75 mb-4">Connectez-vous à votre espace ou consultez les derniers résultats.</p>
        <a href="<?= BASE_URL ?>/index.php?action=connexion" class="btn btn-jaune btn-lg px-4 me-2">Se connecter</a>
        <?php if (fonction_disponible("portail")): ?>
            <a href="<?= BASE_URL ?>/index.php?action=resultats" class="btn btn-outline-light btn-lg px-4">📢 Résultats</a>
        <?php endif; ?>
    </div>
</section>

<!-- ===== Pied de page ===== -->
<footer class="pied pt-4 pb-3">
    <div class="container">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <div class="fw-bold text-white">🎓 <?= e($nom_ecole) ?><?= VILLE_ECOLE !== "" ? " · " . e(VILLE_ECOLE) : "" ?></div>
                <div class="small"><span class="drapeau me-1"></span> République du Congo · <em>Unité · Travail · Progrès</em></div>
            </div>
            <div class="col-md-6 text-md-end small">
                <a href="#fonctionnement" class="me-3">Comment ça marche</a>
                <a href="#espaces" class="me-3">Espaces</a>
                <a href="<?= BASE_URL ?>/index.php?action=connexion" class="me-3">Connexion</a>
                <a href="<?= BASE_URL ?>/index.php?action=confidentialite" class="me-3">Confidentialité</a>
                <a href="<?= BASE_URL ?>/index.php?action=conditions">Conditions générales</a>
            </div>
        </div>
        <hr class="border-light opacity-25">
        <div class="small text-center opacity-75">© <?= date("Y") ?> Gestion Scolaire · Édition <?= e(libelle_edition()) ?></div>
    </div>
</footer>
<div class="bande-congo"></div>

<?php require RACINE . "/app/views/_cookies.php"; ?>
<script src="<?= BASE_URL ?>/js/bootstrap.bundle.min.js?v=<?= VERSION_APPLICATION ?>"></script>
</body>
</html>
