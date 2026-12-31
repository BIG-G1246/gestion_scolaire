-- =====================================================================
-- VERSION 5 : système éducatif du Congo-Brazzaville + versions Finale et Premium.
-- Mise à jour d'une base EXISTANTE (version 4), sans effacer les étudiants ni la caisse.
--
-- Ajoute :
--   * le programme de chaque classe : matières, coefficients réels par niveau et par série
--     (A, C, D), heures par semaine ; à l'université, des UE avec crédits et semestre ;
--   * les frais de scolarité en FCFA (inscription + mensualités) par classe ;
--   * 7 filières universitaires (L1 à L3), semestres et sessions d'examens (normale, rattrapage) ;
--   * les emplois du temps de TOUTES les classes (cours, salle, enseignant) ;
--   * les notes de rattrapage, les contacts des parents, la publication des résultats.
--
-- ATTENTION : les emplois du temps et les compositions des classes listées ici sont
-- remplacés. Les étudiants, les notes déjà saisies et la caisse sont conservés.
-- Version 11 : ce script ne se lance QU'UNE fois, il s'arrête tout seul si la version 5 est déjà installée.
--
-- phpMyAdmin : base gestion_scolaire > onglet Importer > ce fichier > Importer.
-- =====================================================================
SET NAMES utf8mb4;
USE gestion_scolaire;

-- 1) Classes : filière (université), tarifs en FCFA et salle principale.
ALTER TABLE classes
    ADD COLUMN IF NOT EXISTS filiere VARCHAR(80) DEFAULT NULL AFTER cycle,
    ADD COLUMN IF NOT EXISTS frais_inscription INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS frais_mensuel INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS nb_mensualites TINYINT UNSIGNED NOT NULL DEFAULT 9,
    ADD COLUMN IF NOT EXISTS salle VARCHAR(30) DEFAULT NULL;

-- 2) Étudiants : parent ou tuteur (notifications aux parents, version Premium).
ALTER TABLE etudiants
    ADD COLUMN IF NOT EXISTS parent_nom VARCHAR(100) DEFAULT NULL AFTER tel,
    ADD COLUMN IF NOT EXISTS parent_tel VARCHAR(30) DEFAULT NULL AFTER parent_nom,
    ADD COLUMN IF NOT EXISTS parent_email VARCHAR(120) DEFAULT NULL AFTER parent_tel;

-- 3) Les noms des UE universitaires sont plus longs.
ALTER TABLE matieres MODIFY nom VARCHAR(120) NOT NULL;

-- 4) Notes : note de la session de rattrapage (université). La note retenue est la meilleure des deux.
ALTER TABLE notes ADD COLUMN IF NOT EXISTS rattrapage DECIMAL(4,2) DEFAULT NULL AFTER valeur;

-- 5) Emploi du temps : semestre du cours (université). NULL = toute l'année (collège, lycée).
ALTER TABLE cours ADD COLUMN IF NOT EXISTS periode TINYINT UNSIGNED DEFAULT NULL AFTER classe_id;

-- 6) Compositions : à l'université, ce sont des sessions d'examens (normale ou rattrapage).
ALTER TABLE compositions ADD COLUMN IF NOT EXISTS session ENUM('normale','rattrapage') DEFAULT NULL AFTER trimestre;

-- 7) Programme : les matières d'UNE classe, avec leur coefficient pour CETTE classe.
--    Exemple : Mathématiques = coef 5 en Terminale C, mais coef 2 en Terminale A.
--    À l'université, le coefficient = les crédits de l'UE, et semestre = 1 ou 2.
-- SÉCURITÉ (version 11) : volontairement SANS « IF NOT EXISTS ». La suite remplace les emplois du temps
-- et ajoute des élèves de démonstration : une école déjà en V5 ou plus ne doit jamais la relancer.
-- Si la table existe, MySQL s'arrête ici (« Table 'programme' already exists ») et rien n'est perdu.
CREATE TABLE programme (
    id INT AUTO_INCREMENT PRIMARY KEY,
    classe_id INT NOT NULL,
    matiere_id INT NOT NULL,
    coefficient TINYINT UNSIGNED NOT NULL DEFAULT 1,
    heures TINYINT UNSIGNED NOT NULL DEFAULT 2,         -- heures de cours par semaine
    semestre TINYINT UNSIGNED DEFAULT NULL,             -- université : 1 ou 2 ; sinon NULL
    CONSTRAINT uq_programme UNIQUE (classe_id, matiere_id),
    CONSTRAINT fk_programme_classe FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_programme_matiere FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8) Publication des résultats sur le portail public (par cycle et par période).
CREATE TABLE IF NOT EXISTS publications (
    cycle ENUM('college','lycee','universite') NOT NULL,
    periode TINYINT UNSIGNED NOT NULL,
    publie_par VARCHAR(50) NOT NULL,
    publie_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (cycle, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9) Vue v_notes : chaque note avec le BON coefficient (celui du programme de la classe)
--    et la note retenue (la meilleure entre session normale et rattrapage).
--    Une vue est une requête enregistrée qu'on interroge comme une table.
--    Une note d'une matière qui n'est pas au programme de la classe est ignorée,
--    sauf pour une classe sans programme (créée par le directeur) : coefficient de la matière.
-- (Version 9) La vue v_notes n'est plus créée : les hébergeurs gratuits interdisent CREATE VIEW.
-- La même requête est maintenant dans le code : sql_notes_retenues() dans app/helpers.php.
