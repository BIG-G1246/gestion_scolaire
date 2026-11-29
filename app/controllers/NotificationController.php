<?php
// app/controllers/NotificationController.php
// action=notifications : page des notifications de l'utilisateur connecté (tous les rôles).

class NotificationController
{
    private NotificationModel $notifications;
    private EtudiantModel $etudiants;

    public function __construct(PDO $pdo)
    {
        $this->notifications = new NotificationModel($pdo);
        $this->etudiants     = new EtudiantModel($pdo);
    }

    public function index(): void
    {
        if (!est_connecte()) {
            rediriger("connexion");
        }
        $rappels = [];
        if (est_etudiant()) {
            $id  = (int) $_SESSION["etudiant_id"];
            $moi = $this->etudiants->avecClasse($id);
            $rappels = $this->notifications->rappelsEtudiant(isset($moi["classe_id"]) ? (int) $moi["classe_id"] : null);
            $liste = $this->notifications->liste($id, null);
            $this->notifications->marquerLues($id, null);
        } else {
            $liste = $this->notifications->liste(null, $_SESSION["utilisateur"]);
            $this->notifications->marquerLues(null, $_SESSION["utilisateur"]);
        }
        $titre = "Notifications";
        require RACINE . "/app/views/notifications/index.php";
    }
}
