<?php
// bin/generer_migration_v5.php
// Fabrique le fichier sql/migration_v5_congo.sql (version 5 : système congolais).
// Vous n'avez PAS besoin de le lancer : le fichier SQL est déjà fourni.
// Il sert si vous voulez changer une matière, un coefficient ou un tarif puis tout régénérer :
//   C:\xampp\php\php.exe bin\generer_migration_v5.php
//
// Principe : on décrit les programmes (matière => [coefficient, heures par semaine]) dans des
// tableaux PHP, puis un petit algorithme place chaque cours dans la semaine en vérifiant que
// la classe, l'enseignant et la salle ne sont jamais pris deux fois à la même heure.

mt_srand(2026);   // hasard "reproductible" : le même fichier est produit à chaque lancement

const FR = "Français", MA = "Mathématiques", AN = "Anglais", HG = "Histoire-Géographie",
      ECM = "Éducation civique et morale", SVT = "Sciences de la vie et de la Terre",
      SP = "Sciences physiques", EPS = "Éducation physique et sportive", INFO = "Informatique",
      PHI = "Philosophie", ESP = "Espagnol";

// ---------------------------------------------------------------------------
// 1) Collège et lycée : [coefficient, heures par semaine]
//    Inspiré des barèmes du BEPC et du BAC congolais. Pas de philosophie au collège.
// ---------------------------------------------------------------------------
$programmes = [
    "6e" => [FR => [4, 6], MA => [4, 5], AN => [2, 3], HG => [2, 3], SVT => [2, 2], ECM => [1, 1], EPS => [1, 2], INFO => [1, 1]],
    "5e" => [FR => [4, 6], MA => [4, 5], AN => [2, 3], HG => [2, 3], SVT => [2, 2], ECM => [1, 1], EPS => [1, 2], INFO => [1, 1]],
    "4e" => [FR => [4, 5], MA => [4, 5], AN => [2, 3], HG => [2, 3], SVT => [2, 2], SP => [2, 2], ECM => [1, 1], EPS => [1, 2], INFO => [1, 1]],
    "3e" => [FR => [4, 5], MA => [4, 5], AN => [2, 3], HG => [2, 3], SVT => [2, 3], SP => [2, 3], ECM => [1, 1], EPS => [1, 2]],
    // Lycée : la série change les coefficients. A = lettres, C = maths-physique, D = sciences de la vie.
    "Seconde A"   => [FR => [4, 5], AN => [3, 4], HG => [3, 4], ESP => [2, 3], MA => [2, 3], SVT => [1, 2], SP => [1, 2], PHI => [2, 2], ECM => [1, 1], EPS => [1, 2]],
    "Seconde C"   => [MA => [5, 6], SP => [4, 5], SVT => [3, 3], FR => [3, 4], AN => [2, 3], HG => [2, 2], PHI => [1, 1], ECM => [1, 1], EPS => [1, 2]],
    "Première A"  => [FR => [5, 5], PHI => [3, 4], AN => [3, 4], HG => [3, 4], ESP => [2, 3], MA => [2, 2], SVT => [1, 1], EPS => [1, 2]],
    "Première C"  => [MA => [5, 6], SP => [5, 5], SVT => [2, 3], FR => [3, 4], PHI => [2, 2], AN => [2, 2], HG => [2, 2], EPS => [1, 2]],
    "Première D"  => [SVT => [5, 5], MA => [4, 5], SP => [4, 5], FR => [3, 4], PHI => [2, 2], AN => [2, 2], HG => [2, 2], EPS => [1, 2]],
    "Terminale A" => [PHI => [5, 7], FR => [4, 5], AN => [3, 4], HG => [3, 4], ESP => [2, 3], MA => [2, 2], SVT => [1, 1], EPS => [1, 2]],
    "Terminale C" => [MA => [5, 7], SP => [5, 6], SVT => [2, 3], PHI => [2, 3], FR => [2, 2], AN => [2, 2], HG => [2, 2], EPS => [1, 2]],
    "Terminale D" => [SVT => [5, 6], MA => [4, 5], SP => [4, 5], PHI => [2, 3], FR => [2, 2], AN => [2, 2], HG => [2, 2], EPS => [1, 2]],
];

// Classes du collège et du lycée : nom => [cycle, ordre, programme, inscription, mensualité]
// Tarifs d'un établissement privé de Brazzaville (FCFA), 9 mensualités d'octobre à juin.
$classes = [];
$ordre = 10;
foreach (["6e" => [25000, 15000], "5e" => [25000, 15000], "4e" => [25000, 17500], "3e" => [30000, 20000]] as $niv => [$ins, $mens]) {
    foreach (["A", "B", "C"] as $lettre) {
        $classes["$niv $lettre"] = ["college", $ordre++, $niv, $ins, $mens, 9, null];
    }
    $ordre = (intdiv($ordre, 10) + 1) * 10;
}
$lycee = [
    "Seconde A" => 50, "Seconde C" => 51, "Seconde C2" => 52,
    "Première A" => 60, "Première C" => 61, "Première D" => 62, "Première D2" => 63,
    "Terminale A" => 70, "Terminale C" => 71, "Terminale D" => 72, "Terminale D2" => 73,
];
$tarifs_lycee = ["Seconde" => [35000, 22500], "Première" => [35000, 25000], "Terminale" => [40000, 30000]];
foreach ($lycee as $nom => $o) {
    $prog = preg_replace('/2$/', "", $nom);              // "Seconde C2" suit le programme "Seconde C"
    [$ins, $mens] = $tarifs_lycee[explode(" ", $nom)[0]];
    $classes[$nom] = ["lycee", $o, $prog, $ins, $mens, 9, null];
}

