<?php
// app/controllers/AuthController.php
// Connexion, déconnexion et « Mon compte » (changer son mot de passe, déconnecter tous ses appareils,
// double authentification du personnel).
// Version 7 : limitation des essais en base (délai croissant), temps de réponse identique
// que l'identifiant existe ou non, mot de passe à changer, double authentification (TOTP).

class AuthController
{
    private MembreModel $membres;
    private EtudiantModel $etudiants;

    public function __construct(MembreModel $membres, EtudiantModel $etudiants)
    {
        $this->membres = $membres;
        $this->etudiants = $etudiants;
    }

    public function connexion(): void
    {
        if (est_connecte()) {
            rediriger("accueil");
        }

        $erreur = "";
        $login = "";
        $expire = isset($_GET["expire"]);
        $deconnecte = isset($_GET["deconnecte"]);
        $etape_totp = isset($_SESSION["totp_attente"]) && time() - $_SESSION["totp_attente"]["depuis"] < 300;
        if (!$etape_totp) {
            unset($_SESSION["totp_attente"]);
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            csrf_verifier();

            // Étape 2 (personnel avec double authentification) : le code à 6 chiffres du téléphone
            if ($etape_totp && post("annuler_totp") === "1") {
                unset($_SESSION["totp_attente"]);
                rediriger("connexion");
            }
            if ($etape_totp) {
                $this->verifierCodeTotp();   // redirige si le code est bon
                $erreur = "Code incorrect ou expiré.";
                $etape_totp = isset($_SESSION["totp_attente"]);
                require RACINE . "/app/views/connexion.php";
                return;
            }

            $login = mb_substr(post("login"), 0, 50);
            $mdp = $_POST["mdp"] ?? "";
            $mdp = is_string($mdp) ? $mdp : "";
            $cle = mb_strtolower($login);

            // Trop d'échecs récents pour cet identifiant ou cette adresse IP : on n'essaie même pas.
            $attente = connexion_attente($login);
            if ($attente > 0) {
                $erreur = "Trop de tentatives. Réessayez dans " . duree_fr($attente) . ".";
                require RACINE . "/app/views/connexion.php";
                return;
            }

            // On cherche le compte : personnel d'abord, puis étudiant (matricule).
            $membre = $login !== "" ? $this->membres->parLogin($login) : null;
            $etudiant = (!$membre && $login !== "") ? $this->etudiants->parMatricule(mb_strtoupper($login)) : null;
            $hash = $membre["mdp_hash"] ?? $etudiant["mdp_hash"] ?? null;

            // password_verify est TOUJOURS exécuté (avec un faux hash si le compte n'existe pas) :
            // la réponse prend le même temps, on ne peut pas deviner les identifiants valides.
            $mdp_ok = password_verify($mdp, $hash ?? HASH_FACTICE) && $hash !== null;

            if ($mdp_ok && $membre) {
                tentatives_effacer("connexion", $cle);
                if (!empty($membre["totp_secret"])) {
                    session_regenerate_id(true);
                    $_SESSION["totp_attente"] = ["id" => (int) $membre["id"], "depuis" => time()];
                    $etape_totp = true;
                    require RACINE . "/app/views/connexion.php";
                    return;
                }
                $this->connecterMembre($membre);
            }
            if ($mdp_ok && $etudiant && $etudiant["statut"] === "valide") {
                tentatives_effacer("connexion", $cle);
                ouvrir_session("etudiant", $etudiant);
                $_SESSION["utilisateur"] = $etudiant["matricule"];
                $_SESSION["nom_complet"] = $etudiant["prenom"] . " " . $etudiant["nom"];
                $_SESSION["etudiant_id"] = (int) $etudiant["id"];   // l'étudiant ne verra QUE cet id
                $_SESSION["role"] = "etudiant";
                journaliser("Connexion réussie (espace étudiant)");
                flash("Bienvenue " . $etudiant["prenom"] . ".");
                rediriger("accueil");
            }

            tentative_ajouter("connexion", $cle);
            journaliser("Échec de connexion avec l'identifiant « " . mb_substr($login, 0, 50) . " »", "visiteur", "-");
            $erreur = "Identifiants incorrects.";
        }

        require RACINE . "/app/views/connexion.php";
    }

    private function connecterMembre(array $membre): never
    {
        unset($_SESSION["totp_attente"]);
        ouvrir_session("membre", $membre);
        $_SESSION["utilisateur"] = $membre["login"];
        $_SESSION["role"] = $membre["role"];
        journaliser("Connexion réussie" . (!empty($membre["totp_secret"]) ? " (double authentification)" : ""));
        flash("Bienvenue " . $membre["login"] . ".");
        rediriger("accueil");
    }

    /** Étape 2 de la connexion : 5 codes faux au plus, puis il faut tout recommencer. */
    private function verifierCodeTotp(): void
    {
        $membre = $this->membres->parId((int) $_SESSION["totp_attente"]["id"]);
        if (!$membre || empty($membre["totp_secret"])) {
            unset($_SESSION["totp_attente"]);
            return;
        }
        $cle = mb_strtolower($membre["login"]);
        if (connexion_attente($cle, "totp") === 0 && totp_verifier($membre["totp_secret"], post("code_totp"))) {
            tentatives_effacer("totp", $cle);
            $this->connecterMembre($membre);
        }
        tentative_ajouter("totp", $cle);
        journaliser("Double authentification : code faux pour « " . $membre["login"] . " »", "visiteur", "-");
        if (tentatives_compter("totp", "cle", $cle, 900)[0] >= 5) {
            unset($_SESSION["totp_attente"]);
        }
    }

