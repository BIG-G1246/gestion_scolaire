-- sql/migration_v7_securite.sql  (version 7 : sécurité avant la mise en ligne)
-- À exécuter UNE fois, APRÈS les migrations précédentes, dans phpMyAdmin (onglet SQL) connecté en root.
-- Le script peut être relancé sans danger (IF NOT EXISTS).

USE gestion_scolaire;

-- 1) Tentatives : échecs de connexion et recherches du portail public, par identifiant et par adresse IP.
--    Sert à bloquer le « brute-force » (essais en masse). Les lignes de plus d'un jour sont effacées par l'application.
CREATE TABLE IF NOT EXISTS tentatives (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(20) NOT NULL,              -- connexion, portail, portail_echec, totp
    cle VARCHAR(100) NOT NULL DEFAULT '',   -- identifiant ou matricule visé
    ip VARCHAR(45) NOT NULL,
    cree_le DATETIME NOT NULL,
    INDEX idx_tentatives_cle (type, cle, cree_le),
    INDEX idx_tentatives_ip (type, ip, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2) Historique des notes : chaque modification garde l'ANCIENNE et la NOUVELLE valeur, qui et quand.
CREATE TABLE IF NOT EXISTS historique_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    matiere_id INT NOT NULL,
    periode TINYINT UNSIGNED NOT NULL,
    ancienne DECIMAL(4,2) DEFAULT NULL,
    nouvelle DECIMAL(4,2) DEFAULT NULL,
    ancien_rattrapage DECIMAL(4,2) DEFAULT NULL,
    nouveau_rattrapage DECIMAL(4,2) DEFAULT NULL,
    par VARCHAR(50) NOT NULL,
    role VARCHAR(20) NOT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_historique_etudiant (etudiant_id, periode, le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3) Comptes étudiants :
--    code_portail    : code secret remis à l'élève (8 caractères), exigé sur le portail public des résultats ;
--    mdp_a_changer   : 1 = l'étudiant doit choisir son propre mot de passe à la prochaine connexion ;
--    version_session : augmente pour fermer toutes les sessions ouvertes du compte.
ALTER TABLE etudiants
    ADD COLUMN IF NOT EXISTS code_portail CHAR(8) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS mdp_a_changer TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS version_session INT UNSIGNED NOT NULL DEFAULT 0;
CREATE UNIQUE INDEX IF NOT EXISTS uq_etudiants_code_portail ON etudiants (code_portail);

-- 4) Comptes du personnel : mêmes colonnes + totp_secret (double authentification, facultative).
ALTER TABLE membres
    ADD COLUMN IF NOT EXISTS mdp_a_changer TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS version_session INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS totp_secret VARCHAR(64) DEFAULT NULL;

-- 5) Comptes étudiants de démonstration : on RETIRE le mot de passe connu de tous (« etudiant2026 »).
--    Seuls les comptes qui ont encore exactement ce mot de passe sont touchés. Le directeur
--    redonnera un accès à ceux qui en ont besoin (page « Accès » de l'étudiant).
UPDATE etudiants SET mdp_hash = NULL
WHERE mdp_hash = '$2y$10$l006BpjJKAUYxjhqEbMPpu8lZcLfFT/pv8vrO3fRUD0x2ySWvG3Mi';

-- Les codes du portail (code_portail) sont créés par l'application, avec un vrai générateur
-- aléatoire, la première fois qu'on ouvre la fiche de l'élève (ou son espace).
