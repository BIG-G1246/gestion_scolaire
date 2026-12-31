<?php
// app/controllers/NoteController.php
// Saisie des notes d'un étudiant par période et bulletin.
// Version 5 : collège et lycée = 3 trimestres ; université = 2 semestres avec session
// normale + session de rattrapage. Les matières et coefficients viennent du programme de la classe.
// Accès : personnel connecté (secrétaire ou directeur). Le bulletin sert aussi à l'espace étudiant.

class NoteController
{
    private NoteModel $notes;
    private EtudiantModel $etudiants;
    private PDO $pdo;   // pour la transaction

    public function __construct(PDO $pdo)
    {
        $this->notes     = new NoteModel($pdo);
        $this->etudiants = new EtudiantModel($pdo);
        $this->pdo       = $pdo;
    }

    /** action=notes&id=3&t=2 : affiche la grille de saisie de la période */
    public function saisie(): void
    {
        exiger_connexion();
        $etudiant  = $this->etudiantOu404((int) ($_GET["id"] ?? 0));
        $trimestre = periode_demandee($etudiant["cycle"]);

        $grille  = $this->notes->grille((int) $etudiant["id"], $trimestre, $this->classeId($etudiant));
        $publiee = $this->estPubliee($etudiant, $trimestre);
        $historique = $this->notes->historique((int) $etudiant["id"], $trimestre);
        $saisies = [];   // vide : la vue affiche les notes de la base
        $erreurs = [];
        $titre   = "Notes de " . $etudiant["prenom"] . " " . $etudiant["nom"];
        require RACINE . "/app/views/notes/saisie.php";
    }

    /** action=notes_enregistrer (POST) : valide toute la grille, puis enregistre */
    public function enregistrer(): void
    {
        exiger_connexion();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("liste");
        }
        csrf_verifier();

        $etudiant  = $this->etudiantOu404((int) post("etudiant_id"));
        $trimestre = (int) post("trimestre");
        if ($trimestre < 1 || $trimestre > nb_periodes($etudiant["cycle"])) {
            $trimestre = 1;
        }
        $universite = $etudiant["cycle"] === "universite";
        $grille = $this->notes->grille((int) $etudiant["id"], $trimestre, $this->classeId($etudiant));

        // Résultats publiés sur le portail : les notes sont VERROUILLÉES. Pour corriger une erreur,
        // le directeur retire d'abord la publication (la correction reste alors tracée).
        if ($this->estPubliee($etudiant, $trimestre)) {
            flash("Les résultats de cette période sont publiés : les notes ne peuvent plus être modifiées. "
                . "Le directeur doit d'abord retirer la publication.", "danger");
            rediriger("notes", ["id" => (int) $etudiant["id"], "t" => $trimestre]);
        }

        // $_POST["notes"] est un tableau [matiere_id => "12,5"]. On ne lit que les matières
        // du programme (un id inventé dans le navigateur est ignoré).
        $envoyees = is_array($_POST["notes"] ?? null) ? $_POST["notes"] : [];
        $ratt_env = is_array($_POST["rattrapage"] ?? null) ? $_POST["rattrapage"] : [];
        $saisies  = [];
        $saisies_ratt = [];
        $valeurs  = [];
        $erreurs  = [];

        foreach ($grille as $ligne) {
            $mid = (int) $ligne["matiere_id"];
            $brut = $this->lire($envoyees[$mid] ?? "");
            $saisies[$mid] = $brut;
            $ratt = $universite ? $this->lire($ratt_env[$mid] ?? "") : "";
            $saisies_ratt[$mid] = $ratt;

            if ($brut === "" && $ratt !== "") {   // sans ce message, la note de rattrapage serait perdue en silence
                $erreurs[$mid] = $ligne["matiere"] . " : saisissez aussi la note de la session normale.";
                continue;
            }
            if ($brut === "") {
                $valeurs[$mid] = null;   // case vide : pas de note (on supprime l'ancienne)
                continue;
            }
            $note = $this->noteValide($brut);
            $note_ratt = $ratt === "" ? null : $this->noteValide($ratt);
            if ($note === null || ($ratt !== "" && $note_ratt === null)) {
                $erreurs[$mid] = $ligne["matiere"] . " : la note doit être un nombre entre 0 et 20 (ex. 12,5).";
                continue;
            }
            $valeurs[$mid] = [$note, $note_ratt];
        }

