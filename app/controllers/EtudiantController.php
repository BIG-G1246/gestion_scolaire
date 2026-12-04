<?php
class EtudiantController
{
    private EtudiantModel $modele;
    private ClasseModel $classes;

    public function __construct(EtudiantModel $modele, ClasseModel $classes)
    {
        $this->modele = $modele;
        $this->classes = $classes;
    }

    public function liste(): void
    {
        exiger_connexion();
        
        $titre = "Liste des étudiants";
        // ?q=... : mot-clé de recherche (nom, prénom, matricule ou classe). Vide = tous les étudiants.
        $q = trim((string) ($_GET["q"] ?? ""));
        $q = mb_substr($q, 0, 50);
        $etudiants = $q === "" ? $this->modele->tous() : $this->modele->rechercher($q);
        require RACINE . "/app/views/etudiants/liste.php";
    }

    public function formulaire(array $erreurs = [], array $valeurs = [], int $id = 0): void
    {
        exiger_connexion();

        $titre = $id > 0 ? "Modifier l'étudiant" : "Nouvel étudiant";
        $classes = $this->classes->tous();
        $valeurs = array_merge([
            "matricule" => "", "nom" => "", "prenom" => "",
            "email" => "", "tel" => "", "sexe" => "", "photo" => "", "classe_id" => "",
            "parent_nom" => "", "parent_tel" => "", "parent_email" => "",
        ], $valeurs);
        // Nouvelle inscription : on propose un matricule NON séquentiel (impossible de deviner le suivant).
        if ($id === 0 && $valeurs["matricule"] === "" && empty($erreurs)) {
            do {
                $valeurs["matricule"] = matricule_suggere();
            } while ($this->modele->matriculeExiste($valeurs["matricule"]));
        }
        require RACINE . "/app/views/etudiants/formulaire.php";
    }

    /**
     * action=voir&id=3 : fiche complète de l'étudiant (lecture seule).
     * Identité, classe, parent, frais et paiements, résultats de chaque période,
     * demandes de bulletin et emploi du temps. Les paiements détaillés : directeur seulement.
     */
    public function voir(): void
    {
        exiger_connexion();
        global $pdo;
        $id = (int) ($_GET["id"] ?? 0);
        $fiche = $id > 0 ? $this->modele->parId($id) : null;
        // Inscription non validée (en attente ou refusée) : seuls le directeur et la secrétaire
        // qui l'a saisie voient la fiche. Les autres ne savent même pas qu'elle existe.
        if (!$fiche || ($fiche["statut"] !== "valide" && !est_admin() && $fiche["inscrit_par"] !== $_SESSION["utilisateur"])) {
            $this->introuvable();
            return;
        }
        $etudiant = array_merge($fiche, $this->modele->avecClasse($id));
        $code_portail = $fiche["statut"] === "valide" ? $this->modele->codePortail($id) : null;
        $classe_id = $etudiant["classe_id"] !== null ? (int) $etudiant["classe_id"] : null;

        // Résultats de chaque trimestre (ou semestre) avec rang, mention et décision
        $notes = new NoteController($pdo);
        $resultats = [];
        if ($fiche["statut"] === "valide") {   // pas de notes tant que l'inscription n'est pas validée
            foreach (array_keys(periodes($etudiant["cycle"])) as $p) {
                $resultats[$p] = $notes->donneesBulletin($id, $p);
            }
        }
        $frais = [
            "annuels" => frais_annuels($etudiant),
            "dus"     => frais_dus($etudiant),
            "paye"    => $this->modele->totalPaye($id),
        ];
        $paiements = est_admin() ? $this->modele->paiements($id) : [];
        $demandes  = (new DemandeBulletinModel($pdo))->parEtudiant($id);
        $semestre  = $etudiant["cycle"] === "universite" ? periode_en_cours("universite") : null;
        $cours     = $classe_id !== null ? (new PlanningModel($pdo))->coursClasse($classe_id, $semestre) : [];

        $titre = $etudiant["prenom"] . " " . $etudiant["nom"];
        require RACINE . "/app/views/etudiants/fiche.php";
    }

