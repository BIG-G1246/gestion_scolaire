-- =====================================================================
-- Mise à jour d'une base EXISTANTE, sans rien effacer (version 4).
-- Ajoute : validation des inscriptions par le directeur, rapports de la
-- secrétaire, demandes de bulletin, notifications, et toutes les classes.
--
-- Le script peut être relancé sans danger : "IF NOT EXISTS" (MariaDB)
-- saute ce qui existe déjà, et les classes existantes sont mises à jour.
--
-- phpMyAdmin : base gestion_scolaire > onglet Importer > ce fichier > Importer.
-- Terminal   : mysql -u root --default-character-set=utf8mb4 < sql\migration_validations.sql
-- =====================================================================
SET NAMES utf8mb4;
USE gestion_scolaire;

-- 1) Inscriptions : un étudiant ajouté par la secrétaire attend la validation du directeur.
--    Les étudiants déjà présents restent visibles : valeur par défaut 'valide'.
ALTER TABLE etudiants
    ADD COLUMN IF NOT EXISTS statut ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'valide' AFTER mdp_hash,
    ADD COLUMN IF NOT EXISTS motif_refus VARCHAR(255) DEFAULT NULL AFTER statut,
    ADD COLUMN IF NOT EXISTS inscrit_par VARCHAR(50) DEFAULT NULL AFTER motif_refus,
    ADD COLUMN IF NOT EXISTS valide_par VARCHAR(50) DEFAULT NULL AFTER inscrit_par,
    ADD COLUMN IF NOT EXISTS valide_le DATETIME DEFAULT NULL AFTER valide_par;
CREATE INDEX IF NOT EXISTS idx_etudiants_statut ON etudiants (statut);

-- 2) Classes rangées par cycle (collège, lycée, université) et dans l'ordre des niveaux.
ALTER TABLE classes
    ADD COLUMN IF NOT EXISTS cycle ENUM('college','lycee','universite') DEFAULT NULL AFTER nom,
    ADD COLUMN IF NOT EXISTS ordre SMALLINT UNSIGNED NOT NULL DEFAULT 999 AFTER cycle;

-- Système éducatif du Congo-Brazzaville :
--   collège 6e, 5e, 4e, 3e (BEPC) ; lycée Seconde, Première, Terminale (BAC) en séries
--   A (lettres), C (mathématiques et physique), D (sciences de la vie et de la Terre) ;
--   université : Licence 1, 2 et 3 (système LMD).
--   Les séries les plus chargées ont une 2e salle (C2, D2) ; le directeur peut en créer d'autres.
-- ON DUPLICATE KEY UPDATE : si la classe existe déjà (ex. "3e B"), on complète seulement son cycle et son ordre.
INSERT INTO classes (nom, cycle, ordre) VALUES
('6e A', 'college', 10), ('6e B', 'college', 11), ('6e C', 'college', 12),
('5e A', 'college', 20), ('5e B', 'college', 21), ('5e C', 'college', 22),
('4e A', 'college', 30), ('4e B', 'college', 31), ('4e C', 'college', 32),
('3e A', 'college', 40), ('3e B', 'college', 41), ('3e C', 'college', 42),
('Seconde A', 'lycee', 50), ('Seconde C', 'lycee', 51), ('Seconde C2', 'lycee', 52),
('Première A', 'lycee', 60), ('Première C', 'lycee', 61), ('Première D', 'lycee', 62), ('Première D2', 'lycee', 63),
('Terminale A', 'lycee', 70), ('Terminale C', 'lycee', 71), ('Terminale D', 'lycee', 72), ('Terminale D2', 'lycee', 73),
('L1 A', 'universite', 80), ('L1 B', 'universite', 81),
('L2 A', 'universite', 90), ('L2 B', 'universite', 91),
('L3 A', 'universite', 100), ('L3 B', 'universite', 101)
ON DUPLICATE KEY UPDATE cycle = VALUES(cycle), ordre = VALUES(ordre);

-- 3) Rapports de la secrétaire au directeur (ce qui marche, ce qui ne marche pas).
CREATE TABLE IF NOT EXISTS rapports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    auteur VARCHAR(50) NOT NULL,                       -- login de la secrétaire
    titre VARCHAR(150) NOT NULL,
    categorie VARCHAR(30) NOT NULL,
    points_positifs TEXT NOT NULL,                     -- ce qui marche
    points_negatifs TEXT NOT NULL,                     -- ce qui ne marche pas
    propositions TEXT DEFAULT NULL,
    statut ENUM('envoye','valide','decline') NOT NULL DEFAULT 'envoye',
    reponse TEXT DEFAULT NULL,                         -- commentaire du directeur
    traite_par VARCHAR(50) DEFAULT NULL,
    traite_le DATETIME DEFAULT NULL,
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    modifie_le DATETIME DEFAULT NULL,
    INDEX idx_rapports_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4) Demandes de bulletin : l'étudiant demande, la direction valide ou décline.
CREATE TABLE IF NOT EXISTS demandes_bulletin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    trimestre TINYINT UNSIGNED NOT NULL,
    statut ENUM('en_attente','validee','declinee') NOT NULL DEFAULT 'en_attente',
    motif VARCHAR(255) DEFAULT NULL,                   -- raison d'un refus
    traite_par VARCHAR(50) DEFAULT NULL,
    traite_le DATETIME DEFAULT NULL,
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_demande_trimestre CHECK (trimestre BETWEEN 1 AND 3),
    CONSTRAINT fk_demande_etudiant FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    INDEX idx_demandes_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5) Notifications enregistrées (décisions du directeur). Les rappels de cours et de
--    compositions, eux, sont calculés à chaque visite à partir de l'emploi du temps.
--    Destinataire : un étudiant (etudiant_id) OU un compte du personnel (login).
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT DEFAULT NULL,
    login VARCHAR(50) DEFAULT NULL,
    message VARCHAR(255) NOT NULL,
    lien VARCHAR(120) DEFAULT NULL,                    -- ex. "action=mon_bulletin&t=1"
    lue TINYINT(1) NOT NULL DEFAULT 0,
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_etudiant FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    INDEX idx_notif_login (login, lue),
    INDEX idx_notif_etudiant (etudiant_id, lue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
