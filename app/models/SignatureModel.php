<?php
// app/models/SignatureModel.php
// Cachet de l'établissement et signatures (images) utilisés sur les bulletins.
// Une ligne par "clé" : 'cachet', 'directeur', ou 'classe_<id>' pour le professeur
// principal (collège, lycée) ou le responsable pédagogique (université) de la classe.

class SignatureModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Toutes les signatures, indexées par clé. */
    public function toutes(): array
    {
        $liste = [];
        foreach ($this->pdo->query("SELECT cle, classe_id, nom, fichier, mis_a_jour FROM signatures")->fetchAll() as $s) {
            $liste[$s["cle"]] = $s;
        }
        return $liste;
    }

    public function parCle(string $cle): ?array
    {
        $req = $this->pdo->prepare("SELECT cle, classe_id, nom, fichier FROM signatures WHERE cle = :cle");
        $req->execute(["cle" => $cle]);
        return $req->fetch() ?: null;
    }

    /**
     * Crée ou met à jour une signature. $fichier = null garde l'image actuelle.
     * (INSERT ... ON DUPLICATE KEY UPDATE : une seule requête, que la ligne existe ou non.)
     */
    public function enregistrer(string $cle, ?int $classe_id, ?string $nom, ?string $fichier): void
    {
        $req = $this->pdo->prepare(
            "INSERT INTO signatures (cle, classe_id, nom, fichier) VALUES (:cle, :classe, :nom, :fichier)
             ON DUPLICATE KEY UPDATE nom = VALUES(nom), fichier = COALESCE(VALUES(fichier), fichier)"
        );
        $req->execute(["cle" => $cle, "classe" => $classe_id, "nom" => $nom, "fichier" => $fichier]);
    }

    /** Retire l'image (le nom reste). Le fichier n'est pas effacé : d'anciens bulletins signés l'utilisent. */
    public function retirerImage(string $cle): void
    {
        $req = $this->pdo->prepare("UPDATE signatures SET fichier = NULL WHERE cle = :cle");
        $req->execute(["cle" => $cle]);
    }
}
