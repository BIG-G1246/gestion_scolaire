SET NAMES utf8mb4;

-- Version 11 : ce script n'efface PLUS une base existante. Importé par erreur dans une école
-- qui travaille déjà, il s'arrête à la première table (« Table 'membres' already exists »).
CREATE DATABASE IF NOT EXISTS gestion_scolaire
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE gestion_scolaire;

CREATE TABLE membres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    mdp_hash VARCHAR(255) NOT NULL,
    role ENUM('membre','admin') NOT NULL DEFAULT 'membre',
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE,
    cycle ENUM('college','lycee','universite') DEFAULT NULL,
    ordre SMALLINT UNSIGNED NOT NULL DEFAULT 999
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE etudiants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(120) DEFAULT NULL,
    tel VARCHAR(30) DEFAULT NULL,
    sexe ENUM('Masculin','Feminin') DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    classe_id INT DEFAULT NULL,
    mdp_hash VARCHAR(255) DEFAULT NULL,   -- mot de passe de l'espace étudiant (NULL = pas d'accès)
    statut ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'valide',  -- validation du directeur
    motif_refus VARCHAR(255) DEFAULT NULL,
    inscrit_par VARCHAR(50) DEFAULT NULL,
    valide_par VARCHAR(50) DEFAULT NULL,
    valide_le DATETIME DEFAULT NULL,
    inscrit_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_etudiants_classe
        FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE matieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL UNIQUE,
    coefficient TINYINT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    matiere_id INT NOT NULL,
    trimestre TINYINT UNSIGNED NOT NULL DEFAULT 1,
    valeur DECIMAL(4,2) NOT NULL,
    CONSTRAINT uq_note_trimestre UNIQUE (etudiant_id, matiere_id, trimestre),
    CONSTRAINT ck_note CHECK (valeur BETWEEN 0 AND 20),
    CONSTRAINT ck_trimestre CHECK (trimestre BETWEEN 1 AND 3),
    CONSTRAINT fk_notes_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    CONSTRAINT fk_notes_matiere
        FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Tables des espaces directeur / secrétaire / étudiant.


-- Emploi du temps : un cours = une matière, pour une classe, un jour, une heure.
CREATE TABLE IF NOT EXISTS cours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    classe_id INT NOT NULL,
    matiere_id INT NOT NULL,
    jour TINYINT UNSIGNED NOT NULL,          -- 1 = lundi ... 6 = samedi
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    salle VARCHAR(30) DEFAULT NULL,
    enseignant VARCHAR(80) DEFAULT NULL,
    CONSTRAINT ck_cours_jour CHECK (jour BETWEEN 1 AND 6),
    CONSTRAINT ck_cours_heures CHECK (heure_fin > heure_debut),
    CONSTRAINT fk_cours_classe FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_cours_matiere FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Compositions (examens) : date et heure, par classe et par matière.
CREATE TABLE IF NOT EXISTS compositions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    classe_id INT NOT NULL,
    matiere_id INT NOT NULL,
    trimestre TINYINT UNSIGNED NOT NULL,
    date_compo DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    salle VARCHAR(30) DEFAULT NULL,
    CONSTRAINT ck_compo_trimestre CHECK (trimestre BETWEEN 1 AND 3),
    CONSTRAINT ck_compo_heures CHECK (heure_fin > heure_debut),
    CONSTRAINT fk_compo_classe FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_compo_matiere FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Caisse de l'établissement (réservée au directeur) : tout l'argent qui entre et qui sort.
CREATE TABLE IF NOT EXISTS mouvements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('entree','sortie') NOT NULL,
    montant INT UNSIGNED NOT NULL,           -- en FCFA, sans centimes
    motif VARCHAR(150) NOT NULL,
    etudiant_id INT DEFAULT NULL,            -- rempli pour un paiement de scolarité
    date_mvt DATE NOT NULL,
    cree_par VARCHAR(50) NOT NULL,
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_montant CHECK (montant > 0),
    CONSTRAINT fk_mvt_etudiant FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Journal d'activité : qui a fait quoi, quand, et depuis quelle adresse.
CREATE TABLE IF NOT EXISTS journal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur VARCHAR(50) NOT NULL,
    role VARCHAR(10) NOT NULL,
    action VARCHAR(255) NOT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_journal_date (cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
    signe_par VARCHAR(50) DEFAULT NULL,                -- bulletin signé par la direction
    signe_le DATETIME DEFAULT NULL,
    sig_cachet VARCHAR(60) DEFAULT NULL,               -- copie des images au moment de la signature
    sig_directeur VARCHAR(60) DEFAULT NULL,
    sig_directeur_nom VARCHAR(100) DEFAULT NULL,
    sig_second VARCHAR(60) DEFAULT NULL,
    sig_second_nom VARCHAR(100) DEFAULT NULL,
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_demande_trimestre CHECK (trimestre BETWEEN 1 AND 3),
    CONSTRAINT fk_demande_etudiant FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    INDEX idx_demandes_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4 bis) Cachet de l'établissement, signature du directeur, et signature du professeur
--    principal / responsable pédagogique de chaque classe (images dans stockage/signatures/).
CREATE TABLE IF NOT EXISTS signatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(30) NOT NULL UNIQUE,            -- 'cachet', 'directeur' ou 'classe_12'
    classe_id INT DEFAULT NULL,
    nom VARCHAR(100) DEFAULT NULL,
    fichier VARCHAR(60) DEFAULT NULL,
    mis_a_jour DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_signature_classe FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE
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