// ---------------------------------------------------------------------------
// 2) Université privée (système LMD) : 7 filières, Licence 1 à 3, 2 semestres par an.
//    Chaque semestre = 5 unités d'enseignement (UE) pour 30 crédits.
//    Crédits : 8 => 6 h/semaine, 6 => 4 h, 5 => 2 h.
// ---------------------------------------------------------------------------
$filieres = [
    "Génie logiciel" => ["GL", [65000, 70000, 75000], [
        1 => [["Algorithmique et structures de données", 8], ["Mathématiques pour l'informatique", 6], ["Architecture des ordinateurs", 6], ["Bureautique et outils numériques", 5], ["Anglais technique 1", 5]],
        2 => [["Programmation en langage C", 8], ["Systèmes d'exploitation (Linux)", 6], ["Bases de données relationnelles", 6], ["Électronique numérique", 5], ["Techniques d'expression et de communication", 5]],
        3 => [["Programmation orientée objet (Java)", 8], ["Analyse et conception UML", 6], ["Réseaux informatiques", 6], ["Probabilités et statistiques", 5], ["Anglais technique 2", 5]],
        4 => [["Génie logiciel et méthodes agiles", 8], ["Programmation web", 6], ["Administration de bases de données", 6], ["Recherche opérationnelle", 5], ["Droit de l'informatique", 5]],
        5 => [["Architecture logicielle et design patterns", 8], ["Développement mobile", 6], ["Tests et qualité logicielle", 6], ["Sécurité des applications", 5], ["Gestion de projet informatique", 5]],
        6 => [["Projet tutoré et stage", 8], ["Intelligence artificielle", 6], ["Cloud et DevOps", 6], ["Entrepreneuriat", 5], ["Anglais professionnel", 5]],
    ]],
    "Développement Full stack" => ["DFS", [65000, 70000, 75000], [
        1 => [["Algorithmique et programmation", 8], ["HTML5 et CSS3", 6], ["Mathématiques pour l'informatique", 6], ["Bureautique et outils numériques", 5], ["Anglais technique 1", 5]],
        2 => [["JavaScript fondamental", 8], ["Bases de données relationnelles", 6], ["Systèmes d'exploitation (Linux)", 6], ["UX/UI design", 5], ["Techniques d'expression et de communication", 5]],
        3 => [["PHP et MySQL", 8], ["Framework front-end (React)", 6], ["Git et travail collaboratif", 6], ["Analyse et conception UML", 5], ["Anglais technique 2", 5]],
        4 => [["Framework back-end (Laravel)", 8], ["API REST et Node.js", 6], ["Programmation orientée objet (Java)", 6], ["Marketing digital et référencement", 5], ["Droit de l'informatique", 5]],
        5 => [["Développement mobile", 8], ["Architecture logicielle et design patterns", 6], ["Sécurité des applications", 6], ["Tests et qualité logicielle", 5], ["Gestion de projet informatique", 5]],
        6 => [["Projet tutoré et stage", 8], ["E-commerce et paiement Mobile Money", 6], ["Cloud et DevOps", 6], ["Entrepreneuriat", 5], ["Anglais professionnel", 5]],
    ]],
    "Réseaux et télécommunications" => ["RT", [60000, 65000, 70000], [
        1 => [["Électricité générale", 8], ["Mathématiques générales", 6], ["Architecture des ordinateurs", 6], ["Bureautique et outils numériques", 5], ["Anglais technique 1", 5]],
        2 => [["Réseaux informatiques", 8], ["Électronique analogique", 6], ["Systèmes d'exploitation (Linux)", 6], ["Algorithmique et programmation", 5], ["Techniques d'expression et de communication", 5]],
        3 => [["Routage et commutation (Cisco)", 8], ["Transmission et télécommunications", 6], ["Administration Windows Server", 6], ["Probabilités et statistiques", 5], ["Anglais technique 2", 5]],
        4 => [["Réseaux sans fil et fibre optique", 8], ["Téléphonie sur IP", 6], ["Programmation Python pour les réseaux", 6], ["Traitement du signal", 5], ["Droit de l'informatique", 5]],
        5 => [["Sécurité des réseaux", 8], ["Réseaux mobiles 4G et 5G", 6], ["Virtualisation", 6], ["Supervision des réseaux", 5], ["Gestion de projet informatique", 5]],
        6 => [["Projet tutoré et stage", 8], ["Cybersécurité et audit", 6], ["Cloud et DevOps", 6], ["Entrepreneuriat", 5], ["Anglais professionnel", 5]],
    ]],
    "Maintenance industrielle" => ["MI", [60000, 65000, 70000], [
        1 => [["Mathématiques générales", 8], ["Électricité générale", 6], ["Mécanique générale", 6], ["Dessin technique", 5], ["Anglais technique 1", 5]],
        2 => [["Électrotechnique", 8], ["Résistance des matériaux", 6], ["Thermodynamique", 6], ["Technologie de fabrication", 5], ["Techniques d'expression et de communication", 5]],
        3 => [["Automatismes industriels", 8], ["Hydraulique et pneumatique", 6], ["Machines électriques", 6], ["DAO et CAO (AutoCAD)", 5], ["Anglais technique 2", 5]],
        4 => [["Maintenance préventive et corrective", 8], ["Électronique de puissance", 6], ["Automates programmables industriels", 6], ["Hygiène, sécurité et environnement", 5], ["Droit du travail", 5]],
        5 => [["GMAO et gestion de la maintenance", 8], ["Maintenance des installations pétrolières", 6], ["Froid et climatisation", 6], ["Fiabilité et sûreté de fonctionnement", 5], ["Gestion de projet industriel", 5]],
        6 => [["Projet tutoré et stage", 8], ["Énergies renouvelables", 6], ["Management de la qualité", 6], ["Entrepreneuriat", 5], ["Anglais professionnel", 5]],
    ]],
    "Biologie" => ["BIO", [50000, 55000, 60000], [
        1 => [["Biologie cellulaire", 8], ["Chimie générale", 6], ["Mathématiques générales", 6], ["Physique générale", 5], ["Anglais scientifique", 5]],
        2 => [["Biologie animale", 8], ["Biologie végétale", 6], ["Chimie organique", 6], ["Géologie", 5], ["Techniques d'expression et de communication", 5]],
        3 => [["Biochimie", 8], ["Microbiologie", 6], ["Génétique", 6], ["Biostatistiques", 5], ["Anglais technique 2", 5]],
        4 => [["Physiologie animale", 8], ["Physiologie végétale", 6], ["Écologie", 6], ["Immunologie", 5], ["Informatique appliquée", 5]],
        5 => [["Biologie moléculaire", 8], ["Parasitologie", 6], ["Écologie des forêts du bassin du Congo", 6], ["Pharmacologie", 5], ["Méthodologie de la recherche", 5]],
        6 => [["Projet tutoré et stage", 8], ["Biotechnologies", 6], ["Agronomie et production végétale", 6], ["Entrepreneuriat", 5], ["Anglais professionnel", 5]],
    ]],
    "Économie" => ["ECO", [45000, 50000, 55000], [
        1 => [["Microéconomie 1", 8], ["Mathématiques générales", 6], ["Comptabilité générale", 6], ["Introduction au droit", 5], ["Anglais des affaires", 5]],
        2 => [["Macroéconomie 1", 8], ["Statistiques descriptives", 6], ["Histoire des faits économiques", 6], ["Bureautique et outils numériques", 5], ["Techniques d'expression et de communication", 5]],
        3 => [["Microéconomie 2", 8], ["Macroéconomie 2", 6], ["Comptabilité analytique", 6], ["Probabilités et statistiques", 5], ["Anglais technique 2", 5]],
        4 => [["Économie monétaire et bancaire", 8], ["Finances publiques", 6], ["Économétrie", 6], ["Économie du développement", 5], ["Droit des affaires OHADA", 5]],
        5 => [["Économie internationale", 8], ["Économie de la zone CEMAC", 6], ["Analyse financière", 6], ["Gestion des entreprises", 5], ["Méthodologie de la recherche", 5]],
        6 => [["Projet tutoré et stage", 8], ["Économie pétrolière et des ressources naturelles", 6], ["Politique économique", 6], ["Entrepreneuriat", 5], ["Anglais professionnel", 5]],
    ]],
    "Sciences juridiques" => ["DRT", [45000, 50000, 55000], [
        1 => [["Introduction au droit", 8], ["Droit constitutionnel", 6], ["Histoire des institutions", 6], ["Microéconomie 1", 5], ["Techniques d'expression et de communication", 5]],
        2 => [["Droit civil : les personnes et la famille", 8], ["Institutions administratives", 6], ["Relations internationales", 6], ["Méthodologie juridique", 5], ["Anglais juridique", 5]],
        3 => [["Droit des obligations", 8], ["Droit administratif", 6], ["Droit pénal général", 6], ["Finances publiques", 5], ["Anglais technique 2", 5]],
        4 => [["Droit des affaires OHADA", 8], ["Droit du travail", 6], ["Procédure civile", 6], ["Droit fiscal", 5], ["Informatique appliquée", 5]],
        5 => [["Droit des sociétés OHADA", 8], ["Droit international public", 6], ["Procédure pénale", 6], ["Droit foncier congolais", 5], ["Méthodologie de la recherche", 5]],
        6 => [["Projet tutoré et stage", 8], ["Droit de l'environnement et des mines", 6], ["Droit bancaire CEMAC", 6], ["Entrepreneuriat", 5], ["Anglais professionnel", 5]],
    ]],
];
$heures_ue = [8 => 6, 6 => 4, 5 => 2];

