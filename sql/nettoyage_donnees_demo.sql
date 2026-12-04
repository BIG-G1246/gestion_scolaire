-- sql/nettoyage_donnees_demo.sql  (version 7)
-- LIVRAISON À UNE VRAIE ÉCOLE : supprime les élèves de démonstration et leurs données
-- (notes, demandes de bulletin, notifications ; les paiements de caisse liés sont supprimés aussi).
-- Les classes, matières, programmes et emplois du temps sont GARDÉS : l'école en a besoin.
-- À exécuter une fois, dans phpMyAdmin (onglet SQL), APRÈS toutes les migrations.
-- ATTENTION : irréversible. Ne l'exécutez pas sur votre base de démonstration si vous voulez la garder.

USE gestion_scolaire;

-- Matricules de démonstration : E2026001 à E2026016 et U2026001 à U2026013
DELETE FROM mouvements
WHERE etudiant_id IN (SELECT id FROM etudiants WHERE matricule REGEXP '^(E20260(0[1-9]|1[0-6])|U20260(0[1-9]|1[0-3]))$');

DELETE FROM etudiants
WHERE matricule REGEXP '^(E20260(0[1-9]|1[0-6])|U20260(0[1-9]|1[0-3]))$';

-- Journaux et compteurs de la démonstration
DELETE FROM journal;
DELETE FROM tentatives;
DELETE FROM historique_notes WHERE etudiant_id NOT IN (SELECT id FROM etudiants);

SELECT COUNT(*) AS eleves_restants FROM etudiants;
