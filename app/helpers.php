<?php
function e(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, "UTF-8");
}

function post(string $cle): string
{
    $valeur = $_POST[$cle] ?? "";
    return is_string($valeur) ? trim($valeur) : "";
}

function flash(string $message, string $type = "success"): void
{
    $_SESSION["flash"] = ["message" => $message, "type" => $type];
}

function rediriger(string $action, array $params = []): void
{
    $query = http_build_query(array_merge(["action" => $action], $params));
    header("Location: " . BASE_URL . "/index.php?" . $query);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(16));
    }
    return $_SESSION["csrf"];
}

function csrf_verifier(): void
{
    if (!hash_equals(csrf_token(), post("csrf"))) {
        http_response_code(403);
        exit("Requête refusée.");
    }
}

function est_connecte(): bool
{
    return isset($_SESSION["utilisateur"]);
}

function est_admin(): bool
{
    return ($_SESSION["role"] ?? "") === "admin";
}

function est_etudiant(): bool
{
    return ($_SESSION["role"] ?? "") === "etudiant";
}

/** Pages du personnel (secrétaire ou directeur) : un étudiant connecté reçoit un 403. */
function exiger_connexion(): void
{
    if (!est_connecte()) {
        rediriger("connexion");
    }
    if (est_etudiant()) {
        refuser();
    }
}

/** Pages de l'espace étudiant : réservées aux étudiants connectés. */
function exiger_etudiant(): void
{
    if (!est_connecte()) {
        rediriger("connexion");
    }
    if (!est_etudiant()) {
        refuser();
    }
}

function exiger_admin(): void
{
    exiger_connexion();
    if (!est_admin()) {
        refuser();
    }
}

function refuser(): void
{
    http_response_code(403);
    require RACINE . "/app/views/403.php";
    exit;
}

function verifier_expiration(int $secondes = 1200): void
{
    if (isset($_SESSION["dernier"]) && time() - $_SESSION["dernier"] > $secondes) {
        $_SESSION = [];
        session_destroy();
        rediriger("connexion", ["expire" => 1]);
    }
    if (est_connecte()) {
        $_SESSION["dernier"] = time();
    }
}

