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

        // Moyenne et rang pour chaque période (3 trimestres, ou 2 semestres à l'université)
        $resultats = [];
        foreach (array_keys(periodes($moi["cycle"])) as $t) {
            $resultats[$t] = $this->notes->rang((int) $moi["id"], $classe_id, $t);
        }
        $periode = periode_en_cours($moi["cycle"]);
        $semestre = $moi["cycle"] === "universite" ? $periode : null;

        $jour_semaine  = (int) date("N");   // 1 = lundi ... 7 = dimanche
        $cours_du_jour = ($classe_id !== null && $jour_semaine <= 6) ? $this->planning->coursDuJour($classe_id, $jour_semaine, $semestre) : [];
        $compositions  = $classe_id !== null ? $this->planning->compositions($classe_id, true, 10) : [];
        // Mes matières : le programme de MA classe (avec les bons coefficients / crédits)
        $matieres = $classe_id !== null ? $this->matieres->programmeClasse($classe_id) : [];
        if ($semestre !== null) {
            $matieres = array_values(array_filter($matieres, fn($m) => (int) $m["semestre"] === $semestre));
        }
        // Ma scolarité : ce que je dois à ce jour et ce que j'ai payé
        $frais = ["dus" => frais_dus($moi), "annuels" => frais_annuels($moi), "paye" => $this->etudiants->totalPaye((int) $moi["id"])];
        $rappels       = $this->notifications->rappelsEtudiant($classe_id);
        $demandes      = $this->demandes->parEtudiant((int) $moi["id"]);

        $titre = "Mon espace";
        $code_portail = fonction_disponible("portail") ? (new EtudiantModel($this->pdo))->codePortail((int) $moi["id"]) : null;
        require RACINE . "/app/views/espace/accueil.php";
    }

    /** action=mon_emploi_du_temps */
    public function emploiDuTemps(): void
    {
        $moi   = $this->moi();
        $semestre = $moi["cycle"] === "universite" ? periode_demandee("universite") : null;
        $cours = $moi["classe_id"] !== null ? $this->planning->coursClasse((int) $moi["classe_id"], $semestre) : [];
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

        $nb = nb_periodes($moi["cycle"]);
        if ($t >= 1 && $t <= $nb && $this->demandes->estValidee($id, $t)) {
            (new NoteController($this->pdo))->afficherBulletin($id, $t);
            return;
        }
        if ($t !== 0) {
            flash("Le bulletin du " . mb_strtolower(libelle_periode($moi["cycle"], $t, $moi["classe"])) . " n'est pas encore accordé : faites une demande à la direction.", "warning");
            rediriger("mon_bulletin");
        }

        $classe_id = $moi["classe_id"] !== null ? (int) $moi["classe_id"] : null;
        $resultats = [];
        for ($tr = 1; $tr <= $nb; $tr++) {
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

        if ($t < 1 || $t > nb_periodes($moi["cycle"])) {
            flash("Période invalide.", "danger");
        } elseif ($this->notes->rang($id, $classe_id, $t)["moyenne"] === null) {
            flash("Aucune note n'est encore saisie pour le " . mb_strtolower(libelle_periode($moi["cycle"], $t, $moi["classe"])) . ".", "warning");
        } elseif ($derniere !== null && $derniere["statut"] !== "declinee") {
            flash("Vous avez déjà une demande " . ($derniere["statut"] === "validee" ? "validée" : "en attente") . " pour ce trimestre.", "info");
        } else {
            $this->demandes->ajouter($id, $t);
            journaliser("Demande de bulletin : " . libelle_periode($moi["cycle"], $t, $moi["classe"]));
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
