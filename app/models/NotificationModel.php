<?php
// app/models/NotificationModel.php
// Deux sortes de notifications :
//   1) ENREGISTRÉES dans la table notifications : une décision du directeur (bulletin accordé,
//      rapport validé, inscription refusée...). Elles ont un état lu / non lu.
//   2) CALCULÉES à chaque visite (rappels) : prochains cours et compositions proches de l'étudiant.
//      Rien à enregistrer : on les déduit de l'emploi du temps et du calendrier des compositions.

class NotificationModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /* ---------- 1) Notifications enregistrées ---------- */

    public function pourEtudiant(int $etudiant_id, string $message, ?string $lien = null): void
    {
        $req = $this->pdo->prepare("INSERT INTO notifications (etudiant_id, message, lien) VALUES (:id, :message, :lien)");
        $req->execute(["id" => $etudiant_id, "message" => mb_substr($message, 0, 255), "lien" => $lien]);
    }

    public function pourPersonnel(string $login, string $message, ?string $lien = null): void
    {
        $req = $this->pdo->prepare("INSERT INTO notifications (login, message, lien) VALUES (:login, :message, :lien)");
        $req->execute(["login" => $login, "message" => mb_substr($message, 0, 255), "lien" => $lien]);
    }

    /**
     * Notifications de l'utilisateur connecté : un étudiant ($etudiant_id) ou un membre du personnel ($login).
     */
    public function liste(?int $etudiant_id, ?string $login, int $limite = 50): array
    {
        [$where, $params] = $this->destinataire($etudiant_id, $login);
        $req = $this->pdo->prepare(
            "SELECT id, message, lien, lue, cree_le FROM notifications WHERE $where
             ORDER BY cree_le DESC, id DESC LIMIT " . max(1, $limite)
        );
        $req->execute($params);
        return $req->fetchAll();
    }

    public function nbNonLues(?int $etudiant_id, ?string $login): int
    {
        [$where, $params] = $this->destinataire($etudiant_id, $login);
        $req = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE lue = 0 AND $where");
        $req->execute($params);
        return (int) $req->fetchColumn();
    }

    public function marquerLues(?int $etudiant_id, ?string $login): void
    {
        [$where, $params] = $this->destinataire($etudiant_id, $login);
        $req = $this->pdo->prepare("UPDATE notifications SET lue = 1 WHERE lue = 0 AND $where");
        $req->execute($params);
    }

    /** Condition SQL du destinataire (le texte SQL est fixe ; seules les valeurs passent en marqueurs). */
    private function destinataire(?int $etudiant_id, ?string $login): array
    {
        if ($etudiant_id !== null) {
            return ["etudiant_id = :id", ["id" => $etudiant_id]];
        }
        return ["login = :login", ["login" => (string) $login]];
    }

    /* ---------- 2) Rappels calculés pour un étudiant ---------- */

    /**
     * Rappels d'un étudiant : ses 3 prochains cours et ses compositions des 7 prochains jours.
     * Chaque rappel : icone, texte, lien, urgent (true = badge rouge).
     */
    public function rappelsEtudiant(?int $classe_id): array
    {
        if ($classe_id === null) {
            return [];
        }
        $rappels = [];

        // Prochains cours : la suite d'aujourd'hui, puis le prochain jour de cours (le dimanche n'en a pas).
        $planning = new PlanningModel($this->pdo);
        // Université : seulement les cours du semestre en cours
        $cycle = $this->pdo->prepare("SELECT cycle FROM classes WHERE id = :id");
        $cycle->execute(["id" => $classe_id]);
        $cycle = $cycle->fetchColumn() ?: null;
        $cours = $planning->coursClasse($classe_id, $cycle === "universite" ? periode_en_cours("universite") : null);
        $aujourdhui = (int) date("N");      // 1 = lundi ... 7 = dimanche
        $maintenant = date("H:i:s");
        $prochains = [];
        for ($decalage = 0; $decalage <= 7 && count($prochains) < 3; $decalage++) {
            $jour = (($aujourdhui - 1 + $decalage) % 7) + 1;
            foreach ($cours as $c) {
                if ((int) $c["jour"] !== $jour || ($decalage === 0 && $c["heure_fin"] <= $maintenant)) {
                    continue;
                }
                $quand = $decalage === 0 ? "aujourd'hui" : ($decalage === 1 ? "demain" : mb_strtolower(jours()[$jour]));
                $enCours = $decalage === 0 && $c["heure_debut"] <= $maintenant;
                $prochains[] = [
                    "icone"  => "📚",
                    "texte"  => ($enCours ? "En ce moment : " : "Prochain cours : ") . $c["matiere"] . ", " . $quand
                                . " à " . heure_fr($c["heure_debut"]) . ($c["salle"] !== null ? " (" . $c["salle"] . ")" : ""),
                    "lien"   => "action=mon_emploi_du_temps",
                    "urgent" => $decalage === 0,
                ];
                if (count($prochains) >= 3) {
                    break;
                }
            }
        }
        $rappels = $prochains;

        // Compositions des 7 prochains jours
        foreach ($planning->compositions($classe_id, true, 20) as $cp) {
            $j = (int) floor((strtotime($cp["date_compo"]) - strtotime(date("Y-m-d"))) / 86400);
            if ($j > 7) {
                break;   // la liste est triée par date : les suivantes sont encore plus loin
            }
            $quand = $j === 0 ? "aujourd'hui" : ($j === 1 ? "demain" : "dans " . $j . " jours (" . date_fr($cp["date_compo"]) . ")");
            $rappels[] = [
                "icone"  => "📝",
                "texte"  => libelle_examen($cp["cycle"], $cp["session"]) . " : " . $cp["matiere"] . " " . $quand . " à " . heure_fr($cp["heure_debut"])
                            . ($cp["salle"] !== null ? " (" . $cp["salle"] . ")" : "") . ". Révisez bien !",
                "lien"   => "action=mon_espace",
                "urgent" => $j <= 2,
            ];
        }
        return $rappels;
    }
}
