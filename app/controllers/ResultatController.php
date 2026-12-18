<?php
// app/controllers/ResultatController.php
// Portail PUBLIC des résultats (éditions Finale et Premium) : sans connexion, un élève ou un parent
// tape le matricule ET le code d'accès remis par l'établissement, et voit les résultats PUBLIÉS.
// Premium : vérification de l'authenticité d'un bulletin avec son code (formulaire séparé).
// Sécurité (version 7) :
//   - code d'accès secret de 8 caractères : connaître (ou deviner) un matricule ne suffit plus ;
//   - limite PAR ADRESSE IP stockée en base : 10 recherches par tranche de 10 minutes ;
//   - 5 codes faux pour un même matricule en 1 heure = matricule bloqué 1 heure ;
//   - petite question anti-robot ; jeton CSRF ;
//   - le journal du directeur n'est plus rempli à chaque recherche (seulement quand une limite est atteinte).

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

    /** action=resultats : formulaires « Consulter » et « Vérifier un bulletin » + résultats */
    public function portail(): void
    {
        exiger_fonction("portail");
        $matricule = "";
        $erreur = "";
        $resultats = null;      // ["etudiant" => ..., "periodes" => [p => données du bulletin]]
        $verification = null;   // null, ou ["ok" => bool, "etudiant" => ..., "periode" => p, "moyenne" => ...] (Premium)
        $onglet = "consulter";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            csrf_verifier();
            $matricule = mb_strtoupper(mb_substr(post("matricule"), 0, 20));
            $onglet = post("faire") === "verifier" && fonction_disponible("verification") ? "verifier" : "consulter";

            if (!$this->autoriserRecherche()) {
                $erreur = "Trop de recherches depuis cette connexion. Réessayez dans quelques minutes.";
            } elseif (!captcha_verifier()) {
                $erreur = "Réponse incorrecte à la question de sécurité. Réessayez.";
            } elseif (!preg_match('/^[A-Z0-9]{3,20}$/', $matricule)) {
                $erreur = "Matricule invalide.";
            } elseif (tentatives_compter("portail_echec", "cle", $matricule, 3600)[0] >= 5) {
                $erreur = "Trop d'essais pour ce matricule. Réessayez dans une heure ou adressez-vous à l'établissement.";
            } elseif ($onglet === "verifier") {
                $verification = $this->verifierBulletin($matricule);
            } else {
                $trouve = $this->etudiants->parMatricule($matricule);
                $code = mb_strtoupper(preg_replace('/[\s-]/', "", post("code_acces")));
                // Même message si le matricule n'existe pas ou si le code est faux :
                // on ne révèle pas quels matricules existent.
                $code_ok = $trouve !== null && ($trouve["statut"] ?? "") === "valide"
                    && !empty($trouve["code_portail"]) && hash_equals($trouve["code_portail"], $code);
                if (!$code_ok) {
                    tentative_ajouter("portail_echec", $matricule);
                    $erreur = "Matricule ou code d'accès incorrect.";
                } else {
                    $resultats = $this->resultatsPublies((int) $trouve["id"]);
                }
            }
        }

        $question = captcha_question();   // nouvelle question à chaque affichage
        $titre = "Résultats scolaires";
        $seo = [
            "titre"       => "Résultats scolaires en ligne | " . nom_site(),
            "description" => "Parents et élèves : consultez les résultats et les bulletins en ligne avec le matricule et le code d'accès remis par l'établissement.",
            "action"      => "resultats",
            "indexer"     => true,
        ];
        require RACINE . "/app/views/resultats/portail.php";
    }

    /**
     * Premium : un tiers (autre école, employeur) vérifie un bulletin papier avec le matricule,
     * la période et le code imprimé en bas. On répond seulement « authentique » ou non,
     * avec le nom et la moyenne à comparer au papier (le code prouve qu'il a le bulletin en main).
     */
    private function verifierBulletin(string $matricule): array
    {
        $code = mb_strtoupper(trim(post("code")));
        $p = (int) post("periode");
        $trouve = $this->etudiants->parMatricule($matricule);
        $d = null;
        $r = null;
        if ($trouve !== null && $trouve["statut"] === "valide" && preg_match('/^[A-F0-9]{5}-[A-F0-9]{5}$/', $code)) {
            $r = $this->resultatsPublies((int) $trouve["id"]);
            $d = $r["periodes"][$p] ?? null;
        }
        $ok = $d !== null && hash_equals(code_verification($matricule, $p, $d["moyenne"]), $code);
        if (!$ok) {
            tentative_ajouter("portail_echec", $matricule);
            return ["ok" => false];
        }
        return ["ok" => true, "etudiant" => $r["etudiant"], "periode" => $p, "moyenne" => $d["moyenne"]];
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

    /**
     * Limite : 10 recherches par tranche de 10 minutes et par ADRESSE IP, comptées en base de données.
     * (Avant : dans la session, qu'un robot remplace à chaque requête en jetant son cookie.)
     * Une seule ligne est écrite dans le journal du directeur quand la limite est atteinte.
     */
    private function autoriserRecherche(): bool
    {
        [$n] = tentatives_compter("portail", "ip", ip_client(), 600);
        if ($n >= 10) {
            if ($n === 10) {
                journaliser("Portail des résultats : limite de recherches atteinte (10 en 10 minutes)", "visiteur", "public");
                tentative_ajouter("portail");   // la 11e est comptée : le message n'est écrit qu'une fois
            }
            return false;
        }
        tentative_ajouter("portail");
        return true;
    }
}
