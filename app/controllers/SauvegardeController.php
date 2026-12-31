<?php
// app/controllers/SauvegardeController.php  (version 11)
// Directeur : faire une copie complète de la base (et des photos), et la télécharger sur son PC.
// Restaurer ne se fait PAS ici (trop dangereux d'un simple clic) : on importe le fichier dans phpMyAdmin.

class SauvegardeController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** action=sauvegardes */
    public function index(): void
    {
        exiger_admin();
        $sauvegardes = liste_sauvegardes();
        $fichiers = verifier_fichiers();
        $titre = "Sauvegardes";
        require RACINE . "/app/views/admin/sauvegardes.php";
    }

    /** action=sauvegarde_creer (POST) */
    public function creer(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("sauvegardes");
        }
        csrf_verifier();
        @set_time_limit(300);
        try {
            sauvegarder_base($this->pdo);
            nettoyer_sauvegardes();
            journaliser("Sauvegarde de la base créée");
            flash("Sauvegarde créée. Téléchargez-la et gardez-la ailleurs que sur ce serveur (clé USB, PC).");
        } catch (RuntimeException $ex) {
            error_log("[sauvegarde] " . $ex->getMessage());
            flash($ex->getMessage(), "danger");
        }
        rediriger("sauvegardes");
    }

    /** action=sauvegarde_telecharger (POST) : la base, ou un ZIP avec les photos et signatures (images=1). */
    public function telecharger(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("sauvegardes");
        }
        csrf_verifier();
        // Seul un nom présent dans la liste est accepté : impossible de demander un autre fichier du serveur.
        $nom = post("nom");
        if (!in_array($nom, array_column(liste_sauvegardes(), "nom"), true)) {
            flash("Cette sauvegarde n'existe plus.", "warning");
            rediriger("sauvegardes");
        }
        $chemin = dossier_sauvegardes() . "/" . $nom;
        $temporaire = null;
        if (post("images") === "1" && class_exists("ZipArchive")) {
            @set_time_limit(300);
            $temporaire = dossier_sauvegardes() . "/tmp_" . bin2hex(random_bytes(8)) . ".zip";
            $zip = new ZipArchive();
            $ok = $zip->open($temporaire, ZipArchive::CREATE) === true && $zip->addFile($chemin, $nom);
            foreach (["stockage/photos", "stockage/signatures", "public/uploads"] as $dossier) {
                foreach (glob(RACINE . "/$dossier/*.{jpg,png,webp}", GLOB_BRACE) ?: [] as $image) {
                    $ok = $ok && $zip->addFile($image, $dossier . "/" . basename($image));
                }
            }
            if (!($zip->close() && $ok)) {
                @unlink($temporaire);
                flash("Le fichier ZIP n'a pas pu être créé (espace disque ?). Téléchargez la base seule.", "danger");
                rediriger("sauvegardes");
            }
            $chemin = $temporaire;
            $nom = preg_replace('/\.sql(\.gz)?$/', "", $nom) . "_avec_photos.zip";
        }
        journaliser("Sauvegarde téléchargée : " . $nom);
        session_write_close();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header("Content-Type: application/octet-stream");
        header('Content-Disposition: attachment; filename="' . $nom . '"');
        header("Content-Length: " . filesize($chemin));
        header("Cache-Control: no-store");
        readfile($chemin);
        if ($temporaire !== null) {
            @unlink($temporaire);
        }
        exit;
    }
}
