<?php
// app/controllers/ResultatController.php
// Portail PUBLIC des résultats (éditions Finale et Premium) : sans connexion, un élève ou un parent
// tape le matricule et voit les résultats PUBLIÉS par le directeur (moyenne, rang, mention, décision).
// Premium : vérification de l'authenticité d'un bulletin avec son code.
// Sécurité : formulaire POST + jeton CSRF, et 10 recherches au plus par tranche de 10 minutes
// (on empêche ainsi un robot d'essayer tous les matricules).

class ResultatController
{
    private PDO $pdo;
    private PublicationModel $publications;
    private EtudiantModel $etudiants;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->publications = new PublicationModel($pdo);
        $this->etudiants = new EtudiantModel($pdo);
    }

    /** action=resultats : formulaire + résultats */
    public function portail(): void
    {
        exiger_fonction("portail");
        $matricule = "";
        $erreur = "";
        $resultats = null;      // ["etudiant" => ..., "periodes" => [p => données du bulletin]]
        $verification = null;   // true / false (Premium)

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            csrf_verifier();
            $matricule = mb_strtoupper(post("matricule"));
            if (!$this->autoriserRecherche()) {
                $erreur = "Trop de recherches. Réessayez dans quelques minutes.";
            } elseif (!preg_match('/^[A-Z0-9]{4,20}$/', $matricule)) {
                $erreur = "Matricule invalide (exemple : E2026001).";
            } else {
                $trouve = $this->etudiants->parMatricule($matricule);
                if ($trouve === null || ($trouve["statut"] ?? "valide") !== "valide") {
                    $erreur = "Aucun élève ne correspond à ce matricule.";
                } else {
                    $resultats = $this->resultatsPublies((int) $trouve["id"]);
                    // Premium : vérifier un code de bulletin
                    $code = mb_strtoupper(post("code"));
                    if ($code !== "" && fonction_disponible("verification")) {
                        $p = (int) post("periode");
                        $d = $resultats["periodes"][$p] ?? null;
                        $verification = $d !== null && hash_equals(code_verification($matricule, $p, $d["moyenne"]), $code);
                    }
                }
            }
            journaliser("Portail des résultats : recherche " . $matricule, "visiteur", "public");
        }

        $titre = "Résultats scolaires";
        require RACINE . "/app/views/resultats/portail.php";
    }

    /** action=publication (directeur) : publier ou retirer les résultats de chaque période */
    public function publication(): void
    {
        exiger_admin();
        exiger_fonction("portail");
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            csrf_verifier();
            $cycle = post("cycle");
            $p = (int) post("periode");
            if (in_array($cycle, ["college", "lycee", "universite"], true) && $p >= 1 && $p <= nb_periodes($cycle)) {
                if (post("faire") === "publier") {
                    $this->publications->publier($cycle, $p, $_SESSION["utilisateur"]);
                    journaliser("Résultats publiés : " . libelle_cycle($cycle) . " " . libelle_periode($cycle, $p));
                    flash("Résultats publiés sur le portail public.");
                } else {
                    $this->publications->retirer($cycle, $p);
                    journaliser("Résultats retirés : " . libelle_cycle($cycle) . " " . libelle_periode($cycle, $p));
                    flash("Résultats retirés du portail.", "warning");
                }
            }
            rediriger("publication");
        }
        $publications = $this->publications->toutes();
        $titre = "Publication des résultats";
        require RACINE . "/app/views/resultats/publication.php";
    }

    /** Les données de bulletin des seules périodes publiées pour le cycle de l'élève. */
    private function resultatsPublies(int $id): array
    {
        $notes = new NoteController($this->pdo);
        $etudiant = $this->etudiants->avecClasse($id);
        $periodes = [];
        foreach (array_keys(periodes($etudiant["cycle"])) as $p) {
            if ($this->publications->estPubliee($etudiant["cycle"], $p)) {
                $d = $notes->donneesBulletin($id, $p);
                if ($d["moyenne"] !== null) {
                    $periodes[$p] = $d;
                }
            }
        }
        return ["etudiant" => $etudiant, "periodes" => $periodes];
    }

    /** Limite : 10 recherches par tranche de 10 minutes et par navigateur (session). */
    private function autoriserRecherche(): bool
    {
        $maintenant = time();
        $essais = array_filter($_SESSION["recherches"] ?? [], fn($t) => $t > $maintenant - 600);
        if (count($essais) >= 10) {
            $_SESSION["recherches"] = $essais;
            return false;
        }
        $essais[] = $maintenant;
        $_SESSION["recherches"] = $essais;
        return true;
    }
}
