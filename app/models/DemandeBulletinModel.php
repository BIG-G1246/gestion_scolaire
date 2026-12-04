<?php
// app/models/DemandeBulletinModel.php
// Demandes de bulletin : l'étudiant demande le bulletin d'un trimestre, la direction
// vérifie le paiement des frais du mois, puis valide ou décline.

class DemandeBulletinModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Les demandes d'un étudiant, indexées par trimestre (la plus récente de chaque trimestre). */
    public function parEtudiant(int $etudiant_id): array
    {
        $req = $this->pdo->prepare(
            "SELECT id, trimestre, statut, motif, traite_le, cree_le
             FROM demandes_bulletin WHERE etudiant_id = :id ORDER BY cree_le, id"
        );
        $req->execute(["id" => $etudiant_id]);
        $parTrimestre = [];
        foreach ($req->fetchAll() as $d) {
            $parTrimestre[(int) $d["trimestre"]] = $d;   // la dernière écrase les plus anciennes
        }
        return $parTrimestre;
    }

    /** Le bulletin de ce trimestre a-t-il été accordé à l'étudiant ? */
    public function estValidee(int $etudiant_id, int $trimestre): bool
    {
        $req = $this->pdo->prepare(
            "SELECT COUNT(*) FROM demandes_bulletin
             WHERE etudiant_id = :id AND trimestre = :t AND statut = 'validee'"
        );
        $req->execute(["id" => $etudiant_id, "t" => $trimestre]);
        return (int) $req->fetchColumn() > 0;
    }

    public function ajouter(int $etudiant_id, int $trimestre): void
    {
        $req = $this->pdo->prepare("INSERT INTO demandes_bulletin (etudiant_id, trimestre) VALUES (:id, :t)");
        $req->execute(["id" => $etudiant_id, "t" => $trimestre]);
    }

    /**
     * Demandes pour la direction ($statut = 'en_attente' ou '' pour l'historique).
     * Pour chaque demande, on calcule ce que l'étudiant a payé (table mouvements) :
     *   - paye_mois : pendant le mois de la demande ;
     *   - paye_total : depuis le début.
     */
    public function liste(string $statut = "en_attente", int $limite = 100): array
    {
        $sql = "SELECT d.id, d.trimestre, d.statut, d.motif, d.traite_par, d.traite_le, d.signe_le, d.cree_le,
                       e.id AS etudiant_id, e.matricule, e.nom, e.prenom, c.nom AS classe, c.cycle,
                       c.frais_inscription, c.frais_mensuel, c.nb_mensualites,
                       (SELECT COALESCE(SUM(mv.montant), 0) FROM mouvements mv
                        WHERE mv.etudiant_id = e.id AND mv.type = 'entree'
                          AND DATE_FORMAT(mv.date_mvt, '%Y-%m') = DATE_FORMAT(d.cree_le, '%Y-%m')) AS paye_mois,
                       (SELECT COALESCE(SUM(mv.montant), 0) FROM mouvements mv
                        WHERE mv.etudiant_id = e.id AND mv.type = 'entree') AS paye_total
                FROM demandes_bulletin d
                JOIN etudiants e ON e.id = d.etudiant_id
                LEFT JOIN classes c ON c.id = e.classe_id";
        if ($statut === "en_attente") {
            $sql .= " WHERE d.statut = 'en_attente' ORDER BY d.cree_le, d.id";
        } else {
            $sql .= " WHERE d.statut <> 'en_attente' ORDER BY d.traite_le DESC, d.id DESC";
        }
        $sql .= " LIMIT " . max(1, $limite);
        return $this->pdo->query($sql)->fetchAll();
    }

    public function parId(int $id): ?array
    {
        $req = $this->pdo->prepare(
            "SELECT d.*, e.matricule, e.nom, e.prenom, e.classe_id, c.nom AS classe, c.cycle
             FROM demandes_bulletin d JOIN etudiants e ON e.id = d.etudiant_id
             LEFT JOIN classes c ON c.id = e.classe_id
             WHERE d.id = :id"
        );
        $req->execute(["id" => $id]);
        return $req->fetch() ?: null;
    }

    public function traiter(int $id, string $statut, ?string $motif, string $par): void
    {
        $req = $this->pdo->prepare(
            "UPDATE demandes_bulletin SET statut = :statut, motif = :motif, traite_par = :par, traite_le = NOW()
             WHERE id = :id AND statut = 'en_attente'"
        );
        $req->execute(["statut" => $statut, "motif" => $motif, "par" => $par, "id" => $id]);
    }

    public function nbEnAttente(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM demandes_bulletin WHERE statut = 'en_attente'")->fetchColumn();
    }

    /**
     * Signe une demande validée : on COPIE les images du moment (cachet, directeur, second signataire).
     * Ainsi un bulletin déjà signé ne change pas si une signature est remplacée plus tard.
     */
    public function signer(int $id, string $par, array $sig): void
    {
        $req = $this->pdo->prepare(
            "UPDATE demandes_bulletin SET signe_par = :par, signe_le = NOW(), sig_cachet = :cachet,
                    sig_directeur = :dir, sig_directeur_nom = :dir_nom, sig_second = :sec, sig_second_nom = :sec_nom
             WHERE id = :id AND statut = 'validee'"
        );
        $req->execute([
            "par" => $par, "cachet" => $sig["cachet"], "dir" => $sig["directeur"], "dir_nom" => $sig["directeur_nom"],
            "sec" => $sig["second"], "sec_nom" => $sig["second_nom"], "id" => $id,
        ]);
    }

    /** La signature du bulletin (étudiant, période) : la dernière demande validée et signée, ou null. */
    public function signature(int $etudiant_id, int $trimestre): ?array
    {
        $req = $this->pdo->prepare(
            "SELECT signe_par, signe_le, sig_cachet, sig_directeur, sig_directeur_nom, sig_second, sig_second_nom
             FROM demandes_bulletin
             WHERE etudiant_id = :id AND trimestre = :t AND statut = 'validee' AND signe_le IS NOT NULL
             ORDER BY signe_le DESC LIMIT 1"
        );
        $req->execute(["id" => $etudiant_id, "t" => $trimestre]);
        return $req->fetch() ?: null;
    }

    /** L'image $fichier figure-t-elle sur un bulletin signé de cet étudiant ? */
    public function imageDeEtudiant(int $etudiant_id, string $fichier): bool
    {
        $req = $this->pdo->prepare(
            "SELECT 1 FROM demandes_bulletin
             WHERE etudiant_id = :id AND signe_le IS NOT NULL
               AND (sig_cachet = :f1 OR sig_directeur = :f2 OR sig_second = :f3) LIMIT 1"
        );
        $req->execute(["id" => $etudiant_id, "f1" => $fichier, "f2" => $fichier, "f3" => $fichier]);
        return (bool) $req->fetchColumn();
    }
}
