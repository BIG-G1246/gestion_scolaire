<?php
// app/controllers/DemandeBulletinController.php
// Côté direction : les demandes de bulletin des étudiants. Pour chaque demande, la page montre
// ce que l'étudiant a payé pendant le mois de la demande (caisse). Le directeur valide si les
// frais du mois sont payés, sinon il décline (l'étudiant reçoit une notification dans les deux cas).

class DemandeBulletinController
{
    private DemandeBulletinModel $demandes;
    private NotificationModel $notifications;

    public function __construct(PDO $pdo)
    {
        $this->demandes      = new DemandeBulletinModel($pdo);
        $this->notifications = new NotificationModel($pdo);
    }

    /** action=demandes_bulletin */
    public function liste(): void
    {
        exiger_admin();
        $en_attente = $this->demandes->liste("en_attente");
        $historique = $this->demandes->liste("", 50);
        $titre      = "Demandes de bulletin";
        require RACINE . "/app/views/demandes/liste.php";
    }

    /** action=demande_traiter (POST) : decision = valider ou decliner */
    public function traiter(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("demandes_bulletin");
        }
        csrf_verifier();

        $id       = (int) post("id");
        $decision = post("decision");
        $motif    = mb_substr(post("motif"), 0, 255);
        $demande  = $id > 0 ? $this->demandes->parId($id) : null;

        if ($demande === null || $demande["statut"] !== "en_attente" || !in_array($decision, ["valider", "decliner"], true)) {
            flash("Cette demande a déjà été traitée.", "warning");
            rediriger("demandes_bulletin");
        }

        $t = (int) $demande["trimestre"];
        $periode = mb_strtolower(libelle_periode($demande["cycle"], $t, $demande["classe"]));   // "trimestre 2" ou "semestre 3"
        if ($decision === "valider") {
            $this->demandes->traiter($id, "validee", null, $_SESSION["utilisateur"]);
            $this->notifications->pourEtudiant((int) $demande["etudiant_id"],
                "✅ Votre demande de bulletin du " . $periode . " est validée : vous pouvez le consulter et l'imprimer.",
                "action=mon_bulletin&t=" . $t);
            journaliser("Bulletin T" . $t . " accordé : " . $demande["matricule"]);
            flash("Demande validée : l'étudiant peut voir son bulletin.");
        } else {
            $motif = $motif !== "" ? $motif : "Frais de scolarité du mois non réglés.";
            $this->demandes->traiter($id, "declinee", $motif, $_SESSION["utilisateur"]);
            $this->notifications->pourEtudiant((int) $demande["etudiant_id"],
                "❌ Votre demande de bulletin du " . $periode . " est déclinée. Motif : " . $motif,
                "action=mon_bulletin");
            journaliser("Bulletin T" . $t . " refusé : " . $demande["matricule"] . " (" . $motif . ")");
            flash("Demande déclinée. L'étudiant est prévenu du motif.", "warning");
        }
        rediriger("demandes_bulletin");
    }
}
