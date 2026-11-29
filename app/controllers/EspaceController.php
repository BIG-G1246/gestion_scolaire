<?php
// app/controllers/EspaceController.php
// Espace étudiant. Règle de sécurité : l'id de l'étudiant vient TOUJOURS de la session,
// jamais de l'URL. Un étudiant ne peut donc pas voir le bulletin d'un camarade.

class EspaceController
{
    private PDO $pdo;
    private EtudiantModel $etudiants;
    private NoteModel $notes;
    private PlanningModel $planning;
    private MatiereModel $matieres;
    private DemandeBulletinModel $demandes;
    private NotificationModel $notifications;

    public function __construct(PDO $pdo)
    {
        $this->pdo       = $pdo;
        $this->etudiants = new EtudiantModel($pdo);
        $this->notes     = new NoteModel($pdo);
        $this->planning  = new PlanningModel($pdo);
        $this->matieres  = new MatiereModel($pdo);
        $this->demandes  = new DemandeBulletinModel($pdo);
        $this->notifications = new NotificationModel($pdo);
    }

    /** action=mon_espace : tableau de bord de l'étudiant */
    public function accueil(): void
    {
        $moi = $this->moi();
        $classe_id = $moi["classe_id"] !== null ? (int) $moi["classe_id"] : null;

        // Moyenne et rang pour chacun des 3 trimestres
        $resultats = [];
        for ($t = 1; $t <= 3; $t++) {
            $resultats[$t] = $this->notes->rang((int) $moi["id"], $classe_id, $t);
        }

        $jour_semaine  = (int) date("N");   // 1 = lundi ... 7 = dimanche
        $cours_du_jour = ($classe_id !== null && $jour_semaine <= 6) ? $this->planning->coursDuJour($classe_id, $jour_semaine) : [];
        $compositions  = $classe_id !== null ? $this->planning->compositions($classe_id, true, 10) : [];
        $matieres      = $this->matieres->tous();
        $rappels       = $this->notifications->rappelsEtudiant($classe_id);
        $demandes      = $this->demandes->parEtudiant((int) $moi["id"]);

        $titre = "Mon espace";
        require RACINE . "/app/views/espace/accueil.php";
    }

    /** action=mon_emploi_du_temps */
    public function emploiDuTemps(): void
    {
        $moi   = $this->moi();
        $cours = $moi["classe_id"] !== null ? $this->planning->coursClasse((int) $moi["classe_id"]) : [];
        $titre = "Mon emploi du temps";
        require RACINE . "/app/views/espace/emploi_du_temps.php";
    }

    /**
     * action=mon_bulletin : la page "Mes bulletins" (état des demandes pour les 3 trimestres).
     * action=mon_bulletin&t=1 : le bulletin lui-même, SEULEMENT si la direction a validé la demande.
     */
    public function bulletin(): void
    {
        $moi = $this->moi();
        $id  = (int) $moi["id"];
        $t   = (int) ($_GET["t"] ?? 0);

        if ($t >= 1 && $t <= 3 && $this->demandes->estValidee($id, $t)) {
            (new NoteController($this->pdo))->afficherBulletin($id, $t);
            return;
        }
        if ($t !== 0) {
            flash("Le bulletin du trimestre " . $t . " n'est pas encore accordé : faites une demande à la direction.", "warning");
            rediriger("mon_bulletin");
        }

        $classe_id = $moi["classe_id"] !== null ? (int) $moi["classe_id"] : null;
        $resultats = [];
        for ($tr = 1; $tr <= 3; $tr++) {
            $resultats[$tr] = $this->notes->rang($id, $classe_id, $tr);
        }
        $demandes = $this->demandes->parEtudiant($id);
        $titre = "Mes bulletins";
        require RACINE . "/app/views/espace/bulletins.php";
    }

    /** action=demander_bulletin (POST) : l'étudiant demande le bulletin d'un trimestre */
    public function demanderBulletin(): void
    {
        $moi = $this->moi();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("mon_bulletin");
        }
        csrf_verifier();

        $id = (int) $moi["id"];
        $t  = (int) post("trimestre");
        $classe_id = $moi["classe_id"] !== null ? (int) $moi["classe_id"] : null;
        $derniere  = $this->demandes->parEtudiant($id)[$t] ?? null;

        if ($t < 1 || $t > 3) {
            flash("Trimestre invalide.", "danger");
        } elseif ($this->notes->rang($id, $classe_id, $t)["moyenne"] === null) {
            flash("Aucune note n'est encore saisie pour le trimestre " . $t . ".", "warning");
        } elseif ($derniere !== null && $derniere["statut"] !== "declinee") {
            flash("Vous avez déjà une demande " . ($derniere["statut"] === "validee" ? "validée" : "en attente") . " pour ce trimestre.", "info");
        } else {
            $this->demandes->ajouter($id, $t);
            journaliser("Demande de bulletin du trimestre " . $t);
            flash("Demande envoyée à la direction. Vous serez notifié de sa décision.");
        }
        rediriger("mon_bulletin");
    }

    /** L'étudiant connecté (avec sa classe). */
    private function moi(): array
    {
        exiger_etudiant();
        $moi = $this->etudiants->avecClasse((int) $_SESSION["etudiant_id"]);
        if ($moi === null) {
            // L'étudiant a été supprimé pendant sa session : on le déconnecte.
            $_SESSION = [];
            session_destroy();
            rediriger("connexion");
        }
        return $moi;
    }
}