// Programmes de l'université : "L1 Génie logiciel" => [matière => [crédits, heures, semestre 1|2]]
$o = 80;
foreach ($filieres as $filiere => [$code, $mensualites, $semestres]) {
    for ($niv = 1; $niv <= 3; $niv++) {
        $nom = "L$niv $filiere";
        $prog = [];
        foreach ([1, 2] as $s) {
            foreach ($semestres[($niv - 1) * 2 + $s] as [$ue, $credits]) {
                $prog[$ue] = [$credits, $heures_ue[$credits], $s];
            }
        }
        $programmes[$nom] = $prog;
        // 100 000 FCFA d'inscription + 10 mensualités (octobre à juillet)
        $classes[$nom] = ["universite", $o + ($niv - 1) * 10, $nom, 100000, $mensualites[$niv - 1], 10, $filiere];
        $salles_univ[$nom] = "Salle $code$niv";
    }
    $o++;
}
// Les anciennes classes "L1 A", "L1 B"... deviennent des filières (leurs étudiants suivent).
$renommer = ["L1 A" => "L1 Génie logiciel", "L1 B" => "L1 Économie", "L2 A" => "L2 Génie logiciel",
             "L2 B" => "L2 Économie", "L3 A" => "L3 Génie logiciel", "L3 B" => "L3 Économie"];

// ---------------------------------------------------------------------------
// 3) Enseignants (noms congolais) et salles
// ---------------------------------------------------------------------------
$noms = ["MABIALA", "NKOUNKOU", "MASSAMBA", "LOUBAKI", "MILONGO", "BOUANGA", "NGOMA", "MALONGA", "MBOUNGOU",
         "OKEMBA", "ITOUA", "OBAMBI", "ONDONGO", "ELENGA", "IBARA", "NGAKOSSO", "MOUKALA", "BITSINDOU", "SAMBA",
         "KIMBEMBE", "MAKOSSO", "TCHICAYA", "MAVOUNGOU", "POATY", "TATY", "PAMBOU", "KOMBO", "NZABA", "GOMA",
         "MIAKASSISSA", "NDINGA", "OPOU", "EKOUNDZOLA", "MOUNKALA", "BANZOUZI", "MOUANDA", "NKODIA", "YOMBI",
         "LOEMBA", "BATANTOU", "KIBANGOU", "MBEMBA", "NGOUALA", "OSSIBI", "MOKOKO", "DZON", "AMBENDET", "LIKIBI"];
