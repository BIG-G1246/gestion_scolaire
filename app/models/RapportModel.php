<?php
// app/models/RapportModel.php
// Rapports de la secrétaire sur le fonctionnement de l'école, lus et traités par le directeur.

class RapportModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Catégories proposées dans le formulaire (liste blanche vérifiée par le contrôleur). */
    public static function categories(): array
    {
        return ["Pédagogie", "Discipline", "Locaux et matériel", "Finances", "Personnel", "Autre"];
    }

    /** $auteur = login de la secrétaire : seulement ses rapports. null (directeur) : tous. */
    public function liste(?string $auteur = null, string $statut = ""): array
    {
        $sql = "SELECT id, auteur, titre, categorie, statut, traite_par, traite_le, cree_le, modifie_le
                FROM rapports WHERE 1 = 1";
        $params = [];
        if ($auteur !== null) {
            $sql .= " AND auteur = :auteur";
            $params["auteur"] = $auteur;
        }
        if (in_array($statut, ["envoye", "valide", "decline"], true)) {
            $sql .= " AND statut = :statut";
            $params["statut"] = $statut;
        }
        // Les rapports à traiter d'abord, puis les plus récents
        $sql .= " ORDER BY statut = 'envoye' DESC, COALESCE(modifie_le, cree_le) DESC";
        $req = $this->pdo->prepare($sql);
        $req->execute($params);
        return $req->fetchAll();
    }

    public function parId(int $id): ?array
    {
        $req = $this->pdo->prepare("SELECT * FROM rapports WHERE id = :id");
        $req->execute(["id" => $id]);
        return $req->fetch() ?: null;
    }

    public function ajouter(array $d): int
    {
        $req = $this->pdo->prepare(
            "INSERT INTO rapports (auteur, titre, categorie, points_positifs, points_negatifs, propositions)
             VALUES (:auteur, :titre, :categorie, :points_positifs, :points_negatifs, :propositions)"
        );
        $req->execute($d);
        return (int) $this->pdo->lastInsertId();
    }

    /** La secrétaire corrige un rapport décliné : il repart chez le directeur (statut 'envoye'). */
    public function corriger(int $id, array $d): void
    {
        $req = $this->pdo->prepare(
            "UPDATE rapports
             SET titre = :titre, categorie = :categorie, points_positifs = :points_positifs,
                 points_negatifs = :points_negatifs, propositions = :propositions,
                 statut = 'envoye', modifie_le = NOW()
             WHERE id = :id"
        );
        $req->execute(array_merge($d, ["id" => $id]));
    }

    /** Décision du directeur : 'valide' ou 'decline', avec son commentaire. */
    public function traiter(int $id, string $statut, ?string $reponse, string $par): void
    {
        $req = $this->pdo->prepare(
            "UPDATE rapports SET statut = :statut, reponse = :reponse, traite_par = :par, traite_le = NOW()
             WHERE id = :id"
        );
        $req->execute(["statut" => $statut, "reponse" => $reponse, "par" => $par, "id" => $id]);
    }

    public function nbATraiter(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM rapports WHERE statut = 'envoye'")->fetchColumn();
    }
}
