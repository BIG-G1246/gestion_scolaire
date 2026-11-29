<?php
// app/controllers/ValidationController.php
// Validation des inscriptions. La secrétaire inscrit un étudiant : il est "en attente" et n'apparaît
// dans aucune liste. Le directeur le valide (il apparaît) ou le refuse avec un motif (la secrétaire
// le voit, corrige la fiche et l'inscription repart chez le directeur).

class ValidationController
{
    private EtudiantModel $etudiants;
    private NotificationModel $notifications;

    public function __construct(PDO $pdo)
    {
        $this->etudiants     = new EtudiantModel($pdo);
        $this->notifications = new NotificationModel($pdo);
    }

    /** action=validations : le directeur voit toutes les attentes, la secrétaire ses propres inscriptions. */
    public function index(): void
    {
        exiger_connexion();
        $inscriptions = est_admin() ? $this->etudiants->nonValides() : $this->etudiants->nonValides($_SESSION["utilisateur"]);
        $titre = est_admin() ? "Inscriptions à valider" : "Mes inscriptions en attente";
        require RACINE . "/app/views/validations/index.php";
    }

    /** action=validation_traiter (POST, directeur) : decision = valider ou refuser */
    public function traiter(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("validations");
        }
        csrf_verifier();

        $id       = (int) post("id");
        $decision = post("decision");
        $motif    = mb_substr(post("motif"), 0, 255);
        $etudiant = $id > 0 ? $this->etudiants->parId($id) : null;

        if ($etudiant === null || $etudiant["statut"] !== "en_attente" || !in_array($decision, ["valider", "refuser"], true)) {
            flash("Cette inscription n'est plus en attente.", "warning");
            rediriger("validations");
        }
        if ($decision === "refuser" && mb_strlen($motif) < 3) {
            flash("Indiquez le motif du refus pour que la secrétaire puisse corriger.", "danger");
            rediriger("validations");
        }

        $nom = $etudiant["prenom"] . " " . $etudiant["nom"] . " (" . $etudiant["matricule"] . ")";
        if ($decision === "valider") {
            $this->etudiants->changerStatut($id, "valide", null, $_SESSION["utilisateur"]);
            journaliser("Inscription validée : " . $etudiant["matricule"]);
            $message = "✅ Inscription validée : " . $nom . " apparaît maintenant dans la liste.";
            flash("Inscription validée : l'étudiant apparaît maintenant dans la liste.");
        } else {
            $this->etudiants->changerStatut($id, "refuse", $motif, $_SESSION["utilisateur"]);
            journaliser("Inscription refusée : " . $etudiant["matricule"] . " (" . $motif . ")");
            $message = "❌ Inscription refusée : " . $nom . ". Motif : " . $motif;
            flash("Inscription refusée. La secrétaire verra le motif.", "warning");
        }

        // La secrétaire qui a inscrit l'étudiant reçoit la décision
        if ($etudiant["inscrit_par"] !== null) {
            $this->notifications->pourPersonnel($etudiant["inscrit_par"], $message, "action=validations");
        }
        rediriger("validations");
    }
}
