<?php
// app/models/PublicationModel.php
// Publication des résultats sur le portail public : le directeur choisit quand les moyennes
// d'un trimestre (ou d'un semestre) deviennent visibles par tout le monde avec le matricule.

class PublicationModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Toutes les publications : ["lycee"][1] = ["publie_par" => ..., "publie_le" => ...] */
    public function toutes(): array
    {
        $liste = [];
        foreach ($this->pdo->query("SELECT cycle, periode, publie_par, publie_le FROM publications")->fetchAll() as $p) {
            $liste[$p["cycle"]][(int) $p["periode"]] = $p;
        }
        return $liste;
    }

    public function estPubliee(?string $cycle, int $periode): bool
    {
        if ($cycle === null) return false;
        return isset($this->toutes()[$cycle][$periode]);
    }

    public function publier(string $cycle, int $periode, string $par): void
    {
        $req = $this->pdo->prepare("INSERT IGNORE INTO publications (cycle, periode, publie_par) VALUES (:c, :p, :par)");
        $req->execute(["c" => $cycle, "p" => $periode, "par" => $par]);
    }

    public function retirer(string $cycle, int $periode): void
    {
        $req = $this->pdo->prepare("DELETE FROM publications WHERE cycle = :c AND periode = :p");
        $req->execute(["c" => $cycle, "p" => $periode]);
    }
}