$civ = ["M.", "Mme"];
$pioche = 0;
function prochain_nom(string $prefixe = ""): string
{
    global $noms, $civ, $pioche;
    $n = $noms[$pioche % count($noms)];
    $titre = $prefixe !== "" ? $prefixe : $civ[$pioche % 2];
    $pioche++;
    return "$titre $n";
}
// Collège/lycée : chaque matière a une équipe d'enseignants ; chacun prend quelques classes.
$equipes = [];
foreach ([FR, MA, AN, HG, SVT, SP, ECM, EPS, INFO, PHI, ESP] as $m) {
    foreach (["college", "lycee"] as $cy) {
        $taille = ["college" => [FR => 4, MA => 4, AN => 3, HG => 3, SVT => 3, SP => 2, ECM => 2, EPS => 2, INFO => 1],
                   "lycee"   => [FR => 3, MA => 3, AN => 3, HG => 3, SVT => 3, SP => 3, ECM => 1, EPS => 2, PHI => 2, ESP => 1]][$cy][$m] ?? 0;
        for ($i = 0; $i < $taille; $i++) {
            $equipes[$cy][$m][] = prochain_nom();
        }
    }
}
// Université : un enseignant par UE (une UE commune à plusieurs filières garde le même enseignant).
$profs_univ = [];

// Salles spécialisées de l'université (partagées : on vérifie qu'elles ne sont pas prises deux fois)
function salle_specialisee(string $ue): ?array
{
    $info = ["Programmation", "JavaScript", "HTML", "PHP", "Framework", "Git", "API", "Développement", "Bases de données",
             "Linux", "Cloud", "Routage", "Virtualisation", "Windows", "Python", "Bureautique", "Algorithmique", "Sécurité", "UX"];
    foreach ($info as $mot) {
        if (str_contains($ue, $mot)) return ["Labo informatique 1", "Labo informatique 2", "Labo informatique 3"];
    }
    foreach (["Automat", "Électrotechnique", "Machines", "Hydraulique", "Maintenance", "Froid", "Électronique"] as $mot) {
        if (str_contains($ue, $mot)) return ["Atelier de maintenance", "Atelier électrique"];
    }
    foreach (["Biologie", "Biochimie", "Microbiologie", "Chimie", "Génétique", "Parasitologie"] as $mot) {
        if (str_contains($ue, $mot)) return ["Laboratoire de biologie", "Laboratoire de chimie"];
    }
    return null;
}

// ---------------------------------------------------------------------------
// 4) Placement des cours dans la semaine
// ---------------------------------------------------------------------------
// Collège/lycée : créneaux d'1 h. Matin 07h30-12h45 (pause 10h30-10h45), après-midi 15h-18h
// lundi, mardi, jeudi ; samedi matin jusqu'à 11h45. Les cours de 2 h ne coupent pas la pause.
$creneaux_ecole = [
    "m" => [["07:30", "08:30"], ["08:30", "09:30"], ["09:30", "10:30"], ["10:45", "11:45"], ["11:45", "12:45"]],
    "a" => [["15:00", "16:00"], ["16:00", "17:00"], ["17:00", "18:00"]],
];
$blocs2h_ecole = ["m" => [[0, 1], [1, 2], [3, 4]], "a" => [[0, 1], [1, 2]]];
$jours_ecole = [1 => ["m", "a"], 2 => ["m", "a"], 3 => ["m"], 4 => ["m", "a"], 5 => ["m"], 6 => ["m"]];
// Université : blocs de 2 h, du lundi au vendredi + samedi matin.
$blocs_univ = [["08:00", "10:00"], ["10:15", "12:15"], ["14:00", "16:00"], ["16:15", "18:15"]];

$occupe = [];   // $occupe["periode|jour|debut"]["prof:..."|"classe:..."|"salle:..."] = true
function libre(array $cles, string $moment): bool
{
    global $occupe;
    foreach ($cles as $c) {
        if (isset($occupe[$moment][$c])) return false;
    }
    return true;
}
function reserver(array $cles, string $moment): void
{
    global $occupe;
    foreach ($cles as $c) $occupe[$moment][$c] = true;
}

$cours = [];   // [classe, matiere, periode|null, jour, debut, fin, salle, enseignant]
$prof_de = []; // [classe][matiere] = enseignant (sert aussi aux compositions)

