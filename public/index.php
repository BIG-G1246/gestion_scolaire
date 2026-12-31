<?php
ini_set("display_errors", "0");   // en production on n'affiche pas les erreurs (page 500 à la place)
error_reporting(E_ALL);

require __DIR__ . "/../config/config.php";

// Journal des erreurs PHP : dans stockage/logs/, un dossier interdit au web (.htaccess).
if (is_dir(RACINE . "/stockage/logs") && is_writable(RACINE . "/stockage/logs")) {
    ini_set("log_errors", "1");
    ini_set("error_log", RACINE . "/stockage/logs/php_erreurs.log");
}

// Un fichier oublié ou coupé pendant l'envoi d'une mise à jour arrête PHP net (page blanche).
// On affiche une page claire à la place ; le détail est dans stockage/logs/php_erreurs.log.
register_shutdown_function(function (): void {
    $err = error_get_last();
    if ($err !== null && in_array($err["type"], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true) && !headers_sent()) {
        http_response_code(500);
        require RACINE . "/app/views/500.php";
    }
});

require RACINE . "/app/helpers.php";
require RACINE . "/app/securite.php";
require RACINE . "/app/mises_a_jour.php";

forcer_https();               // en ligne : http:// devient https://

// robots.txt et sitemap.xml (pour Google) : réponses simples, sans session ni cookie.
// public/.htaccess transforme /robots.txt et /sitemap.xml en index.php?action=robots / sitemap.
if (($_GET["action"] ?? "") === "robots") {
    envoyer_robots();
}
if (($_GET["action"] ?? "") === "sitemap") {
    envoyer_sitemap();
}

envoyer_entetes_securite();   // CSP, anti-clickjacking, HSTS...

// Page 500 : une erreur imprévue (base arrêtée, bug) affiche une page propre au lieu du message technique.
// Le détail est écrit dans stockage/logs/php_erreurs.log (dossier interdit au web).
set_exception_handler(function (Throwable $ex): void {
    error_log("[gestion_scolaire] " . $ex->getMessage() . " dans " . $ex->getFile() . ":" . $ex->getLine());
    http_response_code(500);
    require RACINE . "/app/views/500.php";
});

bloquer_si_mise_a_jour($pdo); // nouveaux fichiers mais base pas encore à jour : page d'attente (voir maj.php)
demarrer_session();           // cookie Secure + HttpOnly + SameSite, mode strict

// Modèles
require RACINE . "/app/models/EtudiantModel.php";
require RACINE . "/app/models/ClasseModel.php";
require RACINE . "/app/models/MembreModel.php";
require RACINE . "/app/models/MatiereModel.php";
require RACINE . "/app/models/NoteModel.php";
require RACINE . "/app/models/PlanningModel.php";
require RACINE . "/app/models/StatModel.php";
require RACINE . "/app/models/AdminModel.php";
require RACINE . "/app/models/RapportModel.php";
require RACINE . "/app/models/DemandeBulletinModel.php";
require RACINE . "/app/models/NotificationModel.php";
require RACINE . "/app/models/PublicationModel.php";
require RACINE . "/app/models/SignatureModel.php";

// Contrôleurs
require RACINE . "/app/controllers/EtudiantController.php";
require RACINE . "/app/controllers/AuthController.php";
require RACINE . "/app/controllers/MatiereController.php";
require RACINE . "/app/controllers/NoteController.php";
require RACINE . "/app/controllers/TableauBordController.php";
require RACINE . "/app/controllers/PlanningController.php";
require RACINE . "/app/controllers/AdminController.php";
require RACINE . "/app/controllers/EspaceController.php";
require RACINE . "/app/controllers/ValidationController.php";
require RACINE . "/app/controllers/RapportController.php";
require RACINE . "/app/controllers/DemandeBulletinController.php";
require RACINE . "/app/controllers/NotificationController.php";
require RACINE . "/app/controllers/ResultatController.php";
require RACINE . "/app/controllers/StatistiqueController.php";
require RACINE . "/app/controllers/SignatureController.php";
require RACINE . "/app/controllers/SauvegardeController.php";

verifier_expiration();   // 20 minutes sans activité
verifier_session();      // 8 heures au plus, compte toujours valide, « déconnecter partout »

$controleur = new EtudiantController(new EtudiantModel($pdo), new ClasseModel($pdo));
$auth = new AuthController(new MembreModel($pdo), new EtudiantModel($pdo));

$action = $_GET["action"] ?? "accueil";
$action = is_string($action) ? $action : "accueil";

// Mot de passe donné par le directeur : l'utilisateur doit d'abord choisir le sien.
if (est_connecte() && !empty($_SESSION["mdp_a_changer"]) && !in_array($action, ["mon_compte", "deconnexion", "confidentialite", "conditions"], true)) {
    flash("Choisissez votre propre mot de passe avant de continuer.", "warning");
    rediriger("mon_compte");
}