    public function modifier(): void
    {
        exiger_connexion();

        $id = (int) ($_GET["id"] ?? 0);
        $etudiant = $this->modele->parId($id);

        if (!$etudiant) {
            $this->introuvable();
            return;
        }
        $this->formulaire([], $etudiant, $id);
    }

    public function enregistrer(): void
    {
        exiger_connexion();

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("liste");
        }

        // Formulaire plus gros que post_max_size : PHP vide alors $_POST et $_FILES
        if (empty($_POST) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
            flash("Le fichier envoyé dépasse la taille autorisée par le serveur.", "danger");
            rediriger("formulaire");
        }

        csrf_verifier();

        $id = (int) post("id");
        $existant = $id > 0 ? $this->modele->parId($id) : null;
        if ($id > 0 && !$existant) {
            $this->introuvable();
            return;
        }
        $ancienne = $existant["photo"] ?? null;

        $matricule = strtoupper(post("matricule"));
        $nom       = post("nom");
        $prenom    = post("prenom");
        $email     = post("email");
        $tel       = post("tel");
        $sexe      = post("sexe");
        $classeId  = (int) post("classe_id");
        $parentNom = post("parent_nom");
        $parentTel = post("parent_tel");
        $parentEmail = post("parent_email");

        $erreurs = [];
        if (!preg_match('/^[A-Z0-9]{3,20}$/', $matricule)) {
            $erreurs[] = "Le matricule est obligatoire : 3 à 20 lettres ou chiffres, sans espace.";
        }
        if ($nom === "" || mb_strlen($nom) > 50) {
            $erreurs[] = "Le nom est obligatoire (50 caractères au maximum).";
        }
        if ($prenom === "" || mb_strlen($prenom) > 50) {
            $erreurs[] = "Le prénom est obligatoire (50 caractères au maximum).";
        }
        if ($email !== "" && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120)) {
            $erreurs[] = "L'adresse e-mail est invalide.";
        }
        if (mb_strlen($tel) > 30) {
            $erreurs[] = "Le téléphone est trop long (30 caractères au maximum).";
        }
        if (mb_strlen($parentNom) > 100 || mb_strlen($parentTel) > 30) {
            $erreurs[] = "Le nom ou le téléphone du parent est trop long.";
        }
        if ($parentEmail !== "" && (!filter_var($parentEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($parentEmail) > 120)) {
            $erreurs[] = "L'adresse e-mail du parent est invalide.";
        }
        // Édition démo : 30 étudiants au plus (pour une nouvelle inscription seulement)
        $limite = limite_etudiants();
        if ($id === 0 && $limite !== null && count($this->modele->tous()) >= $limite) {
            $erreurs[] = "Édition démo : " . $limite . " étudiants au maximum. Passez à l'édition Finale ou Premium.";
        }
        if ($sexe !== "" && !in_array($sexe, ["Masculin", "Feminin"], true)) {
            $erreurs[] = "Le sexe choisi est invalide.";
        }
        if ($classeId > 0 && !$this->classes->parId($classeId)) {
            $erreurs[] = "La classe choisie n'existe pas.";
        }

        // La photo : vérifiée et déplacée par la fonction du helper
        $envoi = televerser_photo($_FILES["photo"] ?? null);
        if ($envoi["erreur"] !== null) {
            $erreurs[] = $envoi["erreur"];
        }
        $nouvelle = $envoi["nom"];

        if ($nouvelle !== null) {
            $photo = $nouvelle;
        } elseif (post("retirer_photo") === "1") {
            $photo = null;
        } else {
            $photo = $ancienne;
        }

        $donnees = [
            "matricule" => $matricule,
            "nom"       => $nom,
            "prenom"    => $prenom,
            "email"     => $email !== "" ? $email : null,
            "tel"       => $tel !== "" ? $tel : null,
            "sexe"      => $sexe !== "" ? $sexe : null,
            "photo"     => $photo,
            "classe_id" => $classeId > 0 ? $classeId : null,
            "parent_nom"   => $parentNom !== "" ? $parentNom : null,
            "parent_tel"   => $parentTel !== "" ? $parentTel : null,
            "parent_email" => $parentEmail !== "" ? $parentEmail : null,
        ];

        if (!empty($erreurs)) {
            supprimer_fichier_photo($nouvelle);
            $this->formulaire($erreurs, array_merge($donnees, ["photo" => $ancienne]), $id);
            return;
        }

        try {
            if ($id > 0) {
                $this->modele->mettreAJour($id, $donnees);
                journaliser("Étudiant modifié : " . $matricule);
                // Inscription refusée puis corrigée par la secrétaire : elle repart chez le directeur
                if ($existant["statut"] === "refuse" && !est_admin()) {
                    $this->modele->changerStatut($id, "en_attente");
                    $retour = "validations";
                    flash("Fiche corrigée et renvoyée au directeur pour validation.");
                } else {
                    flash("Étudiant modifié.");
                }
            } else {
                // Le directeur inscrit directement ; la secrétaire, elle, attend sa validation.
                $statut = est_admin() ? "valide" : "en_attente";
                $this->modele->ajouter($donnees, $statut, $_SESSION["utilisateur"]);
                journaliser("Étudiant inscrit : " . $matricule . " (" . $prenom . " " . $nom . ")"
                    . ($statut === "en_attente" ? ", en attente de validation" : ""));
                if ($statut === "en_attente") {
                    $retour = "validations";
                    flash("Inscription enregistrée. L'étudiant apparaîtra dans la liste dès que le directeur l'aura validé.");
                } else {
                    flash("Étudiant ajouté.");
                }
            }
        } catch (PDOException $ex) {
            supprimer_fichier_photo($nouvelle);
            if (($ex->errorInfo[1] ?? 0) === 1062) {
                $this->formulaire(["Ce matricule existe déjà."], array_merge($donnees, ["photo" => $ancienne]), $id);
                return;
            }
            throw $ex;
        }

        // L'enregistrement a réussi : l'ancienne photo ne sert plus
        if ($ancienne !== null && $ancienne !== $photo) {
            supprimer_fichier_photo($ancienne);
        }

        rediriger($retour ?? "liste");
    }

    public function supprimer(): void
    {
        exiger_admin();

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("liste");
        }
        csrf_verifier();

        $id = (int) post("id");
        $etudiant = $id > 0 ? $this->modele->parId($id) : null;

        if ($etudiant && $this->modele->supprimer($id)) {
            supprimer_fichier_photo($etudiant["photo"]);
            journaliser("Étudiant supprimé : " . $etudiant["matricule"]);
            flash("Étudiant supprimé.");
        } else {
            flash("Aucun étudiant n'a été supprimé.", "warning");
        }

        rediriger("liste");
    }

    /**
     * action=acces&id=3 : page pour donner un mot de passe à l'étudiant (espace étudiant).
     * Version 7 : réservé au DIRECTEUR, et seulement pour une inscription validée.
     * Le mot de passe donné est provisoire : l'étudiant doit en choisir un autre à sa première connexion.
     */
    public function acces(array $erreurs = []): void
    {
        exiger_admin();
        $id = (int) ($_GET["id"] ?? post("id"));
        $etudiant = $this->modele->parId($id);
        if (!$etudiant) {
            $this->introuvable();
            return;
        }
        $titre = "Accès à l'espace étudiant";
        require RACINE . "/app/views/etudiants/acces.php";
    }

    /** action=acces_enregistrer (POST) : définit ou retire le mot de passe */
    public function accesEnregistrer(): void
    {
        exiger_admin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("liste");
        }
        csrf_verifier();

        $id = (int) post("id");
        $etudiant = $this->modele->parId($id);
        if (!$etudiant) {
            $this->introuvable();
            return;
        }

        if (post("retirer") === "1") {
            $this->modele->changerMotDePasse($id, null, false);
            invalider_sessions("etudiant", $id);   // s'il est connecté, il est déconnecté tout de suite
            journaliser("Accès étudiant retiré : " . $etudiant["matricule"]);
            flash("L'étudiant ne peut plus se connecter.", "warning");
            rediriger("liste");
        }

        if ($etudiant["statut"] !== "valide") {
            flash("Inscription non validée : validez-la avant de donner un accès.", "danger");
            rediriger("validations");
        }

        // Pas de post() ici : on ne retire pas les espaces d'un mot de passe.
        $mdp = is_string($_POST["mdp"] ?? null) ? $_POST["mdp"] : "";
        $confirmation = is_string($_POST["confirmation"] ?? null) ? $_POST["confirmation"] : "";

        $erreurs = erreurs_mot_de_passe($mdp, [$etudiant["matricule"], $etudiant["nom"], $etudiant["prenom"]]);
        if ($mdp !== $confirmation) {
            $erreurs[] = "Les deux mots de passe ne sont pas identiques.";
        }
        if (!empty($erreurs)) {
            $_GET["id"] = $id;
            $this->acces($erreurs);
            return;
        }

        $this->modele->changerMotDePasse($id, password_hash($mdp, PASSWORD_DEFAULT), true);
        invalider_sessions("etudiant", $id);
        journaliser("Mot de passe provisoire donné à l'étudiant : " . $etudiant["matricule"]);
        flash("Mot de passe provisoire enregistré. L'étudiant se connecte avec le matricule " . $etudiant["matricule"]
            . " et devra choisir son propre mot de passe.");
        rediriger("liste");
    }

    /** action=code_portail_renouveler (POST) : nouveau code d'accès au portail (code perdu ou divulgué). */
    public function codePortailRenouveler(): void
    {
        exiger_connexion();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("liste");
        }
        csrf_verifier();
        $id = (int) post("id");
        $etudiant = $this->modele->parId($id);
        if (!$etudiant || $etudiant["statut"] !== "valide") {
            $this->introuvable();
            return;
        }
        $this->modele->codePortail($id, true);
        journaliser("Code du portail renouvelé : " . $etudiant["matricule"]);
        flash("Nouveau code d'accès au portail créé. L'ancien ne fonctionne plus.");
        rediriger("voir", ["id" => $id]);
    }

    /**
     * action=photo&f=photo_xxx.jpg : sert la photo d'un étudiant aux personnes CONNECTÉES.
     * Les photos sont rangées dans stockage/photos/, hors du dossier public : une adresse
     * copiée ne fonctionne plus sans connexion. Un étudiant ne voit que SA photo.
     */
    public function photo(): void
    {
        $f = (string) ($_GET["f"] ?? "");
        if (!est_connecte() || !preg_match('/^photo_[a-f0-9]{16}\.(jpg|png|webp)$/', $f)) {
            http_response_code(404);
            exit;
        }
        if (est_etudiant()) {
            $moi = $this->modele->parId((int) $_SESSION["etudiant_id"]);
            if (!$moi || $moi["photo"] !== $f) {
                http_response_code(404);
                exit;
            }
        }
        $chemin = chemin_photo($f);
        if ($chemin === null) {
            http_response_code(404);
            exit;
        }
        $types = ["jpg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];
        header("Content-Type: " . $types[pathinfo($f, PATHINFO_EXTENSION)]);
        header("Cache-Control: private, max-age=86400");
        readfile($chemin);
        exit;
    }

    private function introuvable(): void
    {
        http_response_code(404);
        require RACINE . "/app/views/404.php";
    }
}