foreach ($classes as $nom => [$cycle, , $prog_nom]) {
    $prog = $programmes[$prog_nom];
    $salle_classe = $cycle === "universite" ? $salles_univ[$nom] : "Salle " . $nom;

    if ($cycle !== "universite") {
        // Découpe les heures en blocs de 2 h (+ 1 h s'il reste) ; les plus gros d'abord.
        $blocs = [];
        foreach ($prog as $matiere => [, $h]) {
            for ($i = 0; $i < intdiv($h, 2); $i++) $blocs[] = [$matiere, 2];
            if ($h % 2) $blocs[] = [$matiere, 1];
        }
        usort($blocs, fn($a, $b) => $b[1] <=> $a[1]);
        $jour_depart = mt_rand(1, 6);
        $equipe_idx = crc32($nom);
        foreach ($blocs as $k => [$matiere, $duree]) {
            $equipe = $equipes[$cycle][$matiere];
            $place = false;
            // On essaie d'abord l'enseignant "titulaire" de la classe, puis ses collègues.
            for ($essai = 0; $essai < count($equipe) && !$place; $essai++) {
                $prof = $prof_de[$nom][$matiere] ?? $equipe[($equipe_idx + $essai) % count($equipe)];
                if ($essai > 0) $prof = $equipe[($equipe_idx + $essai) % count($equipe)];
                foreach ([false, true] as $meme_jour_permis) {
                    for ($d = 0; $d < 6 && !$place; $d++) {
                        $jour = ($jour_depart + $k + $d) % 6 + 1;
                        if (!$meme_jour_permis) {
                            $deja = array_filter($cours, fn($c) => $c[0] === $nom && $c[1] === $matiere && $c[3] === $jour);
                            if ($deja) continue;
                        }
                        // L'EPS se fait de préférence l'après-midi (moins de chaleur à Brazzaville... sauf à 15 h !)
                        $moments = $matiere === EPS ? array_reverse($jours_ecole[$jour]) : $jours_ecole[$jour];
                        foreach ($moments as $demi) {
                            $positions = $duree === 2 ? $blocs2h_ecole[$demi] : array_map(fn($i) => [$i], array_keys($creneaux_ecole[$demi]));
                            foreach ($positions as $pos) {
                                if ($jour === 6 && max($pos) > 3) continue;   // samedi : fin à 11h45
                                $salle = $matiere === INFO ? "Salle informatique" : ($matiere === EPS ? "Terrain de sport" : $salle_classe);
                                $cles = ["prof:$prof", "classe:$nom"];
                                if ($matiere === INFO) $cles[] = "salle:$salle";
                                $ok = true;
                                foreach ($pos as $p) $ok = $ok && libre($cles, "0|$jour|$demi$p");
                                if (!$ok) continue;
                                foreach ($pos as $p) reserver($cles, "0|$jour|$demi$p");
                                $cours[] = [$nom, $matiere, null, $jour, $creneaux_ecole[$demi][$pos[0]][0], $creneaux_ecole[$demi][end($pos)][1], $salle, $prof];
                                $prof_de[$nom][$matiere] = $prof;
                                $place = true;
                                break 2;
                            }
                        }
                    }
                    if ($place) break;
                }
            }
            if (!$place) fwrite(STDERR, "Impossible de placer $matiere en $nom\n");
        }
        continue;
    }

    // Université : un emploi du temps par semestre.
    foreach ([1, 2] as $sem) {
        $blocs = [];
        foreach ($prog as $ue => [, $h, $s]) {
            if ($s !== $sem) continue;
            for ($i = 0; $i < $h / 2; $i++) $blocs[] = $ue;
        }
        $jour_depart = mt_rand(1, 6);
        foreach ($blocs as $k => $ue) {
            $profs_univ[$ue] ??= prochain_nom(mt_rand(0, 2) ? "Dr" : "Pr");
            $prof = $profs_univ[$ue];
            $salles = salle_specialisee($ue) ?? [$salle_classe];
            $place = false;
            foreach ([false, true] as $meme_jour_permis) {
                for ($d = 0; $d < 6 && !$place; $d++) {
                    $jour = ($jour_depart + $k + $d) % 6 + 1;
                    if (!$meme_jour_permis) {
                        $deja = array_filter($cours, fn($c) => $c[0] === $nom && $c[1] === $ue && $c[2] === $sem && $c[3] === $jour);
                        if ($deja) continue;
                    }
                    foreach ($blocs_univ as $b => [$debut, $fin]) {
                        if ($jour === 6 && $b > 1) continue;
                        foreach ($salles as $salle) {
                            $cles = ["prof:$prof", "classe:$nom", "salle:$salle"];
                            if (!libre($cles, "$sem|$jour|u$b")) continue;
                            reserver($cles, "$sem|$jour|u$b");
                            $cours[] = [$nom, $ue, $sem, $jour, $debut, $fin, $salle, $prof];
                            $prof_de[$nom][$ue] = $prof;
                            $place = true;
                            break 2;
                        }
                    }
                }
                if ($place) break;
            }
            if (!$place) fwrite(STDERR, "Impossible de placer $ue en $nom (S$sem)\n");
        }
    }
}

// ---------------------------------------------------------------------------
// 5) Compositions (collège, lycée) et sessions d'examens (université)
// ---------------------------------------------------------------------------
$compos = [];   // [classe, matiere, periode, session|null, date, debut, fin, salle]
function jours_ouvres(string $debut, int $n): array
{
    $dates = [];
    for ($t = strtotime($debut); count($dates) < $n; $t += 86400) {
        if ((int) date("N", $t) <= 6) $dates[] = date("Y-m-d", $t);
    }
    return $dates;
}
$horaires_ecole = [["07:30", "09:30"], ["10:00", "12:00"], ["15:00", "17:00"]];
$horaires_univ  = [["08:00", "10:00"], ["10:30", "12:30"], ["14:30", "16:30"]];
foreach ($classes as $nom => [$cycle, , $prog_nom]) {
    $prog = $programmes[$prog_nom];
    $salle = $cycle === "universite" ? $salles_univ[$nom] : "Salle " . $nom;
    if ($cycle !== "universite") {
        $matieres = array_keys(array_filter($prog, fn($m) => true));
        $matieres = array_values(array_filter($matieres, fn($m) => $m !== EPS));   // l'EPS est notée en contrôle continu
        foreach ([1 => "2026-12-14", 2 => "2027-03-15"] as $t => $debut) {
            $dates = jours_ouvres($debut, 4);
            foreach ($matieres as $i => $m) {
                [$hd, $hf] = $horaires_ecole[$i % 3];
                $compos[] = [$nom, $m, $t, null, $dates[intdiv($i, 3)], $hd, $hf, $salle];
            }
        }
        continue;
    }
    // Session normale puis session de rattrapage pour chaque semestre.
    $sessions = [[1, "normale", "2027-01-25"], [1, "rattrapage", "2027-02-22"], [2, "normale", "2027-06-21"], [2, "rattrapage", "2027-07-12"]];
    foreach ($sessions as [$sem, $session, $debut]) {
        $ues = array_keys(array_filter($prog, fn($u) => $u[2] === $sem));
        $dates = jours_ouvres($debut, 2);
        foreach ($ues as $i => $ue) {
            [$hd, $hf] = $horaires_univ[$i % 3];
            $compos[] = [$nom, $ue, $sem, $session, $dates[intdiv($i, 3)], $hd, $hf, $salle];
        }
    }
}

