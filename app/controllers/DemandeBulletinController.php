<?php
// app/controllers/DemandeBulletinController.php
// Côté direction : les demandes de bulletin des étudiants. Pour chaque demande, la page montre
// ce que l'étudiant a payé pendant le mois de la demande (caisse). Le directeur valide si les
// frais du mois sont payés, sinon il décline (l'étudiant reçoit une notification dans les deux cas).

class DemandeBulletinController
{
    private DemandeBulletinModel $demandes;
    private NotificationModel $notifications;
    private SignatureModel $signatures;

    public function __construct(PDO $pdo)
    {
        $this->demandes      = new DemandeBulletinModel($pdo);
        $this->notifications = new NotificationModel($pdo);
        $this->signatures    = new SignatureModel($pdo);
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
            // Valider = signer : il faut d'abord la signature du directeur.
            $sig = $this->imagesDuMoment($demande);
            if ($sig === null) {
                flash("Ajoutez d'abord votre signature dans « Signatures et cachet », puis validez.", "danger");
                rediriger("signatures");
            }
            $this->demandes->traiter($id, "validee", null, $_SESSION["utilisateur"]);
            $this->demandes->signer($id, $_SESSION["utilisateur"], $sig);
            $this->notifications->pourEtudiant((int) $demande["etudiant_id"],
                "✅ Votre bulletin du " . $periode . " est validé, signé et cacheté par la direction : vous pouvez le consulter et l'imprimer.",
                "action=mon_bulletin&t=" . $t);
            journaliser("Bulletin T" . $t . " accordé et signé : " . $demande["matricule"]);
            flash("Bulletin validé et signé : l'étudiant peut le voir." . $this->manques($sig, $demande), $this->manques($sig, $demande) === "" ? "success" : "warning");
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

    /** action=demande_signer (POST) : signer un bulletin validé AVANT la mise à jour 6 (pas encore signé). */
    public function signer(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("demandes_bulletin");
        }
        csrf_verifier();
        $demande = $this->demandes->parId((int) post("id"));
        if ($demande === null || $demande["statut"] !== "validee" || $demande["signe_le"] !== null) {
            rediriger("demandes_bulletin");
        }
        $sig = $this->imagesDuMoment($demande);
        if ($sig === null) {
            flash("Ajoutez d'abord votre signature dans « Signatures et cachet ».", "danger");
            rediriger("signatures");
        }
        $this->demandes->signer((int) $demande["id"], $_SESSION["utilisateur"], $sig);
        journaliser("Bulletin T" . $demande["trimestre"] . " signé : " . $demande["matricule"]);
        flash("Bulletin signé." . $this->manques($sig, $demande), $this->manques($sig, $demande) === "" ? "success" : "warning");
        rediriger("demandes_bulletin");
    }

    /**
     * Les images à poser sur le bulletin : cachet, directeur, et second signataire de la classe.
     * null si le directeur n'a pas encore téléversé SA signature (sans elle, on ne signe pas).
     */
    private function imagesDuMoment(array $demande): ?array
    {
        $dir = $this->signatures->parCle("directeur");
        if ($dir === null || $dir["fichier"] === null) {
            return null;
        }
        $cachet = $this->signatures->parCle("cachet");
        $second = $demande["classe_id"] !== null ? $this->signatures->parCle("classe_" . (int) $demande["classe_id"]) : null;
        return [
            "cachet"        => $cachet["fichier"] ?? null,
            "directeur"     => $dir["fichier"],
            "directeur_nom" => $dir["nom"] ?: $_SESSION["utilisateur"],
            "second"        => $second["fichier"] ?? null,
            "second_nom"    => $second["nom"] ?? null,
        ];
    }

    /** Message pour ce qui manque encore (cachet, signature de la classe). */
    private function manques(array $sig, array $demande): string
    {
        $m = [];
        if ($sig["cachet"] === null) $m[] = "le cachet";
        if ($sig["second"] === null) $m[] = "la signature du " . mb_strtolower(mb_substr(libelle_second_signataire($demande["cycle"]), 3)) . " de " . ($demande["classe"] ?? "la classe");
        return $m === [] ? "" : " Attention, il manque " . implode(" et ", $m) . " (page Signatures et cachet).";
    }
}