switch ($action) {
    // Page d'arrivée : visiteur = page d'accueil ; connecté = envoyé vers SON espace
    case "accueil":
        // Visiteur non connecté : page d'accueil publique (présentation de l'application)
        if (!est_connecte()) {
            require RACINE . "/app/views/accueil.php";
            break;
        }
        rediriger(est_etudiant() ? "mon_espace" : "tableau_bord");
        break;

    // Pages légales (publiques)
    case "confidentialite":
        require RACINE . "/app/views/legal/confidentialite.php";
        break;
    case "conditions":
        require RACINE . "/app/views/legal/conditions.php";
        break;

    // Connexion
    case "connexion":
        $auth->connexion();
        break;
    case "deconnexion":
        $auth->deconnexion();
        break;
    case "mon_compte":
        $auth->monCompte();
        break;

    // Personnel : étudiants
    case "liste":
        $controleur->liste();
        break;
    case "formulaire":
        $controleur->formulaire();
        break;
    case "voir":
        $controleur->voir();
        break;
    case "modifier":
        $controleur->modifier();
        break;
    case "enregistrer":
        $controleur->enregistrer();
        break;
    case "supprimer":
        $controleur->supprimer();
        break;
    case "acces":
        $controleur->acces();
        break;
    case "acces_enregistrer":
        $controleur->accesEnregistrer();
        break;
    case "code_portail_renouveler":
        $controleur->codePortailRenouveler();
        break;
    case "photo":
        $controleur->photo();
        break;

    // Personnel : tableau de bord, notes, emploi du temps, compositions
    case "tableau_bord":
        (new TableauBordController($pdo))->index();
        break;
    case "notes":
        (new NoteController($pdo))->saisie();
        break;
    case "notes_enregistrer":
        (new NoteController($pdo))->enregistrer();
        break;
    case "bulletin":
        (new NoteController($pdo))->bulletin();
        break;
    case "emploi_du_temps":
        (new PlanningController($pdo))->emploiDuTemps();
        break;
    case "cours_enregistrer":
        (new PlanningController($pdo))->coursEnregistrer();
        break;
    case "cours_supprimer":
        (new PlanningController($pdo))->coursSupprimer();
        break;
    case "compositions":
        (new PlanningController($pdo))->compositions();
        break;
    case "composition_enregistrer":
        (new PlanningController($pdo))->compositionEnregistrer();
        break;
    case "composition_supprimer":
        (new PlanningController($pdo))->compositionSupprimer();
        break;

    // Directeur (classes et classe : aussi la secrétaire, en lecture)
    case "matieres":
        (new MatiereController($pdo))->liste();
        break;
    case "matiere_formulaire":
        (new MatiereController($pdo))->formulaire();
        break;
    case "matiere_enregistrer":
        (new MatiereController($pdo))->enregistrer();
        break;
    case "matiere_supprimer":
        (new MatiereController($pdo))->supprimer();
        break;
    case "classes":
        (new AdminController($pdo))->classes();
        break;
    case "classe":
        (new AdminController($pdo))->classe();
        break;
    case "classe_enregistrer":
        (new AdminController($pdo))->classeEnregistrer();
        break;
    case "programme_enregistrer":
        (new AdminController($pdo))->programmeEnregistrer();
        break;
    case "classe_supprimer":
        (new AdminController($pdo))->classeSupprimer();
        break;
    case "caisse":
        (new AdminController($pdo))->caisse();
        break;
    case "caisse_enregistrer":
        (new AdminController($pdo))->caisseEnregistrer();
        break;
    case "journal":
        (new AdminController($pdo))->journal();
        break;
    case "comptes":
        (new AdminController($pdo))->comptes();
        break;
    case "compte_enregistrer":
        (new AdminController($pdo))->compteEnregistrer();
        break;
    case "compte_supprimer":
        (new AdminController($pdo))->compteSupprimer();
        break;
    case "compte_reinitialiser":
        (new AdminController($pdo))->compteReinitialiser();
        break;

    // Sauvegardes de la base (directeur)
    case "sauvegardes":
        (new SauvegardeController($pdo))->index();
        break;
    case "sauvegarde_creer":
        (new SauvegardeController($pdo))->creer();
        break;
    case "sauvegarde_telecharger":
        (new SauvegardeController($pdo))->telecharger();
        break;

    // Espace étudiant
    case "mon_espace":
        (new EspaceController($pdo))->accueil();
        break;
    case "mon_emploi_du_temps":
        (new EspaceController($pdo))->emploiDuTemps();
        break;
    case "mon_bulletin":
        (new EspaceController($pdo))->bulletin();
        break;
    case "demander_bulletin":
        (new EspaceController($pdo))->demanderBulletin();
        break;

    // Validation des inscriptions (directeur ; la secrétaire voit les siennes)
    case "validations":
        (new ValidationController($pdo))->index();
        break;
    case "validation_traiter":
        (new ValidationController($pdo))->traiter();
        break;

    // Rapports secrétaire -> directeur
    case "rapports":
        (new RapportController($pdo))->liste();
        break;
    case "rapport":
        (new RapportController($pdo))->voir();
        break;
    case "rapport_formulaire":
        (new RapportController($pdo))->formulaire();
        break;
    case "rapport_enregistrer":
        (new RapportController($pdo))->enregistrer();
        break;
    case "rapport_traiter":
        (new RapportController($pdo))->traiter();
        break;

    // Demandes de bulletin (direction)
    case "demandes_bulletin":
        (new DemandeBulletinController($pdo))->liste();
        break;
    case "demande_traiter":
        (new DemandeBulletinController($pdo))->traiter();
        break;
    case "demande_signer":
        (new DemandeBulletinController($pdo))->signer();
        break;

    // Signatures et cachet (directeur) ; les images sont servies aux personnes connectées
    case "signatures":
        (new SignatureController($pdo))->index();
        break;
    case "signature_enregistrer":
        (new SignatureController($pdo))->enregistrer();
        break;
    case "signature_image":
        (new SignatureController($pdo))->image();
        break;

    // Portail public des résultats (sans connexion) et publication (directeur)
    case "resultats":
        (new ResultatController($pdo))->portail();
        break;
    case "publication":
        (new ResultatController($pdo))->publication();
        break;

    // Statistiques avancées (Premium, directeur)
    case "statistiques":
        (new StatistiqueController($pdo))->index();
        break;

    // Notifications (tous les rôles)
    case "notifications":
        (new NotificationController($pdo))->index();
        break;

    default:
        http_response_code(404);
        require RACINE . "/app/views/404.php";
}
