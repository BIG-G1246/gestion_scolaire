<?php
// app/models/NoteModel.php
// Tout le SQL des notes, des moyennes et du rang. Aucun echo, aucun $_POST.

class NoteModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Les matières de la classe pour une période, avec la note de l'étudiant (NULL si pas de note).
     * Version 5 : les matières et coefficients viennent du PROGRAMME de la classe
     * (ex. Mathématiques coef 5 en Terminale C, coef 2 en Terminale A). À l'université,
     * on ne garde que les UE du semestre demandé, et le coefficient = les crédits.
     * Une classe sans programme (créée à la main) affiche toutes les matières, coefficient par défaut.
     * LEFT JOIN : une matière sans note apparaît quand même dans la grille.
     */
    public function grille(int $etudiant_id, int $trimestre, ?int $classe_id = null): array
    {
        if ($classe_id !== null && $this->aUnProgramme($classe_id)) {
            $req = $this->pdo->prepare(
                "SELECT m.id AS matiere_id, m.nom AS matiere, p.coefficient, p.heures, p.semestre, n.valeur, n.rattrapage
                 FROM programme p
                 JOIN matieres m ON m.id = p.matiere_id
                 LEFT JOIN notes n ON n.matiere_id = m.id AND n.etudiant_id = :etudiant_id AND n.trimestre = :trimestre
                 WHERE p.classe_id = :classe_id AND (p.semestre IS NULL OR p.semestre = :semestre)
                 ORDER BY p.coefficient DESC, m.nom"
            );
            $req->execute(["etudiant_id" => $etudiant_id, "trimestre" => $trimestre, "classe_id" => $classe_id, "semestre" => $trimestre]);
            return $req->fetchAll();
        }
        $req = $this->pdo->prepare(
            "SELECT m.id AS matiere_id, m.nom AS matiere, m.coefficient, NULL AS heures, NULL AS semestre, n.valeur, n.rattrapage
             FROM matieres m
             LEFT JOIN notes n ON n.matiere_id = m.id AND n.etudiant_id = :etudiant_id
                                 AND n.trimestre = :trimestre
             ORDER BY m.nom"
        );
        $req->execute(["etudiant_id" => $etudiant_id, "trimestre" => $trimestre]);
        return $req->fetchAll();
    }

    /** La classe a-t-elle un programme (table programme) ? Résultat gardé en mémoire. */
    public function aUnProgramme(int $classe_id): bool
    {
        static $cache = [];
        if (!isset($cache[$classe_id])) {
            $req = $this->pdo->prepare("SELECT COUNT(*) FROM programme WHERE classe_id = :id");
            $req->execute(["id" => $classe_id]);
            $cache[$classe_id] = (int) $req->fetchColumn() > 0;
        }
        return $cache[$classe_id];
    }

    /**
     * Ajoute la note, ou la remplace si elle existe déjà.
     * La contrainte UNIQUE (etudiant_id, matiere_id, trimestre) déclenche le ON DUPLICATE KEY UPDATE.
     * $rattrapage : note de la session de rattrapage (université), ou null.
     */
    public function enregistrer(int $etudiant_id, int $matiere_id, int $trimestre, float $valeur, ?float $rattrapage = null): void
    {
        $req = $this->pdo->prepare(
            "INSERT INTO notes (etudiant_id, matiere_id, trimestre, valeur, rattrapage)
             VALUES (:etudiant_id, :matiere_id, :trimestre, :valeur, :rattrapage)
             ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), rattrapage = VALUES(rattrapage)"
        );
        $req->execute([
            "etudiant_id" => $etudiant_id,
            "matiere_id"  => $matiere_id,
            "trimestre"   => $trimestre,
            "valeur"      => $valeur,
            "rattrapage"  => $rattrapage,
        ]);
    }

    /**
     * Historique (version 7) : chaque note modifiée garde son ancienne et sa nouvelle valeur,
     * l'auteur, son rôle, son adresse IP et l'heure. Ces lignes ne sont jamais modifiées par l'application.
     */
    public function tracer(int $etudiant_id, int $matiere_id, int $periode, ?float $ancienne, ?float $nouvelle,
                           ?float $ancien_ratt, ?float $nouveau_ratt): void
    {
        $this->pdo->prepare(
            "INSERT INTO historique_notes (etudiant_id, matiere_id, periode, ancienne, nouvelle, ancien_rattrapage, nouveau_rattrapage, par, role, ip)
             VALUES (:e, :m, :p, :a, :n, :ar, :nr, :par, :role, :ip)"
        )->execute([
            "e" => $etudiant_id, "m" => $matiere_id, "p" => $periode, "a" => $ancienne, "n" => $nouvelle,
            "ar" => $ancien_ratt, "nr" => $nouveau_ratt, "par" => $_SESSION["utilisateur"] ?? "?",
            "role" => $_SESSION["role"] ?? "-", "ip" => $_SERVER["REMOTE_ADDR"] ?? null,
        ]);
    }

    /** Les 30 dernières modifications de notes d'un étudiant pour une période. */
    public function historique(int $etudiant_id, int $periode): array
    {
        $req = $this->pdo->prepare(
            "SELECT h.*, m.nom AS matiere FROM historique_notes h JOIN matieres m ON m.id = h.matiere_id
             WHERE h.etudiant_id = :e AND h.periode = :p ORDER BY h.le DESC, h.id DESC LIMIT 30"
        );
        $req->execute(["e" => $etudiant_id, "p" => $periode]);
        return $req->fetchAll();
    }

    /** Case vidée dans la grille : on retire la note. */
    public function supprimer(int $etudiant_id, int $matiere_id, int $trimestre): void
    {
        $req = $this->pdo->prepare(
            "DELETE FROM notes
             WHERE etudiant_id = :etudiant_id AND matiere_id = :matiere_id AND trimestre = :trimestre"
        );
        $req->execute(["etudiant_id" => $etudiant_id, "matiere_id" => $matiere_id, "trimestre" => $trimestre]);
    }

    /**
     * Moyenne pondérée d'un étudiant : somme(note x coef) / somme(coef des matières notées).
     * sql_notes_retenues() (app/helpers.php) donne le bon coefficient et la note retenue.
     * Renvoie null si l'étudiant n'a aucune note.
     */
    public function moyenne(int $etudiant_id, int $trimestre): ?float
    {
        $req = $this->pdo->prepare(
            "SELECT ROUND(SUM(v.note * v.coefficient) / SUM(v.coefficient), 2) AS moyenne
             FROM " . sql_notes_retenues() . " v
             WHERE v.etudiant_id = :etudiant_id AND v.trimestre = :trimestre"
        );
        $req->execute(["etudiant_id" => $etudiant_id, "trimestre" => $trimestre]);
        $moyenne = $req->fetchColumn();
        return $moyenne === null || $moyenne === false ? null : (float) $moyenne;
    }

    /**
     * Moyennes de tous les étudiants notés d'une classe, de la meilleure à la moins bonne.
     * Sert à calculer le rang et l'effectif sur le bulletin.
     */
    public function moyennesClasse(int $classe_id, int $trimestre): array
    {
        $req = $this->pdo->prepare(
            "SELECT v.etudiant_id AS id,
                    ROUND(SUM(v.note * v.coefficient) / SUM(v.coefficient), 2) AS moyenne
             FROM " . sql_notes_retenues() . " v
             JOIN etudiants e ON e.id = v.etudiant_id AND e.statut = 'valide'
             WHERE v.classe_id = :classe_id AND v.trimestre = :trimestre
             GROUP BY v.etudiant_id
             ORDER BY moyenne DESC"
        );
        $req->execute(["classe_id" => $classe_id, "trimestre" => $trimestre]);
        return $req->fetchAll();
    }

    /**
     * Rang de l'étudiant dans sa classe pour un trimestre, et nombre d'élèves classés.
     * Rang = 1 + nombre d'élèves qui ont une moyenne strictement meilleure (gère les ex æquo).
     * Renvoie ["rang" => null, ...] si l'étudiant n'a pas de note ou pas de classe.
     */
    public function rang(int $etudiant_id, ?int $classe_id, int $trimestre): array
    {
        $moyenne = $this->moyenne($etudiant_id, $trimestre);
        if ($classe_id === null || $moyenne === null) {
            return ["rang" => null, "effectif" => 0, "moyenne" => $moyenne];
        }
        $classement = $this->moyennesClasse($classe_id, $trimestre);
        $rang = 1;
        foreach ($classement as $ligne) {
            if ((float) $ligne["moyenne"] > $moyenne) {
                $rang++;
            }
        }
        return ["rang" => $rang, "effectif" => count($classement), "moyenne" => $moyenne];
    }
}

