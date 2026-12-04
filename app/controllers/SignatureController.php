<?php
// app/controllers/SignatureController.php
// Directeur : téléverse le cachet de l'établissement, sa signature, et la signature du
// professeur principal (collège, lycée) ou du responsable pédagogique (université) de chaque classe.
// Ces images sont posées sur le bulletin quand le directeur VALIDE ET SIGNE une demande.

class SignatureController
{
    private SignatureModel $signatures;
    private ClasseModel $classes;
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo        = $pdo;
        $this->signatures = new SignatureModel($pdo);
        $this->classes    = new ClasseModel($pdo);
    }

    /** action=signatures */
    public function index(): void
    {
        exiger_admin();
        $signatures = $this->signatures->toutes();
        $classes    = $this->classes->tous();
        $titre      = "Signatures et cachet";
        require RACINE . "/app/views/signatures/index.php";
    }

    /** action=signature_enregistrer (POST) : cible = cachet, directeur ou classe (+ classe_id) */
    public function enregistrer(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("signatures");
        }
        csrf_verifier();

        $cible = post("cible");
        $classe_id = null;
        if ($cible === "cachet" || $cible === "directeur") {
            $cle = $cible;
        } elseif ($cible === "classe" && ($classe = $this->classes->parId((int) post("classe_id"))) !== null) {
            $classe_id = (int) $classe["id"];
            $cle = "classe_" . $classe_id;
        } else {
            rediriger("signatures");
        }

        $nom = $cible === "cachet" ? null : (mb_substr(post("nom"), 0, 100) ?: null);
        if (post("retirer") === "1") {
            $this->signatures->retirerImage($cle);
            journaliser("Image de signature retirée : " . $cle);
            flash("Image retirée.", "warning");
            rediriger("signatures");
        }

        $envoi = televerser_signature($_FILES["image"] ?? null);
        if ($envoi["erreur"] !== null) {
            flash($envoi["erreur"], "danger");
            rediriger("signatures");
        }
        $this->signatures->enregistrer($cle, $classe_id, $nom, $envoi["nom"]);
        journaliser("Signature mise à jour : " . $cle);
        flash("Enregistré. Les prochains bulletins signés utiliseront cette image.");
        rediriger("signatures");
    }

    /**
     * action=signature_image&f=sig_xxx.png : envoie l'image au navigateur (personne connectée).
     * Le nom est vérifié par une expression régulière : impossible de lire un autre fichier du serveur.
     */
    public function image(): void
    {
        if (!est_connecte()) {   // personnel ET étudiants (l'étudiant voit son bulletin signé)
            http_response_code(403);
            exit;
        }
        $f = (string) ($_GET["f"] ?? "");
        $chemin = RACINE . "/stockage/signatures/" . $f;
        // Version 7 : un étudiant ne reçoit que les images apposées sur SES bulletins signés
        // (il ne peut plus télécharger la signature ou le cachet à part, pour fabriquer un faux).
        $refuse = est_etudiant() && !(new DemandeBulletinModel($this->pdo))->imageDeEtudiant((int) $_SESSION["etudiant_id"], $f);
        if ($refuse || !preg_match('/^sig_[a-f0-9]{16}\.(jpg|png|webp)$/', $f) || !is_file($chemin)) {
            http_response_code(404);
            exit;
        }
        $types = ["jpg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];
        header("Content-Type: " . $types[pathinfo($f, PATHINFO_EXTENSION)]);
        header("X-Content-Type-Options: nosniff");
        header("Cache-Control: private, max-age=86400");
        readfile($chemin);
        exit;
    }
}