// ---------------------------------------------------------------------------
// 6) Étudiants de démonstration (lycée et université), notes, paiements, parents
// ---------------------------------------------------------------------------
$nouveaux = [
    // matricule, nom, prénom, sexe, classe, tel
    ["E2026011", "MASSAMBA", "Prince", "Masculin", "Terminale C", "06 612 45 78"],
    ["E2026012", "NKOUNKOU", "Ruth", "Feminin", "Terminale C", "05 523 11 09"],
    ["E2026013", "LOUBAKI", "Bénédicte", "Feminin", "Première A", "06 845 32 10"],
    ["E2026014", "OBAMBI", "Arnold", "Masculin", "Première A", "04 401 22 63"],
    ["E2026015", "TCHICAYA", "Merveille", "Feminin", "Seconde C", "06 977 40 18"],
    ["E2026016", "ELENGA", "Christian", "Masculin", "Seconde C", "05 530 66 42"],
    ["U2026001", "MAKOSSO", "Jordy", "Masculin", "L1 Génie logiciel", "06 650 12 34"],
    ["U2026002", "POATY", "Exaucée", "Feminin", "L1 Génie logiciel", "05 044 87 21"],
    ["U2026003", "KOMBO", "Steve", "Masculin", "L1 Génie logiciel", "06 411 09 55"],
    ["U2026004", "NZABA", "Gloire", "Feminin", "L1 Génie logiciel", "04 023 56 70"],
    ["U2026005", "MIAKASSISSA", "Dan", "Masculin", "L2 Développement Full stack", "06 928 33 47"],
    ["U2026006", "BANZOUZI", "Plamedie", "Feminin", "L2 Développement Full stack", "05 551 78 02"],
    ["U2026007", "NDINGA", "Fiacre", "Masculin", "L2 Développement Full stack", "06 734 21 90"],
    ["U2026008", "MOUANDA", "Joëlle", "Feminin", "L3 Économie", "06 602 44 13"],
    ["U2026009", "OSSIBI", "Hervé", "Masculin", "L3 Économie", "05 065 90 81"],
    ["U2026010", "YOMBI", "Christelle", "Feminin", "L1 Maintenance industrielle", "06 880 16 27"],
    ["U2026011", "NGOUALA", "Brel", "Masculin", "L1 Maintenance industrielle", "04 470 35 66"],
    ["U2026012", "KIBANGOU", "Sarah", "Feminin", "L2 Biologie", "06 615 72 48"],
    ["U2026013", "LIKIBI", "Rodrigue", "Masculin", "L2 Biologie", "05 388 04 19"],
];
$anciens = ["E2026001" => "6e A", "E2026002" => "6e A", "E2026007" => "6e A", "E2026003" => "3e B", "E2026004" => "3e B",
            "E2026008" => "3e B", "E2026005" => "Terminale D", "E2026009" => "Terminale D", "E2026010" => "Terminale D"];
$prenoms_parents = ["Jean-Pierre", "Marie-Claire", "Alphonse", "Germaine", "Célestin", "Albertine", "Dieudonné", "Pélagie", "Gaston", "Honorine"];

$notes = [];      // [matricule, matiere, periode, valeur, rattrapage|null]
$parents = [];    // [matricule, nom, tel]
$paiements = [];  // [matricule, montant, motif, date]
$niveau = [];     // matricule => "fort"|"moyen"|"faible"
$tous = $anciens;
foreach ($nouveaux as $n) $tous[$n[0]] = $n[4];
$i = 0;
foreach ($tous as $mat => $classe) {
    $niveau = [13.5, 11.5, 9.5, 15][$i % 4];   // chaque élève a un "niveau" moyen différent
    $cycle = $classes[$classe][0];
    $prog = $programmes[$classes[$classe][2]];
    foreach ($prog as $matiere => $info) {
        $periode = $cycle === "universite" ? $info[2] : 1;
        if ($cycle === "universite" && $periode === 2) continue;   // le semestre 2 n'a pas commencé
        $v = max(3, min(19.5, round(($niveau + mt_rand(-40, 40) / 10) * 2) / 2));
        $ratt = null;
        if ($cycle === "universite" && $v < 10 && mt_rand(0, 1)) {
            $ratt = max($v, min(16, round(($v + mt_rand(10, 50) / 10) * 2) / 2));   // session de rattrapage
        }
        $notes[] = [$mat, $matiere, $periode, $v, $ratt];
    }
    $nom_famille = array_values(array_filter($nouveaux, fn($n) => $n[0] === $mat))[0][1] ?? null;
    $parents[] = [$mat, $prenoms_parents[$i % 10], sprintf("06 %03d %02d %02d", mt_rand(100, 999), mt_rand(10, 99), mt_rand(10, 99)), $nom_famille];
    // Paiements : inscription + mensualités (certains sont en retard, pour la démonstration)
    [, , , $ins, $mens] = $classes[$classe];
    if (!isset($anciens[$mat])) {
        $paiements[] = [$mat, $ins, "Frais d'inscription " . $classe, "2026-09-" . sprintf("%02d", 20 + $i % 9)];
        $mois_payes = [2, 1, 0, 2][$i % 4];
        foreach (array_slice(["octobre" => "2026-10-05", "novembre" => "2026-11-04"], 0, $mois_payes) as $mois => $date) {
            $paiements[] = [$mat, $mens, "Mensualité $mois 2026", $date];
        }
    }
    $i++;
}

