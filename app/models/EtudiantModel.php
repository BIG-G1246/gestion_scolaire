<?php
class EtudiantModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function tous(): array
    {
        return $this->pdo->query(
            "SELECT e.id, e.matricule, e.nom, e.prenom, e.photo, (e.mdp_hash IS NOT NULL) AS a_acces, c.nom AS classe
             FROM etudiants e
             LEFT JOIN classes c ON c.id = e.classe_id
             WHERE e.statut = 'valide'
             ORDER BY e.nom, e.prenom"
        )->fetchAll();
    }

    /**
     * Recherche par mot-clé : nom, prénom, nom complet, matricule ou classe.
     * Pour la classe, on compare SANS les espaces : "6eA", "6e A" et "6e a" trouvent la classe "6e A".
     */
    public function rechercher(string $motCle): array
    {
        // addcslashes : % et _ sont des jokers en SQL, on les neutralise pour les chercher tels quels
        $texte  = "%" . addcslashes($motCle, "%_\\") . "%";
        $classe = "%" . addcslashes(str_replace(" ", "", $motCle), "%_\\") . "%";

        $req = $this->pdo->prepare(
            "SELECT e.id, e.matricule, e.nom, e.prenom, e.photo, (e.mdp_hash IS NOT NULL) AS a_acces, c.nom AS classe
             FROM etudiants e
             LEFT JOIN classes c ON c.id = e.classe_id
             WHERE e.statut = 'valide'
               AND (e.nom LIKE :t1
                OR e.prenom LIKE :t2
                OR e.matricule LIKE :t3
                OR CONCAT(e.prenom, ' ', e.nom) LIKE :t4
                OR CONCAT(e.nom, ' ', e.prenom) LIKE :t5
                OR REPLACE(c.nom, ' ', '') LIKE :classe)
             ORDER BY c.nom, e.nom, e.prenom"
        );
        $req->execute(["t1" => $texte, "t2" => $texte, "t3" => $texte, "t4" => $texte, "t5" => $texte, "classe" => $classe]);
        return $req->fetchAll();
    }

    /** Les étudiants d'une classe, par ordre alphabétique */
    public function parClasse(int $classeId): array
    {
        $req = $this->pdo->prepare(
            "SELECT id, matricule, nom, prenom, sexe, tel, photo, (mdp_hash IS NOT NULL) AS a_acces
             FROM etudiants WHERE classe_id = :id AND statut = 'valide' ORDER BY nom, prenom"
        );
        $req->execute(["id" => $classeId]);
        return $req->fetchAll();
    }

    public function parId(int $id): ?array
    {
        $req = $this->pdo->prepare("SELECT * FROM etudiants WHERE id = :id");
        $req->execute(["id" => $id]);
        return $req->fetch() ?: null;
    }

    /**
     * $statut : 'valide' si le directeur inscrit lui-même l'étudiant,
     * 'en_attente' si c'est la secrétaire (il faudra la validation du directeur).
     */
    public function ajouter(array $d, string $statut = "valide", ?string $inscritPar = null): int
    {
        $req = $this->pdo->prepare(
            "INSERT INTO etudiants (matricule, nom, prenom, email, tel, sexe, photo, classe_id, parent_nom, parent_tel, parent_email, statut, inscrit_par)
            VALUES (:matricule, :nom, :prenom, :email, :tel, :sexe, :photo, :classe_id, :parent_nom, :parent_tel, :parent_email, :statut, :inscrit_par)"
        );
        $req->execute(array_merge($d, ["statut" => $statut, "inscrit_par" => $inscritPar]));
        return (int) $this->pdo->lastInsertId();
    }

    public function mettreAJour(int $id, array $d): void
    {
        $req = $this->pdo->prepare(
            "UPDATE etudiants
            SET matricule = :matricule, nom = :nom, prenom = :prenom,
                email = :email, tel = :tel, sexe = :sexe,
                photo = :photo, classe_id = :classe_id,
                parent_nom = :parent_nom, parent_tel = :parent_tel, parent_email = :parent_email
            WHERE id = :id"
        );
        $req->execute(array_merge($d, ["id" => $id]));
    }

    public function supprimer(int $id): bool
    {
        $req = $this->pdo->prepare("DELETE FROM etudiants WHERE id = :id");
        $req->execute(["id" => $id]);
        return $req->rowCount() > 0;
    }

    public function parMatricule(string $matricule): ?array
    {
        $req = $this->pdo->prepare(
            "SELECT id, matricule, nom, prenom, mdp_hash, statut, mdp_a_changer, version_session, code_portail
             FROM etudiants WHERE matricule = :matricule"
        );
        $req->execute(["matricule" => $matricule]);
        return $req->fetch() ?: null;
    }

    /** Le compte d'un étudiant (pour « Mon compte » et la session). */
    public function compte(int $id): ?array
    {
        $req = $this->pdo->prepare(
            "SELECT id, matricule, nom, prenom, mdp_hash, statut, mdp_a_changer, version_session FROM etudiants WHERE id = :id"
        );
        $req->execute(["id" => $id]);
        return $req->fetch() ?: null;
    }

    /**
     * Donne (ou change) le mot de passe de l'espace étudiant. NULL = accès retiré.
     * $a_changer = true : mot de passe donné par le directeur, l'étudiant devra choisir le sien.
     */
    public function changerMotDePasse(int $id, ?string $hash, bool $a_changer): void
    {
        $req = $this->pdo->prepare("UPDATE etudiants SET mdp_hash = :hash, mdp_a_changer = :a WHERE id = :id");
        $req->execute(["hash" => $hash, "a" => $a_changer ? 1 : 0, "id" => $id]);
    }

    /** Code d'accès au portail des résultats ; il est créé s'il n'existe pas encore. */
    public function codePortail(int $id, bool $renouveler = false): string
    {
        if (!$renouveler) {
            $req = $this->pdo->prepare("SELECT code_portail FROM etudiants WHERE id = :id");
            $req->execute(["id" => $id]);
            $code = $req->fetchColumn();
            if (is_string($code) && $code !== "") {
                return $code;
            }
        }
        for ($essai = 0; $essai < 5; $essai++) {
            $code = nouveau_code_portail();
            try {
                $this->pdo->prepare("UPDATE etudiants SET code_portail = :c WHERE id = :id")->execute(["c" => $code, "id" => $id]);
                return $code;
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) !== 1062) {   // 1062 = code déjà pris (très rare) : on en tire un autre
                    throw $ex;
                }
            }
        }
        throw new RuntimeException("Impossible de créer un code portail unique.");
    }

    public function matriculeExiste(string $matricule): bool
    {
        $req = $this->pdo->prepare("SELECT 1 FROM etudiants WHERE matricule = :m");
        $req->execute(["m" => $matricule]);
        return (bool) $req->fetchColumn();
    }

    /** Étudiant avec le nom de sa classe (pour les pages de l'espace étudiant). */
    public function avecClasse(int $id): ?array
    {
        $req = $this->pdo->prepare(
            "SELECT e.id, e.matricule, e.nom, e.prenom, e.sexe, e.photo, e.classe_id, e.inscrit_le, e.statut,
                    e.tel, e.parent_nom, e.parent_tel, e.parent_email,
                    c.nom AS classe, c.cycle, c.filiere, c.frais_inscription, c.frais_mensuel, c.nb_mensualites
             FROM etudiants e
             LEFT JOIN classes c ON c.id = e.classe_id
             WHERE e.id = :id"
        );
        $req->execute(["id" => $id]);
        return $req->fetch() ?: null;
    }

    /** Total payé par l'étudiant (entrées de caisse rattachées à lui), en FCFA. */
    public function totalPaye(int $id): int
    {
        $req = $this->pdo->prepare("SELECT COALESCE(SUM(montant), 0) FROM mouvements WHERE etudiant_id = :id AND type = 'entree'");
        $req->execute(["id" => $id]);
        return (int) $req->fetchColumn();
    }

    /** Paiements de l'étudiant (entrées de caisse), du plus récent au plus ancien. */
    public function paiements(int $id): array
    {
        $req = $this->pdo->prepare(
            "SELECT montant, motif, date_mvt, cree_par FROM mouvements
             WHERE etudiant_id = :id AND type = 'entree' ORDER BY date_mvt DESC, id DESC"
        );
        $req->execute(["id" => $id]);
        return $req->fetchAll();
    }

    /* ---------- Validation des inscriptions par le directeur ---------- */

    /**
     * Inscriptions pas encore validées. $auteur = login de la secrétaire : seulement les siennes
     * (en attente ET refusées, pour qu'elle voie le motif). $auteur = null (directeur) : toutes les attentes.
     */
    public function nonValides(?string $auteur = null): array
    {
        $sql = "SELECT e.id, e.matricule, e.nom, e.prenom, e.sexe, e.tel, e.email, e.photo, e.statut, e.motif_refus,
                       e.inscrit_par, e.inscrit_le, c.nom AS classe
                FROM etudiants e
                LEFT JOIN classes c ON c.id = e.classe_id";
        if ($auteur === null) {
            $req = $this->pdo->prepare($sql . " WHERE e.statut = 'en_attente' ORDER BY e.inscrit_le, e.id");
            $req->execute();
        } else {
            $req = $this->pdo->prepare($sql . " WHERE e.statut <> 'valide' AND e.inscrit_par = :auteur ORDER BY e.statut, e.inscrit_le DESC");
            $req->execute(["auteur" => $auteur]);
        }
        return $req->fetchAll();
    }

    /** Nombre d'inscriptions en attente ($auteur : seulement celles de cette secrétaire). */
    public function nbEnAttente(?string $auteur = null): int
    {
        if ($auteur === null) {
            return (int) $this->pdo->query("SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente'")->fetchColumn();
        }
        $req = $this->pdo->prepare("SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente' AND inscrit_par = :auteur");
        $req->execute(["auteur" => $auteur]);
        return (int) $req->fetchColumn();
    }

    /** Décision du directeur ('valide' ou 'refuse'), ou retour 'en_attente' après correction. */
    public function changerStatut(int $id, string $statut, ?string $motif = null, ?string $par = null): void
    {
        $req = $this->pdo->prepare(
            "UPDATE etudiants SET statut = :statut, motif_refus = :motif, valide_par = :par, valide_le = :quand
             WHERE id = :id"
        );
        $req->execute([
            "statut" => $statut,
            "motif"  => $motif,
            "par"    => $par,
            "quand"  => $statut === "en_attente" ? null : date("Y-m-d H:i:s"),
            "id"     => $id,
        ]);
    }
}