        if (!empty($erreurs)) {
            // Rien n'est enregistré : on réaffiche la grille avec les saisies et les erreurs.
            $publiee = false;
            $historique = $this->notes->historique((int) $etudiant["id"], $trimestre);
            $titre = "Notes de " . $etudiant["prenom"] . " " . $etudiant["nom"];
            require RACINE . "/app/views/notes/saisie.php";
            return;
        }

        // Transaction : toutes les notes sont enregistrées, ou aucune en cas de problème.
        // Anciennes valeurs (pour l'historique) : [matiere_id => [note, rattrapage]]
        $anciennes = [];
        $noms = [];
        foreach ($grille as $ligne) {
            $mid = (int) $ligne["matiere_id"];
            $noms[$mid] = $ligne["matiere"];
            $anciennes[$mid] = [$ligne["valeur"] !== null ? (float) $ligne["valeur"] : null,
                                $ligne["rattrapage"] !== null ? (float) $ligne["rattrapage"] : null];
        }
        $changements = [];

        $this->pdo->beginTransaction();
        try {
            foreach ($valeurs as $mid => $valeur) {
                // Historique : on garde l'ancienne et la nouvelle valeur de chaque note CHANGÉE.
                [$avant, $avant_ratt] = $anciennes[$mid] ?? [null, null];
                [$apres, $apres_ratt] = $valeur ?? [null, null];
                if ($avant !== $apres || $avant_ratt !== $apres_ratt) {
                    $this->notes->tracer((int) $etudiant["id"], $mid, $trimestre, $avant, $apres, $avant_ratt, $apres_ratt);
                    if ($avant !== null || $avant_ratt !== null) {   // une première saisie n'est pas une « modification »
                        $changements[] = $noms[$mid] . " " . note_fr($avant) . "→" . note_fr($apres);
                    }
                }
                if ($valeur === null) {
                    $this->notes->supprimer((int) $etudiant["id"], $mid, $trimestre);
                } else {
                    $this->notes->enregistrer((int) $etudiant["id"], $mid, $trimestre, $valeur[0], $valeur[1]);
                }
            }
            $this->pdo->commit();
        } catch (PDOException $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }

        $periode = libelle_periode($etudiant["cycle"], $trimestre, $etudiant["classe"]);
        journaliser("Notes du " . mb_strtolower($periode) . " enregistrées : " . $etudiant["matricule"]
            . (empty($changements) ? "" : ". Modifiées : " . implode(" ; ", $changements)));
        flash("Notes du " . mb_strtolower($periode) . " enregistrées.");
        rediriger("bulletin", ["id" => (int) $etudiant["id"], "t" => $trimestre]);   // Post/Redirect/Get
    }

    /** action=bulletin&id=3&t=1 : bulletin imprimable (personnel) */
    public function bulletin(): void
    {
        exiger_connexion();
        $etudiant = $this->etudiantOu404((int) ($_GET["id"] ?? 0));
        $this->afficherBulletin((int) $etudiant["id"], periode_demandee($etudiant["cycle"]));
    }

    /**
     * Prépare et affiche le bulletin d'un étudiant pour une période.
     * Public : l'espace étudiant l'appelle avec l'id de la SESSION (jamais celui de l'URL).
     */
    public function afficherBulletin(int $id, int $trimestre): void
    {
        $donnees = $this->donneesBulletin($id, $trimestre);
        extract($donnees);   // crée $etudiant, $grille, $moyenne, $rang, ... à partir du tableau
        // Cachet et signatures : seulement si le directeur a validé ET signé une demande pour cette période.
        $signature = (new DemandeBulletinModel($this->pdo))->signature($id, $trimestre);
        $titre = "Bulletin " . libelle_periode($etudiant["cycle"], $trimestre, $etudiant["classe"], true) . " " . $etudiant["matricule"] . " " . $etudiant["nom"];
        require RACINE . "/app/views/notes/bulletin.php";
    }

    /**
     * Toutes les données d'un bulletin (servent aussi au portail public des résultats).
     * Université : crédits acquis. Une UE est acquise si sa note >= 10 ; si la moyenne du
     * semestre est >= 10, tout le semestre est validé par compensation (règle du LMD).
     */
    public function donneesBulletin(int $id, int $trimestre): array
    {
        $etudiant  = $this->etudiantOu404($id);
        $classe_id = $this->classeId($etudiant);
        $universite = $etudiant["cycle"] === "universite";

        $grille   = $this->notes->grille($id, $trimestre, $classe_id);
        $resultat = $this->notes->rang($id, $classe_id, $trimestre);
        $moyenne  = $resultat["moyenne"];

        $credits_total = 0;
        $credits_acquis = 0;
        foreach ($grille as $l) {
            $credits_total += (int) $l["coefficient"];
            $note = $l["valeur"] === null ? null : max((float) $l["valeur"], (float) ($l["rattrapage"] ?? 0));
            if ($note !== null && ($note >= 10 || ($moyenne !== null && $moyenne >= 10))) {
                $credits_acquis += (int) $l["coefficient"];
            }
        }

        // Moyenne annuelle (collège, lycée) : moyenne des trimestres déjà notés.
        $moyennes = [];
        for ($p = 1; $p <= nb_periodes($etudiant["cycle"]); $p++) {
            $m = $p === $trimestre ? $moyenne : $this->notes->moyenne($id, $p);
            if ($m !== null) $moyennes[$p] = $m;
        }
        $moyenne_annuelle = count($moyennes) > 0 ? round(array_sum($moyennes) / count($moyennes), 2) : null;

        if ($universite) {
            $decision = $moyenne === null ? ["texte" => "—", "couleur" => "secondary"]
                : ($moyenne >= 10 ? ["texte" => "Semestre validé (" . $credits_acquis . " crédits)", "couleur" => "success"]
                                  : ["texte" => "Semestre non validé : session de rattrapage", "couleur" => "danger"]);
        } else {
            $decision = decision_conseil($moyenne);
            if ($trimestre === 3 && $moyenne_annuelle !== null) {
                $decision = $moyenne_annuelle >= 10
                    ? ["texte" => "Admis en classe supérieure", "couleur" => "success"]
                    : ["texte" => "Redouble la classe", "couleur" => "danger"];
            }
        }

        return [
            "etudiant" => $etudiant, "trimestre" => $trimestre, "grille" => $grille,
            "moyenne" => $moyenne, "rang" => $resultat["rang"], "effectif" => $resultat["effectif"],
            "mention" => mention($moyenne), "decision" => $decision, "moyennes" => $moyennes,
            "moyenne_annuelle" => $moyenne_annuelle, "credits_total" => $credits_total,
            "credits_acquis" => $credits_acquis, "universite" => $universite,
        ];
    }

    private function classeId(array $etudiant): ?int
    {
        return $etudiant["classe_id"] !== null ? (int) $etudiant["classe_id"] : null;
    }

    private function lire(mixed $brut): string
    {
        return is_string($brut) ? trim($brut) : "";
    }

    /** "12,5" => 12.5 ; null si ce n'est pas une note entre 0 et 20. On accepte la virgule française. */
    private function noteValide(string $brut): ?float
    {
        $texte = str_replace(",", ".", $brut);
        if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $texte) || (float) $texte > 20) {
            return null;
        }
        return (float) $texte;
    }

    /** Les résultats de cette période sont-ils publiés sur le portail ? (édition Finale ou Premium) */
    private function estPubliee(array $etudiant, int $periode): bool
    {
        return fonction_disponible("portail")
            && (new PublicationModel($this->pdo))->estPubliee($etudiant["cycle"], $periode);
    }

    /**
     * L'étudiant demandé (avec sa classe et son cycle), ou une page 404 (et on s'arrête).
     * Version 7 : une inscription non validée (en attente ou refusée) n'a ni notes ni bulletin.
     */
    private function etudiantOu404(int $id): array
    {
        $etudiant = $id > 0 ? $this->etudiants->avecClasse($id) : null;
        if ($etudiant === null || ($etudiant["statut"] ?? "valide") !== "valide") {
            http_response_code(404);
            require RACINE . "/app/views/404.php";
            exit;
        }
        return $etudiant;
    }
}