// ---------------------------------------------------------------------------
// 7) Écriture du fichier SQL
// ---------------------------------------------------------------------------
function q(?string $v): string
{
    return $v === null ? "NULL" : "'" . str_replace(["\\", "'"], ["\\\\", "''"], $v) . "'";
}
function inserer(string $table, array $colonnes, array $lignes, int $par = 60): string
{
    $sql = "";
    foreach (array_chunk($lignes, $par) as $paquet) {
        $sql .= "INSERT INTO $table (" . implode(", ", $colonnes) . ") VALUES\n";
        $sql .= implode(",\n", array_map(fn($l) => "(" . implode(", ", array_map(
            fn($v) => is_int($v) || is_float($v) ? (string) $v : q($v), $l)) . ")", $paquet)) . ";\n";
    }
    return $sql;
}

$sql = file_get_contents(__DIR__ . "/migration_v5_schema.sql");
$sql .= "\n-- =====================================================================\n";
$sql .= "-- DONNÉES (fichier fabriqué par bin/generer_migration_v5.php)\n";
$sql .= "-- =====================================================================\n\n";

$sql .= "-- Les anciennes classes de licence deviennent des filières.\n";
foreach ($renommer as $ancien => $nouveau) {
    $sql .= "UPDATE classes SET nom = " . q($nouveau) . " WHERE nom = " . q($ancien)
          . " AND NOT EXISTS (SELECT 1 FROM (SELECT nom FROM classes) AS x WHERE x.nom = " . q($nouveau) . ");\n";
}

$sql .= "\n-- Toutes les classes, avec leurs tarifs (FCFA) et leur salle.\n";
$lignes = [];
foreach ($classes as $nom => [$cycle, $ordre, , $ins, $mens, $nb, $filiere]) {
    $salle = $cycle === "universite" ? $salles_univ[$nom] : "Salle " . $nom;
    $lignes[] = [$nom, $cycle, $filiere, $ordre, $ins, $mens, $nb, $salle];
}
$sql .= rtrim(inserer("classes", ["nom", "cycle", "filiere", "ordre", "frais_inscription", "frais_mensuel", "nb_mensualites", "salle"], $lignes, 100), ";\n")
      . "\nON DUPLICATE KEY UPDATE cycle = VALUES(cycle), filiere = VALUES(filiere), ordre = VALUES(ordre),\n"
      . "    frais_inscription = VALUES(frais_inscription), frais_mensuel = VALUES(frais_mensuel),\n"
      . "    nb_mensualites = VALUES(nb_mensualites), salle = VALUES(salle);\n";

$sql .= "\n-- Matières (coefficient par défaut = 1 ; le vrai coefficient est dans la table programme).\n";
$toutes = [];
foreach ($programmes as $prog) foreach ($prog as $m => $_) $toutes[$m] = true;
$sql .= "INSERT IGNORE INTO matieres (nom, coefficient) VALUES\n"
      . implode(",\n", array_map(fn($m) => "(" . q($m) . ", 1)", array_keys($toutes))) . ";\n";

$sql .= "\n-- Programme de chaque classe : matières, coefficients (crédits à l'université), heures, semestre.\n";
$sql .= "CREATE TEMPORARY TABLE tmp_programme (classe VARCHAR(50), matiere VARCHAR(120), coefficient TINYINT, heures TINYINT, semestre TINYINT NULL) DEFAULT CHARSET=utf8mb4;\n";
$lignes = [];
foreach ($classes as $nom => [$cycle, , $prog_nom]) {
    foreach ($programmes[$prog_nom] as $m => $info) {
        $lignes[] = [$nom, $m, $info[0], $info[1], $info[2] ?? null];
    }
}
$sql .= inserer("tmp_programme", ["classe", "matiere", "coefficient", "heures", "semestre"], $lignes, 150);
$sql .= "INSERT INTO programme (classe_id, matiere_id, coefficient, heures, semestre)
SELECT c.id, m.id, t.coefficient, t.heures, t.semestre
FROM tmp_programme t JOIN classes c ON c.nom = t.classe JOIN matieres m ON m.nom = t.matiere
ON DUPLICATE KEY UPDATE coefficient = VALUES(coefficient), heures = VALUES(heures), semestre = VALUES(semestre);\n";

$sql .= "\n-- Emplois du temps : on remplace ceux des classes ci-dessus.\n";
$sql .= "CREATE TEMPORARY TABLE tmp_cours (classe VARCHAR(50), matiere VARCHAR(120), periode TINYINT NULL, jour TINYINT, debut TIME, fin TIME, salle VARCHAR(30), enseignant VARCHAR(80)) DEFAULT CHARSET=utf8mb4;\n";
$sql .= inserer("tmp_cours", ["classe", "matiere", "periode", "jour", "debut", "fin", "salle", "enseignant"], $cours, 150);
$sql .= "DELETE co FROM cours co JOIN classes c ON c.id = co.classe_id WHERE c.nom IN (SELECT DISTINCT classe FROM tmp_cours);
INSERT INTO cours (classe_id, periode, matiere_id, jour, heure_debut, heure_fin, salle, enseignant)
SELECT c.id, t.periode, m.id, t.jour, t.debut, t.fin, t.salle, t.enseignant
FROM tmp_cours t JOIN classes c ON c.nom = t.classe JOIN matieres m ON m.nom = t.matiere;\n";