    public function deconnexion(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            rediriger("accueil");
        }
        csrf_verifier();

        journaliser("Déconnexion");
        fermer_session(["deconnecte" => 1]);
    }

    /* ---------- Mon compte (tous les rôles) ---------- */

    /** Le compte connecté, lu en base (personnel ou étudiant). */
    private function compte(): array
    {
        $etudiant = $_SESSION["compte_type"] === "etudiant";
        $compte = $etudiant ? $this->etudiants->compte((int) $_SESSION["compte_id"]) : $this->membres->parId((int) $_SESSION["compte_id"]);
        if (!$compte) {
            fermer_session();
        }
        return $compte;
    }

    /**
     * action=mon_compte : changer son mot de passe, déconnecter ses autres appareils,
     * activer ou désactiver la double authentification (personnel).
     */
    public function monCompte(): void
    {
        if (!est_connecte()) {
            rediriger("connexion");
        }
        $type = $_SESSION["compte_type"];
        $compte = $this->compte();
        $erreurs = [];

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            csrf_verifier();
            $actuel = is_string($_POST["actuel"] ?? null) ? $_POST["actuel"] : "";
            $faire = post("faire");

            // Toutes les actions demandent le mot de passe actuel (sauf la confirmation du code TOTP).
            $mdp_ok = $faire === "totp_confirmer" || password_verify($actuel, $compte["mdp_hash"] ?? HASH_FACTICE);
            if (!$mdp_ok) {
                $erreurs[] = "Mot de passe actuel incorrect.";
                tentative_ajouter("connexion", mb_strtolower($_SESSION["utilisateur"]));
            } elseif ($faire === "mot_de_passe") {
                $nouveau = is_string($_POST["nouveau"] ?? null) ? $_POST["nouveau"] : "";
                $confirmation = is_string($_POST["confirmation"] ?? null) ? $_POST["confirmation"] : "";
                $interdits = [$_SESSION["utilisateur"], $compte["nom"] ?? "", $compte["prenom"] ?? ""];
                $erreurs = erreurs_mot_de_passe($nouveau, $interdits);
                if ($nouveau !== $confirmation) {
                    $erreurs[] = "Les deux mots de passe ne sont pas identiques.";
                }
                if (hash_equals($actuel, $nouveau)) {
                    $erreurs[] = "Le nouveau mot de passe doit être différent de l'actuel.";
                }
                if (empty($erreurs)) {
                    $hash = password_hash($nouveau, PASSWORD_DEFAULT);
                    $type === "etudiant" ? $this->etudiants->changerMotDePasse((int) $compte["id"], $hash, false)
                                         : $this->membres->changerMotDePasse((int) $compte["id"], $hash, false);
                    // Les autres appareils connectés avec l'ancien mot de passe sont déconnectés.
                    $_SESSION["version_session"] = invalider_sessions($type, (int) $compte["id"]);
                    $_SESSION["mdp_a_changer"] = false;
                    session_regenerate_id(true);
                    journaliser("Mot de passe changé par l'utilisateur");
                    flash("Mot de passe changé. Vos autres appareils ont été déconnectés.");
                    rediriger("accueil");
                }
            } elseif ($faire === "deconnecter_partout") {
                $_SESSION["version_session"] = invalider_sessions($type, (int) $compte["id"]);
                session_regenerate_id(true);
                journaliser("Toutes les autres sessions fermées");
                flash("Tous vos autres appareils ont été déconnectés.");
                rediriger("mon_compte");
            } elseif ($type === "membre" && $faire === "totp_commencer") {
                $_SESSION["totp_nouveau"] = totp_nouveau_secret();
                rediriger("mon_compte");
            } elseif ($type === "membre" && $faire === "totp_confirmer" && isset($_SESSION["totp_nouveau"])) {
                if (totp_verifier($_SESSION["totp_nouveau"], post("code_totp"))) {
                    $this->membres->definirTotp((int) $compte["id"], $_SESSION["totp_nouveau"]);
                    unset($_SESSION["totp_nouveau"]);
                    journaliser("Double authentification activée");
                    flash("Double authentification activée. Le code du téléphone sera demandé à chaque connexion.");
                    rediriger("mon_compte");
                }
                $erreurs[] = "Code incorrect. Vérifiez l'heure du téléphone et recommencez.";
            } elseif ($type === "membre" && $faire === "totp_desactiver") {
                $this->membres->definirTotp((int) $compte["id"], null);
                journaliser("Double authentification désactivée");
                flash("Double authentification désactivée.", "warning");
                rediriger("mon_compte");
            }
        }

        $totp_nouveau = $type === "membre" ? ($_SESSION["totp_nouveau"] ?? null) : null;
        $titre = "Mon compte";
        require RACINE . "/app/views/mon_compte.php";
    }
}
