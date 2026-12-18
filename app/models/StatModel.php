<?php
// app/models/StatModel.php
// Statistiques des tableaux de bord. Uniquement des lectures (SELECT) : COUNT, SUM, AVG, GROUP BY.

class StatModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Effectif total, filles, garçons, non renseigné, sans classe. */
    public function effectifs(): array
    {
        return $this->pdo->query(
            "SELECT COUNT(*) AS total,
                    SUM(sexe = 'Feminin')  AS filles,
                    SUM(sexe = 'Masculin') AS garcons,
                    SUM(sexe IS NULL)      AS sexe_inconnu,
                    SUM(classe_id IS NULL) AS sans_classe
             FROM etudiants
             WHERE statut = 'valide'"
        )->fetch();
    }

    /**
     * Moyenne de chaque étudiant noté pour un trimestre (sous-requête), puis on travaille dessus.
     * Sert à la moyenne de l'établissement, au taux de réussite et aux classements.
     */
    private function sqlMoyennes(): string
    {
        // sql_notes_retenues() : coefficient du programme de la classe + meilleure note (normale / rattrapage)
        return "SELECT e.id, e.matricule, e.nom, e.prenom, e.sexe, e.classe_id,
                       ROUND(SUM(v.note * v.coefficient) / SUM(v.coefficient), 2) AS moyenne
                FROM etudiants e
                JOIN " . sql_notes_retenues() . " v ON v.etudiant_id = e.id AND v.trimestre = :trimestre
                WHERE e.statut = 'valide'
                GROUP BY e.id, e.matricule, e.nom, e.prenom, e.sexe, e.classe_id";
    }

    /** Moyenne de l'établissement, nombre d'élèves classés, nombre d'admis (>= 10). */
    public function resultatsGlobaux(int $trimestre): array
    {
        $req = $this->pdo->prepare(
            "SELECT ROUND(AVG(t.moyenne), 2) AS moyenne,
                    COUNT(*) AS classes,
                    SUM(t.moyenne >= 10) AS admis,
                    MAX(t.moyenne) AS meilleure,
                    MIN(t.moyenne) AS plus_faible
             FROM (" . $this->sqlMoyennes() . ") AS t"
        );
        $req->execute(["trimestre" => $trimestre]);
        return $req->fetch();
    }

    /** Par classe : effectif, filles, garçons, moyenne, admis. LEFT JOIN : une classe vide apparaît. */
    public function parClasse(int $trimestre): array
    {
        $req = $this->pdo->prepare(
            "SELECT c.id, c.nom,
                    COUNT(e.id) AS effectif,
                    SUM(e.sexe = 'Feminin')  AS filles,
                    SUM(e.sexe = 'Masculin') AS garcons,
                    ROUND(AVG(t.moyenne), 2) AS moyenne,
                    SUM(t.moyenne >= 10) AS admis,
                    COUNT(t.id) AS classes
             FROM classes c
             LEFT JOIN etudiants e ON e.classe_id = c.id AND e.statut = 'valide'
             LEFT JOIN (" . $this->sqlMoyennes() . ") AS t ON t.id = e.id
             GROUP BY c.id, c.nom, c.ordre
             ORDER BY c.ordre, c.nom"
        );
        $req->execute(["trimestre" => $trimestre]);
        return $req->fetchAll();
    }

    /** Moyenne et taux de réussite par matière. */
    public function parMatiere(int $trimestre): array
    {
        $req = $this->pdo->prepare(
            "SELECT m.nom, ROUND(AVG(v.coefficient)) AS coefficient,
                    ROUND(AVG(v.note), 2) AS moyenne,
                    COUNT(v.id) AS nb_notes,
                    SUM(v.note >= 10) AS admis
             FROM matieres m
             JOIN " . sql_notes_retenues() . " v ON v.matiere_id = m.id AND v.trimestre = :trimestre
             GROUP BY m.id, m.nom
             ORDER BY moyenne DESC
             LIMIT 25"
        );
        $req->execute(["trimestre" => $trimestre]);
        return $req->fetchAll();
    }

    /** Meilleurs élèves ($ordre = DESC) ou élèves en difficulté ($ordre = ASC). */
    public function classement(int $trimestre, string $ordre = "DESC", int $limite = 5): array
    {
        // $ordre vient du code, jamais de l'utilisateur ; on le vérifie quand même (liste blanche).
        $ordre = $ordre === "ASC" ? "ASC" : "DESC";
        $req = $this->pdo->prepare(
            "SELECT t.*, c.nom AS classe
             FROM (" . $this->sqlMoyennes() . ") AS t
             LEFT JOIN classes c ON c.id = t.classe_id
             ORDER BY t.moyenne $ordre
             LIMIT " . max(1, $limite)
        );
        $req->execute(["trimestre" => $trimestre]);
        return $req->fetchAll();
    }

    /** Dernières inscriptions, avec la date. */
    public function dernieresInscriptions(int $limite = 8): array
    {
        return $this->pdo->query(
            "SELECT e.matricule, e.nom, e.prenom, e.sexe, e.inscrit_le, c.nom AS classe
             FROM etudiants e
             LEFT JOIN classes c ON c.id = e.classe_id
             WHERE e.statut = 'valide'
             ORDER BY e.inscrit_le DESC, e.id DESC
             LIMIT " . max(1, $limite)
        )->fetchAll();
    }

    /** Inscriptions par mois (12 derniers mois), pour un petit graphique. */
    public function inscriptionsParMois(): array
    {
        return $this->pdo->query(
            "SELECT DATE_FORMAT(inscrit_le, '%Y-%m') AS mois, COUNT(*) AS nombre
             FROM etudiants
             WHERE statut = 'valide' AND inscrit_le >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY mois
             ORDER BY mois"
        )->fetchAll();
    }

    /** Nombre d'étudiants qui ont un accès à l'espace étudiant. */
    public function accesEtudiants(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM etudiants WHERE mdp_hash IS NOT NULL AND statut = 'valide'")->fetchColumn();
    }

    /* ---------- Statistiques avancées (édition Premium) ---------- */

    /** Nombre d'élèves par mention pour une période. */
    public function repartitionMentions(int $trimestre): array
    {
        $req = $this->pdo->prepare(
            "SELECT SUM(t.moyenne >= 16) AS tres_bien, SUM(t.moyenne >= 14 AND t.moyenne < 16) AS bien,
                    SUM(t.moyenne >= 12 AND t.moyenne < 14) AS assez_bien, SUM(t.moyenne >= 10 AND t.moyenne < 12) AS passable,
                    SUM(t.moyenne < 10) AS insuffisant
             FROM (" . $this->sqlMoyennes() . ") AS t"
        );
        $req->execute(["trimestre" => $trimestre]);
        return array_map("intval", $req->fetch() ?: []);
    }

    /** Moyenne et taux de réussite par cycle et par sexe. */
    public function parCycleEtSexe(int $trimestre): array
    {
        $req = $this->pdo->prepare(
            "SELECT c.cycle, t.sexe, ROUND(AVG(t.moyenne), 2) AS moyenne, COUNT(*) AS classes, SUM(t.moyenne >= 10) AS admis
             FROM (" . $this->sqlMoyennes() . ") AS t JOIN classes c ON c.id = t.classe_id
             GROUP BY c.cycle, t.sexe ORDER BY c.cycle, t.sexe"
        );
        $req->execute(["trimestre" => $trimestre]);
        return $req->fetchAll();
    }

    /**
     * Recouvrement des frais par cycle : ce que les élèves devraient avoir payé à ce jour
     * (inscription + mensualités échues, calculé en PHP avec frais_dus()) et ce qui est encaissé.
     */
    public function recouvrement(): array
    {
        $lignes = $this->pdo->query(
            "SELECT e.id, c.cycle, c.frais_inscription, c.frais_mensuel, c.nb_mensualites,
                    (SELECT COALESCE(SUM(mv.montant), 0) FROM mouvements mv WHERE mv.etudiant_id = e.id AND mv.type = 'entree') AS paye
             FROM etudiants e JOIN classes c ON c.id = e.classe_id
             WHERE e.statut = 'valide'"
        )->fetchAll();
        $par_cycle = [];
        foreach ($lignes as $l) {
            $cy = $l["cycle"] ?? "autre";
            $par_cycle[$cy] ??= ["attendu" => 0, "encaisse" => 0, "eleves" => 0, "en_retard" => 0];
            $dus = frais_dus($l);
            $par_cycle[$cy]["attendu"]  += $dus;
            $par_cycle[$cy]["encaisse"] += min((int) $l["paye"], $dus);
            $par_cycle[$cy]["eleves"]++;
            if ((int) $l["paye"] < $dus) $par_cycle[$cy]["en_retard"]++;
        }
        return $par_cycle;
    }

    /** Entrées et sorties de caisse par mois (12 derniers mois). */
    public function caisseParMois(): array
    {
        return $this->pdo->query(
            "SELECT DATE_FORMAT(date_mvt, '%Y-%m') AS mois,
                    SUM(CASE WHEN type = 'entree' THEN montant ELSE 0 END) AS entrees,
                    SUM(CASE WHEN type = 'sortie' THEN montant ELSE 0 END) AS sorties
             FROM mouvements WHERE date_mvt >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY mois ORDER BY mois"
        )->fetchAll();
    }
}
