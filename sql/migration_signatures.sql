-- =====================================================================
-- Mise à jour 6 : bulletins signés et cachetés par la direction.
-- Ajoute :
--   1) la table "signatures" : le cachet de l'établissement, la signature du
--      directeur, et pour chaque classe la signature du professeur principal
--      (collège, lycée) ou du responsable pédagogique (université) ;
--   2) dans "demandes_bulletin" : qui a signé, quand, et une COPIE des
--      signatures utilisées (un bulletin signé ne change plus, même si une
--      signature est remplacée plus tard).
--
-- Le script peut être relancé sans danger (IF NOT EXISTS).
-- Shell XAMPP : mysql -u root --default-character-set=utf8mb4 < C:\xampp\htdocs\gestion_scolaire\sql\migration_signatures.sql
-- =====================================================================
SET NAMES utf8mb4;
USE gestion_scolaire;

CREATE TABLE IF NOT EXISTS signatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(30) NOT NULL UNIQUE,            -- 'cachet', 'directeur' ou 'classe_12'
    classe_id INT DEFAULT NULL,                 -- rempli seulement pour 'classe_...'
    nom VARCHAR(100) DEFAULT NULL,              -- nom du signataire (vide pour le cachet)
    fichier VARCHAR(60) DEFAULT NULL,           -- image dans stockage/signatures/
    mis_a_jour DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_signature_classe FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE demandes_bulletin
    ADD COLUMN IF NOT EXISTS signe_par VARCHAR(50) DEFAULT NULL AFTER traite_le,
    ADD COLUMN IF NOT EXISTS signe_le DATETIME DEFAULT NULL AFTER signe_par,
    ADD COLUMN IF NOT EXISTS sig_cachet VARCHAR(60) DEFAULT NULL AFTER signe_le,
    ADD COLUMN IF NOT EXISTS sig_directeur VARCHAR(60) DEFAULT NULL AFTER sig_cachet,
    ADD COLUMN IF NOT EXISTS sig_directeur_nom VARCHAR(100) DEFAULT NULL AFTER sig_directeur,
    ADD COLUMN IF NOT EXISTS sig_second VARCHAR(60) DEFAULT NULL AFTER sig_directeur_nom,
    ADD COLUMN IF NOT EXISTS sig_second_nom VARCHAR(100) DEFAULT NULL AFTER sig_second;
