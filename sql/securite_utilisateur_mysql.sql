-- sql/securite_utilisateur_mysql.sql  (version 7)
-- Crée l'utilisateur MySQL DÉDIÉ de l'application, à la place de root.
-- Il ne peut que lire et écrire des lignes (SELECT, INSERT, UPDATE, DELETE) dans la base
-- gestion_scolaire : il ne peut ni supprimer une table, ni créer un compte, ni lire une autre base.
--
-- 1) Remplacez MOT_DE_PASSE_FORT par le mot de passe affiché par bin/installer.php
--    (le même que DB_MOT_DE_PASSE dans le fichier .env).
-- 2) Exécutez ce script dans phpMyAdmin (onglet SQL), connecté en root.
-- Les migrations (fichiers sql/migration_*.sql) continuent d'être lancées en root dans phpMyAdmin.

CREATE USER IF NOT EXISTS 'gs_app'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_FORT';
ALTER USER 'gs_app'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_FORT';
GRANT SELECT, INSERT, UPDATE, DELETE ON `gestion_scolaire`.* TO 'gs_app'@'localhost';
FLUSH PRIVILEGES;

-- Vérification : doit afficher uniquement SELECT, INSERT, UPDATE, DELETE sur gestion_scolaire.
SHOW GRANTS FOR 'gs_app'@'localhost';
