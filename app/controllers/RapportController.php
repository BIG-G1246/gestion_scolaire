<?php
// app/controllers/RapportController.php
// La secrétaire écrit un rapport (ce qui marche, ce qui ne marche pas, propositions) et l'envoie.
// Le directeur le valide ou le décline avec un commentaire : le rapport "revient" à la secrétaire
// (notification). Un rapport décliné peut être corrigé puis renvoyé.

class RapportController
{
    private RapportModel $rapports;
    private NotificationModel $notifications;

    public function __construct(PDO $pdo)
    {
        $this->rapports      = new RapportModel($pdo);
        $this->notifications = new NotificationModel($pdo);
    }

    /** action=rapports&statut=envoye */
    public function liste(): void
    {
        exiger_connexion();
        $statut   = (string) ($_GET["statut"] ?? "");
        $rapports = $this->rapports->liste(est_admin() ? null : $_SESSION["utilisateur"], $statut);
        $titre    = est_admin() ? "Rapports reçus" : "Mes rapports";
        require RACINE . "/app/views/rapports/liste.php";
    }

    /** action=rapport&id=3 : lecture d'un rapport (et décision, pour le directeur) */
    public function voir(): void
    {
        exiger_connexion();
        $rapport = $this->rapportAutorise((int) ($_GET["id"] ?? 0));
        $titre   = "Rapport : " . $rapport["titre"];
        require RACINE . "/app/views/rapports/voir.php";
    }

    /** action=rapport_formulaire (&id=3 pour corriger un rapport décliné) : secrétaire seulement */
    public function formulaire(array $erreurs = [], array $valeurs = []): void
    {
        $this->exigerSecretaire();
        $id = (int) ($_GET["id"] ?? post("id"));
        if ($id > 0 && empty($valeurs)) {
            $rapport = $this->rapportAutorise($id);
            if ($rapport["statut"] !== "decline") {
                flash("Seul un rapport décliné peut être corrigé.", "warning");
                rediriger("rapport", ["id" => $id]);
            }
            $valeurs = $rapport;
        }
        $valeurs = array_merge(["id" => $id, "titre" => "", "categorie" => "", "points_positifs" => "", "points_negatifs" => "", "propositions" => "", "reponse" => null], $valeurs);
        $categories = RapportModel::categories();
        $titre = $id > 0 ? "Corriger le rapport" : "Nouveau rapport";
        require RACINE . "/app/views/rapports/formulaire.php";
    }

    /** action=rapport_enregistrer (POST) */
    public function enregistrer(): void
    {
        $this->exigerSecretaire();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("rapports");
        }
        csrf_verifier();

        $id = (int) post("id");
        $d = [
            "titre"           => post("titre"),
            "categorie"       => post("categorie"),
            "points_positifs" => post("points_positifs"),
            "points_negatifs" => post("points_negatifs"),
            "propositions"    => post("propositions"),
        ];
        $erreurs = [];
        if (mb_strlen($d["titre"]) < 3 || mb_strlen($d["titre"]) > 150) {
            $erreurs[] = "Le titre doit contenir entre 3 et 150 caractères.";
        }
        if (!in_array($d["categorie"], RapportModel::categories(), true)) {
            $erreurs[] = "Choisissez une catégorie.";
        }
        if (mb_strlen($d["points_positifs"]) < 5) {
            $erreurs[] = "Décrivez ce qui marche (5 caractères au minimum).";
        }
        if (mb_strlen($d["points_negatifs"]) < 5) {
            $erreurs[] = "Décrivez ce qui ne marche pas (5 caractères au minimum).";
        }
        foreach (["points_positifs", "points_negatifs", "propositions"] as $champ) {
            if (mb_strlen($d[$champ]) > 5000) {
                $erreurs[] = "Un des textes est trop long (5 000 caractères au maximum).";
                break;
            }
        }
        if ($id > 0) {
            $rapport = $this->rapportAutorise($id);
            if ($rapport["statut"] !== "decline") {
                $erreurs[] = "Seul un rapport décliné peut être corrigé.";
            }
        }
        if (!empty($erreurs)) {
            $this->formulaire($erreurs, array_merge($d, ["id" => $id]));
            return;
        }

        $d["propositions"] = $d["propositions"] !== "" ? $d["propositions"] : null;
        if ($id > 0) {
            $this->rapports->corriger($id, $d);
            journaliser("Rapport corrigé et renvoyé : " . $d["titre"]);
            flash("Rapport corrigé et renvoyé au directeur.");
        } else {
            $id = $this->rapports->ajouter(array_merge($d, ["auteur" => $_SESSION["utilisateur"]]));
            journaliser("Rapport envoyé au directeur : " . $d["titre"]);
            flash("Rapport envoyé au directeur.");
        }
        rediriger("rapport", ["id" => $id]);
    }

    /** action=rapport_traiter (POST, directeur) : decision = valider ou decliner, avec un commentaire */
    public function traiter(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("rapports");
        }
        csrf_verifier();

        $id       = (int) post("id");
        $decision = post("decision");
        $reponse  = mb_substr(post("reponse"), 0, 5000);
        $rapport  = $this->rapportAutorise($id);

        if ($rapport["statut"] !== "envoye" || !in_array($decision, ["valider", "decliner"], true)) {
            flash("Ce rapport a déjà été traité.", "warning");
            rediriger("rapport", ["id" => $id]);
        }
        if ($decision === "decliner" && mb_strlen($reponse) < 3) {
            flash("Pour décliner, expliquez à la secrétaire ce qu'il faut revoir.", "danger");
            rediriger("rapport", ["id" => $id]);
        }

        $statut = $decision === "valider" ? "valide" : "decline";
        $this->rapports->traiter($id, $statut, $reponse !== "" ? $reponse : null, $_SESSION["utilisateur"]);
        journaliser("Rapport " . ($statut === "valide" ? "validé" : "décliné") . " : " . $rapport["titre"]);
        $this->notifications->pourPersonnel(
            $rapport["auteur"],
            ($statut === "valide" ? "✅ Votre rapport « " : "↩️ Votre rapport « ") . $rapport["titre"] . " » a été "
                . ($statut === "valide" ? "validé" : "décliné") . " par le directeur.",
            "action=rapport&id=" . $id
        );
        flash($statut === "valide" ? "Rapport validé. La secrétaire est prévenue." : "Rapport décliné et renvoyé à la secrétaire.", $statut === "valide" ? "success" : "warning");
        rediriger("rapport", ["id" => $id]);
    }

    /** Le rapport demandé, s'il existe et si l'utilisateur a le droit de le voir (sinon 404 ou 403). */
    private function rapportAutorise(int $id): array
    {
        $rapport = $id > 0 ? $this->rapports->parId($id) : null;
        if ($rapport === null) {
            http_response_code(404);
            require RACINE . "/app/views/404.php";
            exit;
        }
        // Une secrétaire ne voit que SES rapports (contrôle fait ici, pas seulement dans le menu)
        if (!est_admin() && $rapport["auteur"] !== $_SESSION["utilisateur"]) {
            refuser();
        }
        return $rapport;
    }

    /** Écrire un rapport : réservé à la secrétaire (le directeur, lui, les reçoit). */
    private function exigerSecretaire(): void
    {
        exiger_connexion();
        if (est_admin()) {
            refuser();
        }
    }
}