$sql .= "\n-- Compositions (collège, lycée) et sessions d'examens (université).\n";
$sql .= "CREATE TEMPORARY TABLE tmp_compos (classe VARCHAR(50), matiere VARCHAR(120), periode TINYINT, session VARCHAR(12) NULL, date_compo DATE, debut TIME, fin TIME, salle VARCHAR(30)) DEFAULT CHARSET=utf8mb4;\n";
$sql .= inserer("tmp_compos", ["classe", "matiere", "periode", "session", "date_compo", "debut", "fin", "salle"], $compos, 150);
$sql .= "DELETE cp FROM compositions cp JOIN classes c ON c.id = cp.classe_id WHERE c.nom IN (SELECT DISTINCT classe FROM tmp_compos);
INSERT INTO compositions (classe_id, matiere_id, trimestre, session, date_compo, heure_debut, heure_fin, salle)
SELECT c.id, m.id, t.periode, t.session, t.date_compo, t.debut, t.fin, t.salle
FROM tmp_compos t JOIN classes c ON c.nom = t.classe JOIN matieres m ON m.nom = t.matiere;\n";

$sql .= "\n-- Étudiants de démonstration (lycée et université). Mot de passe de l'espace étudiant : etudiant2026\n";
$hash = password_hash("etudiant2026", PASSWORD_DEFAULT);
$sql .= "INSERT IGNORE INTO etudiants (matricule, nom, prenom, sexe, tel, classe_id, mdp_hash, statut, inscrit_par, valide_par, valide_le, inscrit_le) VALUES\n";
$sql .= implode(",\n", array_map(fn($n) => "(" . q($n[0]) . ", " . q($n[1]) . ", " . q($n[2]) . ", " . q($n[3]) . ", " . q($n[5])
      . ", (SELECT id FROM classes WHERE nom = " . q($n[4]) . "), " . q($hash) . ", 'valide', 'secretaire', 'directeur', '2026-09-25 10:00:00', '2026-09-22 09:00:00')", $nouveaux)) . ";\n";
$sql .= "-- Les anciens étudiants de démonstration reçoivent aussi le mot de passe s'ils n'en ont pas.\n";
$sql .= "UPDATE etudiants SET mdp_hash = " . q($hash) . " WHERE mdp_hash IS NULL AND matricule IN (" . implode(", ", array_map("q", array_keys($anciens))) . ");\n";

$sql .= "\n-- Parents / tuteurs (pour les notifications aux parents de la version Premium).\n";
$sql .= "CREATE TEMPORARY TABLE tmp_parents (matricule VARCHAR(20), prenom VARCHAR(50), tel VARCHAR(30)) DEFAULT CHARSET=utf8mb4;\n";
$sql .= inserer("tmp_parents", ["matricule", "prenom", "tel"], array_map(fn($p) => [$p[0], $p[1], $p[2]], $parents));
$sql .= "UPDATE etudiants e JOIN tmp_parents t ON t.matricule = e.matricule
SET e.parent_nom = CONCAT(t.prenom, ' ', e.nom), e.parent_tel = t.tel
WHERE e.parent_nom IS NULL;\n";

$sql .= "\n-- Notes du 1er trimestre (collège, lycée) et du semestre 1 (université, avec rattrapages).\n";
$sql .= "CREATE TEMPORARY TABLE tmp_notes (matricule VARCHAR(20), matiere VARCHAR(120), periode TINYINT, valeur DECIMAL(4,2), rattrapage DECIMAL(4,2) NULL) DEFAULT CHARSET=utf8mb4;\n";
$sql .= inserer("tmp_notes", ["matricule", "matiere", "periode", "valeur", "rattrapage"], $notes, 150);
$sql .= "INSERT IGNORE INTO notes (etudiant_id, matiere_id, trimestre, valeur, rattrapage)
SELECT e.id, m.id, t.periode, t.valeur, t.rattrapage
FROM tmp_notes t JOIN etudiants e ON e.matricule = t.matricule JOIN matieres m ON m.nom = t.matiere;\n";

$sql .= "\n-- Paiements des nouveaux étudiants (certains sont en retard, pour la démonstration).\n";
$sql .= "CREATE TEMPORARY TABLE tmp_paiements (matricule VARCHAR(20), montant INT, motif VARCHAR(150), date_mvt DATE) DEFAULT CHARSET=utf8mb4;\n";
$sql .= inserer("tmp_paiements", ["matricule", "montant", "motif", "date_mvt"], $paiements);
$sql .= "INSERT INTO mouvements (type, montant, motif, etudiant_id, date_mvt, cree_par)
SELECT 'entree', t.montant, t.motif, e.id, t.date_mvt, 'directeur'
FROM tmp_paiements t JOIN etudiants e ON e.matricule = t.matricule
WHERE NOT EXISTS (SELECT 1 FROM mouvements mv WHERE mv.etudiant_id = e.id AND mv.motif = t.motif);\n";

$sql .= "\n-- Résultats publiés sur le portail public (le directeur peut publier/retirer dans l'application).\n";
$sql .= "INSERT IGNORE INTO publications (cycle, periode, publie_par) VALUES ('college', 1, 'directeur'), ('lycee', 1, 'directeur'), ('universite', 1, 'directeur');\n";

$sql .= "\nDROP TEMPORARY TABLE IF EXISTS tmp_programme, tmp_cours, tmp_compos, tmp_parents, tmp_notes, tmp_paiements;\n";

file_put_contents(dirname(__DIR__) . "/sql/migration_v5_congo.sql", $sql);
echo "sql/migration_v5_congo.sql : " . count($classes) . " classes, " . count($cours) . " cours, "
   . count($compos) . " compositions/examens, " . count($notes) . " notes.\n";
