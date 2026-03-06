-- add_notes_to_investissements.sql
-- Ajoute une colonne notes à la table investissements si elle n'existe pas
USE dofus_data;

ALTER TABLE investissements
  ADD COLUMN IF NOT EXISTS notes TEXT NULL;

-- Vérifier
SHOW COLUMNS FROM investissements LIKE 'notes';