function televerser_photo(?array $fichier): array
{
    $taille_max = 2 * 1024 * 1024;

    if ($fichier === null || ($fichier["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ["nom" => null, "erreur" => null];
    }

    $code = $fichier["error"];

    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return ["nom" => null, "erreur" => "La photo est trop lourde (2 Mo maximum)."];
    }
    if ($code !== UPLOAD_ERR_OK) {
        return ["nom" => null, "erreur" => "L'envoi de la photo a échoué. Réessayez."];
    }
    if ($fichier["size"] > $taille_max) {
        return ["nom" => null, "erreur" => "La photo est trop lourde (2 Mo maximum)."];
    }

    $type = mime_content_type($fichier["tmp_name"]) ?: "";
    $extensions = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

    if (!isset($extensions[$type]) || getimagesize($fichier["tmp_name"]) === false) {
        return ["nom" => null, "erreur" => "Seules les images JPG, PNG ou WebP sont acceptées."];
    }

    $nom = "photo_" . bin2hex(random_bytes(8)) . "." . $extensions[$type];
    $dossier = RACINE . "/stockage/photos";   // HORS du dossier public (version 7)
    if (!is_dir($dossier)) {
        mkdir($dossier, 0750, true);
    }

    if (!move_uploaded_file($fichier["tmp_name"], $dossier . "/" . $nom)) {
        return ["nom" => null, "erreur" => "Impossible d'enregistrer la photo sur le serveur."];
    }

    return ["nom" => $nom, "erreur" => null];
}

function supprimer_fichier_photo(?string $nom): void
{
    if ($nom === null || !preg_match('/^photo_[a-f0-9]{16}\.(jpg|png|webp)$/', $nom)) {
        return;
    }

    $chemin = chemin_photo($nom);
    if ($chemin !== null) {
        unlink($chemin);
    }
}

/**
 * Chemin d'une photo sur le disque. Version 7 : stockage/photos/ (protégé).
 * Les photos d'avant la version 7, restées dans public/uploads/, sont encore trouvées.
 */
function chemin_photo(string $nom): ?string
{
    foreach ([RACINE . "/stockage/photos/", RACINE . "/public/uploads/"] as $dossier) {
        if (is_file($dossier . $nom)) {
            return $dossier . $nom;
        }
    }
    return null;
}

/** Adresse d'affichage d'une photo d'étudiant (servie par action=photo, connexion obligatoire). */
function url_photo(string $nom): string
{
    return BASE_URL . "/index.php?action=photo&f=" . rawurlencode($nom);
}

/**
 * Image de signature ou de cachet (PNG conseillé, fond transparent ; 1 Mo maximum).
 * Rangée dans stockage/signatures/, HORS du dossier public : personne ne peut l'ouvrir
 * par une adresse directe, l'application la sert via action=signature_image.
 */
function televerser_signature(?array $fichier): array
{
    if ($fichier === null || ($fichier["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ["nom" => null, "erreur" => null];
    }
    if ($fichier["error"] !== UPLOAD_ERR_OK || $fichier["size"] > 1024 * 1024) {
        return ["nom" => null, "erreur" => "Image refusée : 1 Mo maximum."];
    }
    $type = mime_content_type($fichier["tmp_name"]) ?: "";
    $extensions = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    if (!isset($extensions[$type]) || getimagesize($fichier["tmp_name"]) === false) {
        return ["nom" => null, "erreur" => "Seules les images PNG, JPG ou WebP sont acceptées."];
    }
    $dossier = RACINE . "/stockage/signatures";
    if (!is_dir($dossier)) {
        mkdir($dossier, 0750, true);
    }
    $nom = "sig_" . bin2hex(random_bytes(8)) . "." . $extensions[$type];
    if (!move_uploaded_file($fichier["tmp_name"], $dossier . "/" . $nom)) {
        return ["nom" => null, "erreur" => "Impossible d'enregistrer l'image sur le serveur."];
    }
    return ["nom" => $nom, "erreur" => null];
}

/** Adresse d'affichage d'une image de signature (null si aucune). */
function url_signature(?string $fichier): ?string
{
    return $fichier !== null && $fichier !== "" ? BASE_URL . "/index.php?action=signature_image&f=" . rawurlencode($fichier) : null;
}

/** "Le professeur principal" (collège, lycée) ou "Le responsable pédagogique" (université). */
function libelle_second_signataire(?string $cycle): string
{
    return $cycle === "universite" ? "Le responsable pédagogique" : "Le professeur principal";
}

/**
 * Mention à partir d'une moyenne sur 20 (null = pas encore de note).
 * Renvoie le texte et une couleur Bootstrap pour le badge.
 */
function mention(?float $moyenne): array
{
    if ($moyenne === null) {
        return ["texte" => "Non classé", "couleur" => "secondary"];
    }
    if ($moyenne >= 16) {
        return ["texte" => "Très bien", "couleur" => "success"];
    }
    if ($moyenne >= 14) {
        return ["texte" => "Bien", "couleur" => "primary"];
    }
    if ($moyenne >= 12) {
        return ["texte" => "Assez bien", "couleur" => "info"];
    }
    if ($moyenne >= 10) {
        return ["texte" => "Passable", "couleur" => "warning"];
    }
    return ["texte" => "Insuffisant", "couleur" => "danger"];
}

/** Affiche une note ou une moyenne à la française : 12.50 devient "12,50". */
function note_fr(?float $valeur): string
{
    return $valeur === null ? "—" : number_format($valeur, 2, ",", " ");
}


/** Nom affiché du rôle (les valeurs en base restent admin / membre / etudiant). */
function libelle_role(string $role): string
{
    return ["admin" => "Directeur", "membre" => "Secrétaire", "etudiant" => "Étudiant"][$role] ?? $role;
}

/** Jours de la semaine utilisés par l'emploi du temps (1 = lundi). */
function jours(): array
{
    return [1 => "Lundi", 2 => "Mardi", 3 => "Mercredi", 4 => "Jeudi", 5 => "Vendredi", 6 => "Samedi"];
}

/** "07:30:00" devient "07h30". */
function heure_fr(?string $heure): string
{
    return $heure === null ? "" : str_replace(":", "h", substr($heure, 0, 5));
}

/** "2026-12-07" devient "07/12/2026". */
function date_fr(?string $date): string
{
    return $date === null ? "" : date("d/m/Y", strtotime($date));
}

/** Montant en FCFA : 75000 devient "75 000 FCFA". */
function fcfa(int|float $montant): string
{
    return number_format($montant, 0, ",", " ") . " FCFA";
}

/**
 * Trimestre demandé dans l'URL (?t=2), entre 1 et 3. Par défaut : le trimestre en cours
 * (septembre à décembre = 1, janvier à mars = 2, avril à juillet = 3).
 */
function trimestre_demande(): int
{
    $t = (int) ($_GET["t"] ?? 0);
    if ($t >= 1 && $t <= 3) {
        return $t;
    }
    $mois = (int) date("n");
    return $mois >= 9 ? 1 : ($mois <= 3 ? 2 : 3);
}

/**
 * Écrit une ligne dans le journal d'activité (lu par le directeur).
 * "global $pdo" : on réutilise la connexion créée dans config.php.
 */
function journaliser(string $action, ?string $utilisateur = null, ?string $role = null): void
{
    global $pdo;
    $req = $pdo->prepare(
        "INSERT INTO journal (utilisateur, role, action, ip) VALUES (:utilisateur, :role, :action, :ip)"
    );
    $req->execute([
        "utilisateur" => $utilisateur ?? ($_SESSION["utilisateur"] ?? "visiteur"),
        "role"        => $role ?? ($_SESSION["role"] ?? "-"),
        "action"      => mb_substr($action, 0, 255),
        "ip"          => $_SERVER["REMOTE_ADDR"] ?? null,
    ]);
}

/**
 * Compteurs affichés en badge dans le menu (calculés une seule fois par page grâce à "static").
 * Étudiant : notifications non lues + rappels. Secrétaire : ses notifications et ses inscriptions en attente.
 * Directeur : ce qu'il doit traiter (inscriptions, rapports, demandes de bulletin).
 */
function compteurs(): array
{
    static $compteurs = null;
    if ($compteurs !== null) {
        return $compteurs;
    }
    global $pdo;
    $compteurs = [];
    if (!est_connecte()) {
        return $compteurs;
    }
    $notifs = new NotificationModel($pdo);

    if (est_etudiant()) {
        $id = (int) $_SESSION["etudiant_id"];
        $moi = (new EtudiantModel($pdo))->avecClasse($id);
        $rappels = $notifs->rappelsEtudiant(isset($moi["classe_id"]) ? (int) $moi["classe_id"] : null);
        $compteurs["notifications"] = $notifs->nbNonLues($id, null) + count(array_filter($rappels, fn($r) => $r["urgent"]));
        return $compteurs;
    }

    $login = $_SESSION["utilisateur"];
    $compteurs["notifications"] = $notifs->nbNonLues(null, $login);
    if (est_admin()) {
        $compteurs["validations"]       = (new EtudiantModel($pdo))->nbEnAttente();
        $compteurs["rapports"]          = (new RapportModel($pdo))->nbATraiter();
        $compteurs["demandes_bulletin"] = (new DemandeBulletinModel($pdo))->nbEnAttente();
    } else {
        $compteurs["validations"] = (new EtudiantModel($pdo))->nbEnAttente($login);
    }
    return $compteurs;
}

/** Nom lisible du cycle d'une classe. */
function libelle_cycle(?string $cycle): string
{
    return ["college" => "Collège", "lycee" => "Lycée", "universite" => "Université"][$cycle] ?? "Autres classes";
}

/** Badge Bootstrap d'un statut (inscription, rapport, demande de bulletin). */
function badge_statut(string $statut): string
{
    $badges = [
        "en_attente" => ["warning", "En attente"],
        "envoye"     => ["warning", "À traiter"],
        "valide"     => ["success", "Validé"],
        "validee"    => ["success", "Validée"],
        "refuse"     => ["danger", "Refusé"],
        "decline"    => ["danger", "Décliné"],
        "declinee"   => ["danger", "Déclinée"],
    ];
    [$couleur, $texte] = $badges[$statut] ?? ["secondary", $statut];
    return '<span class="badge text-bg-' . $couleur . '">' . e($texte) . '</span>';
}

/** "2026-12-07 14:05:00" devient "07/12/2026 à 14h05". */
function date_heure_fr(?string $date): string
{
    return $date === null ? "" : date("d/m/Y \à H\hi", strtotime($date));
}

/** Texte long saisi par l'utilisateur : nettoyé (e) puis retours à la ligne conservés (nl2br). */
function texte_long(?string $texte): string
{
    return nl2br(e($texte));
}

/* =====================================================================
 * VERSION 5 : éditions (démo, finale, premium) et système congolais
 * ===================================================================== */

/** Édition installée : "demo", "finale" ou "premium" (réglée dans config/config.php). */
function edition(): string
{
    $e = defined("EDITION") ? EDITION : "finale";
    return in_array($e, ["demo", "finale", "premium"], true) ? $e : "finale";
}

/**
 * La fonction $f est-elle incluse dans l'édition installée ?
 * Démo : l'essentiel (avec filigrane et 30 étudiants au plus).
 * Finale : + portail public des résultats, publication, programmes modifiables.
 * Premium : + PDF direct, code de vérification, parents prévenus, statistiques avancées.
 */
function fonction_disponible(string $f): bool
{
    $par_edition = [
        "portail"      => ["finale", "premium"],
        "programme"    => ["finale", "premium"],
        "pdf"          => ["premium"],
        "verification" => ["premium"],
        "parents"      => ["premium"],
        "statistiques" => ["premium"],
    ];
    return in_array(edition(), $par_edition[$f] ?? ["demo", "finale", "premium"], true);
}

/** Nom affiché de l'édition. */
function libelle_edition(): string
{
    return ["demo" => "Démo", "finale" => "Finale", "premium" => "Premium"][edition()];
}

/** Page réservée à une édition supérieure : on explique au lieu d'afficher une erreur. */
function exiger_fonction(string $f): void
{
    if (!fonction_disponible($f)) {
        http_response_code(403);
        $titre = "Fonction non incluse";
        $contenu = '<div class="alert alert-warning mt-3"><strong>Cette fonction n\'est pas incluse dans l\'édition '
                 . e(libelle_edition()) . '.</strong> Elle est disponible dans l\'édition '
                 . (in_array($f, ["pdf", "verification", "parents", "statistiques"], true) ? "Premium" : "Finale ou Premium") . '.</div>';
        require RACINE . "/app/views/layout.php";
        exit;
    }
}

/** Nombre maximum d'étudiants (édition démo seulement). */
function limite_etudiants(): ?int
{
    return edition() === "demo" ? 30 : null;
}

/** Collège et lycée : 3 trimestres. Université : 2 semestres. */
function nb_periodes(?string $cycle): int
{
    return $cycle === "universite" ? 2 : 3;
}

/** Niveau de licence lu dans le nom de la classe : "L2 Biologie" => 2. */
function niveau_licence(?string $classe): int
{
    return preg_match('/^L([1-3])\b/', (string) $classe, $m) ? (int) $m[1] : 1;
}

/**
 * Nom d'une période. Université : "Semestre 3" pour le 1er semestre de L2 (système LMD).
 * $court = true : "T1" ou "S3".
 */
function libelle_periode(?string $cycle, int $p, ?string $classe = null, bool $court = false): string
{
    if ($cycle === "universite") {
        $s = (niveau_licence($classe) - 1) * 2 + $p;
        return $court ? "S" . $s : "Semestre " . $s;
    }
    return $court ? "T" . $p : "Trimestre " . $p;
}

/** Liste [1 => "Trimestre 1", ...] ou [1 => "Semestre 1", 2 => "Semestre 2"]. */
function periodes(?string $cycle, ?string $classe = null): array
{
    $liste = [];
    for ($p = 1; $p <= nb_periodes($cycle); $p++) {
        $liste[$p] = libelle_periode($cycle, $p, $classe);
    }
    return $liste;
}

/**
 * Période en cours. Collège/lycée : septembre-décembre = T1, janvier-mars = T2, avril-juillet = T3.
 * Université : octobre-février = semestre 1, mars-septembre = semestre 2.
 */
function periode_en_cours(?string $cycle): int
{
    $mois = (int) date("n");
    if ($cycle === "universite") {
        return ($mois >= 10 || $mois <= 2) ? 1 : 2;
    }
    return $mois >= 9 ? 1 : ($mois <= 3 ? 2 : 3);
}

/** Période demandée dans l'URL (?t=2), sinon la période en cours. */
function periode_demandee(?string $cycle): int
{
    $t = (int) ($_GET["t"] ?? 0);
    return ($t >= 1 && $t <= nb_periodes($cycle)) ? $t : periode_en_cours($cycle);
}

/** Mot utilisé pour les examens : "Composition" (collège, lycée) ou "Session d'examens" (université). */
function libelle_examen(?string $cycle, ?string $session = null): string
{
    if ($cycle !== "universite") {
        return "Composition";
    }
    return $session === "rattrapage" ? "Session de rattrapage" : "Session normale";
}

/** Appréciation d'une note sur 20, comme sur les bulletins congolais. */
function appreciation(?float $note): string
{
    if ($note === null) return "";
    return match (true) {
        $note >= 18 => "Excellent",
        $note >= 16 => "Très bien",
        $note >= 14 => "Bien",
        $note >= 12 => "Assez bien",
        $note >= 10 => "Passable",
        $note >= 8  => "Insuffisant",
        default     => "Faible",
    };
}

/**
 * Décision du conseil de classe (collège, lycée) d'après la moyenne de la période.
 */
function decision_conseil(?float $moyenne): array
{
    if ($moyenne === null) return ["texte" => "—", "couleur" => "secondary"];
    return match (true) {
        $moyenne >= 16 => ["texte" => "Tableau d'honneur avec félicitations", "couleur" => "success"],
        $moyenne >= 14 => ["texte" => "Tableau d'honneur", "couleur" => "success"],
        $moyenne >= 12 => ["texte" => "Encouragements", "couleur" => "primary"],
        $moyenne >= 10 => ["texte" => "Travail passable, peut mieux faire", "couleur" => "warning"],
        $moyenne >= 8  => ["texte" => "Avertissement travail", "couleur" => "danger"],
        default        => ["texte" => "Blâme travail", "couleur" => "danger"],
    };
}

/** Année scolaire en cours : "2026-2027". */
function annee_scolaire(): string
{
    $a = (int) date("Y");
    return date("n") >= 9 ? $a . "-" . ($a + 1) : ($a - 1) . "-" . $a;
}

/**
 * Frais dus à ce jour pour une classe : inscription + mensualités échues.
 * Les mensualités commencent en octobre (1re) ; on compte celles dont le mois est commencé.
 */
function frais_dus(array $classe): int
{
    $mois = (int) date("n");
    $ecoules = $mois >= 10 ? $mois - 9 : ($mois <= 7 ? $mois + 3 : 10);   // octobre = 1 ... juillet = 10
    $ecoules = min($ecoules, (int) ($classe["nb_mensualites"] ?? 9));
    if ($mois === 9) $ecoules = 0;   // septembre : seulement l'inscription
    return (int) ($classe["frais_inscription"] ?? 0) + $ecoules * (int) ($classe["frais_mensuel"] ?? 0);
}

/** Total de l'année : inscription + toutes les mensualités. */
function frais_annuels(array $classe): int
{
    return (int) ($classe["frais_inscription"] ?? 0) + (int) ($classe["nb_mensualites"] ?? 9) * (int) ($classe["frais_mensuel"] ?? 0);
}

/**
 * Code de vérification d'un bulletin (Premium) : 10 caractères calculés à partir du matricule,
 * de la période et de la moyenne avec une clé secrète. Le portail public recalcule le code :
 * un bulletin falsifié (moyenne changée) ne donne plus le même code.
 */
function code_verification(string $matricule, int $periode, ?float $moyenne): string
{
    $secret = defined("CLE_SECRETE") ? CLE_SECRETE : "gestion-scolaire";
    $brut = hash_hmac("sha256", $matricule . "|" . $periode . "|" . number_format((float) $moyenne, 2, ".", ""), $secret);
    return strtoupper(substr($brut, 0, 5) . "-" . substr($brut, 5, 5));
}

/** Lien WhatsApp (wa.me) avec un message prérempli. Numéro congolais : on ajoute l'indicatif 242. */
function lien_whatsapp(?string $tel, string $message): ?string
{
    $chiffres = preg_replace('/\D/', "", (string) $tel);
    if ($chiffres === "") return null;
    if (!str_starts_with($chiffres, "242")) $chiffres = "242" . $chiffres;
    return "https://wa.me/" . $chiffres . "?text=" . rawurlencode($message);
}

/* =====================================================================
 * Référencement (SEO), aperçus sur les réseaux sociaux, favicon (V8)
 * ===================================================================== */

/** Nom affiché du site : le nom de l'école, ou « Gestion Scolaire » si l'école n'est pas encore nommée. */
function nom_site(): string
{
    return NOM_ECOLE !== "Mon établissement" ? NOM_ECOLE : "Gestion Scolaire";
}

/**
 * Adresse COMPLÈTE du dossier public (https://www.monecole.cg).
 * Les réseaux sociaux et Google exigent des adresses complètes, pas « /index.php ».
 * On prend APP_URL du .env ; sinon on la devine à partir de la page demandée.
 */
function url_site(): string
{
    if (APP_URL !== "") {
        return APP_URL;
    }
    $hote = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', "", (string) ($_SERVER["HTTP_HOST"] ?? "localhost"));
    return (est_https() || FORCER_HTTPS ? "https" : "http") . "://" . $hote . BASE_URL;
}

/** Adresse complète d'une page publique : url_page("connexion"), url_page() = page d'accueil. */
function url_page(string $action = ""): string
{
    return url_site() . "/" . ($action === "" ? "" : "index.php?action=" . rawurlencode($action));
}

/**
 * Balises du <head> : description, adresse canonique, aperçu réseaux sociaux (Open Graph,
 * Twitter/X), favicon, couleur du navigateur sur téléphone.
 * $seo = ["titre" => ..., "description" => ..., "action" => "connexion", "indexer" => true]
 * "indexer" => false : la page est cachée à Google (pages privées, après connexion).
 */
function balises_seo(array $seo): string
{
    $titre = $seo["titre"] ?? nom_site();
    $description = $seo["description"] ?? "Application de gestion scolaire pour les écoles du Congo-Brazzaville : inscriptions, notes, bulletins, paiements en FCFA et résultats en ligne.";
    $indexer = $seo["indexer"] ?? false;
    $image = url_site() . "/img/apercu-reseaux.png";
    $b = BASE_URL;

    $h = [];
    $h[] = '<meta name="description" content="' . e($description) . '">';
    $h[] = '<meta name="robots" content="' . ($indexer ? "index, follow" : "noindex, nofollow") . '">';
    if ($indexer) {
        $h[] = '<link rel="canonical" href="' . e(url_page($seo["action"] ?? "")) . '">';
    }
    // Open Graph : l'aperçu (image + titre + texte) quand on partage le lien sur Facebook, WhatsApp, LinkedIn...
    $h[] = '<meta property="og:type" content="website">';
    $h[] = '<meta property="og:locale" content="fr_FR">';
    $h[] = '<meta property="og:site_name" content="' . e(nom_site()) . '">';
    $h[] = '<meta property="og:title" content="' . e($titre) . '">';
    $h[] = '<meta property="og:description" content="' . e($description) . '">';
    $h[] = '<meta property="og:url" content="' . e(url_page($seo["action"] ?? "")) . '">';
    $h[] = '<meta property="og:image" content="' . e($image) . '">';
    $h[] = '<meta property="og:image:width" content="1200">';
    $h[] = '<meta property="og:image:height" content="630">';
    $h[] = '<meta property="og:image:alt" content="' . e(nom_site()) . ' : gestion scolaire en ligne">';
    // Twitter / X : grande image
    $h[] = '<meta name="twitter:card" content="summary_large_image">';
    $h[] = '<meta name="twitter:title" content="' . e($titre) . '">';
    $h[] = '<meta name="twitter:description" content="' . e($description) . '">';
    $h[] = '<meta name="twitter:image" content="' . e($image) . '">';
    // Favicon (onglet du navigateur), icône iPhone/Android, couleur de la barre du navigateur sur téléphone
    $h[] = '<link rel="icon" href="' . $b . '/favicon.ico" sizes="any">';
    $h[] = '<link rel="icon" href="' . $b . '/img/favicon.svg" type="image/svg+xml">';
    $h[] = '<link rel="apple-touch-icon" href="' . $b . '/img/apple-touch-icon.png">';
    $h[] = '<link rel="manifest" href="' . $b . '/site.webmanifest">';
    $h[] = '<meta name="theme-color" content="#0b3d91">';
    return "    " . implode("\n    ", $h) . "\n";
}

/** Pages publiques listées dans le sitemap (et donc proposées à Google). */
function pages_publiques(): array
{
    $pages = [
        ""                => ["accueil.php", "1.0"],
        "connexion"       => ["connexion.php", "0.6"],
        "confidentialite" => ["legal/confidentialite.php", "0.3"],
        "conditions"      => ["legal/conditions.php", "0.3"],
    ];
    if (fonction_disponible("portail")) {
        $pages["resultats"] = ["resultats/portail.php", "0.8"];
    }
    return $pages;
}

/** robots.txt : ce que les robots des moteurs de recherche ont le droit de visiter. */
function envoyer_robots(): never
{
    header("Content-Type: text/plain; charset=UTF-8");
    echo "# robots.txt de " . nom_site() . "\n"
       . "User-agent: *\n"
       . "Allow: /\n"
       . "# Photos des étudiants, signatures et fichiers envoyés : jamais dans Google\n"
       . "Disallow: /uploads/\n"
       . "Disallow: /*action=photo\n"
       . "Disallow: /*action=signature_image\n"
       . "\n"
       . "Sitemap: " . url_site() . "/sitemap.xml\n";
    exit;
}

/** sitemap.xml : la liste des pages publiques, au format attendu par Google et Bing. */
function envoyer_sitemap(): never
{
    header("Content-Type: application/xml; charset=UTF-8");
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
       . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (pages_publiques() as $action => [$vue, $priorite]) {
        $date = date("Y-m-d", (int) @filemtime(RACINE . "/app/views/" . $vue) ?: time());
        echo "  <url>\n"
           . "    <loc>" . e(url_page($action)) . "</loc>\n"
           . "    <lastmod>$date</lastmod>\n"
           . "    <priority>$priorite</priority>\n"
           . "  </url>\n";
    }
    echo "</urlset>\n";
    exit;
}

/**
 * Notes retenues (version 9) : remplace l'ancienne vue MySQL v_notes.
 * Chaque note avec le BON coefficient (celui du programme de la classe) et la note retenue
 * (la meilleure entre session normale et rattrapage). Une note d'une matière hors programme
 * est ignorée, sauf pour une classe sans programme (coefficient de la matière).
 * Pourquoi plus de vue ? Les hébergeurs gratuits (InfinityFree) interdisent CREATE VIEW.
 * Ici, la même requête est écrite comme une « table dérivée » : (SELECT ...) v.
 */
function sql_notes_retenues(): string
{
    return "(SELECT n.id, n.etudiant_id, e.classe_id, n.matiere_id, n.trimestre, n.valeur, n.rattrapage,
                    GREATEST(n.valeur, COALESCE(n.rattrapage, 0)) AS note,
                    COALESCE(p.coefficient, m.coefficient) AS coefficient
             FROM notes n
             JOIN etudiants e ON e.id = n.etudiant_id
             JOIN matieres m ON m.id = n.matiere_id
             LEFT JOIN programme p ON p.classe_id = e.classe_id AND p.matiere_id = n.matiere_id
             WHERE p.id IS NOT NULL
                OR NOT EXISTS (SELECT 1 FROM programme p2 WHERE p2.classe_id = e.classe_id))";
}
