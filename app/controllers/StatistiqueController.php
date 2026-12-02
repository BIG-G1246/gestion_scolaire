<?php
// app/controllers/StatistiqueController.php
// Statistiques avancées (édition Premium, directeur) : graphiques dessinés avec Chart.js.
// Le PHP prépare les chiffres, les passe à JavaScript en JSON (json_encode), et Chart.js dessine.

class StatistiqueController
{
    private StatModel $stats;

    public function __construct(PDO $pdo)
    {
        $this->stats = new StatModel($pdo);
    }

    /** action=statistiques&t=1 */
    public function index(): void
    {
        exiger_admin();
        exiger_fonction("statistiques");
        $trimestre    = trimestre_demande();
        $globaux      = $this->stats->resultatsGlobaux($trimestre);
        $par_classe   = array_values(array_filter($this->stats->parClasse($trimestre), fn($c) => (int) $c["classes"] > 0));
        $mentions     = $this->stats->repartitionMentions($trimestre);
        $par_sexe     = $this->stats->parCycleEtSexe($trimestre);
        $recouvrement = $this->stats->recouvrement();
        $caisse       = $this->stats->caisseParMois();
        $meilleurs    = $this->stats->classement($trimestre, "DESC", 10);
        $difficulte   = $this->stats->classement($trimestre, "ASC", 10);
        $titre        = "Statistiques avancées";
        require RACINE . "/app/views/statistiques/index.php";
    }
}
