-- harmonize_investissements.sql
-- But: exécuter dans votre environnement (phpMyAdmin ou mysql client).
-- Ce script crée la table 'investissements' si elle n'existe pas,
-- ajoute les colonnes manquantes et reprend valeurs depuis colonnes alternatives (title/name / price / etc.).
-- Il est idempotent : exécutez-le autant que nécessaire.

DELIMITER $$
CREATE PROCEDURE ensure_investissements_schema()
BEGIN
  -- Create table if missing (minimal, sans FKs) -----------------------------
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements') = 0 THEN
    CREATE TABLE investissements (
      id INT AUTO_INCREMENT PRIMARY KEY,
      titre VARCHAR(255) NULL,
      prix INT DEFAULT 0,
      categories_id INT NULL,
      date_ajout DATE NULL,
      notes TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
  END IF;

  -- Add missing columns (safe checks) -------------------------------------
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'titre') = 0 THEN
    ALTER TABLE investissements ADD COLUMN titre VARCHAR(255) NULL AFTER id;
  END IF;

  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'prix') = 0 THEN
    ALTER TABLE investissements ADD COLUMN prix INT DEFAULT 0 AFTER titre;
  END IF;

  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'categories_id') = 0 THEN
    ALTER TABLE investissements ADD COLUMN categories_id INT NULL AFTER prix;
  END IF;

  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'date_ajout') = 0 THEN
    ALTER TABLE investissements ADD COLUMN date_ajout DATE NULL AFTER categories_id;
  END IF;

  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'notes') = 0 THEN
    ALTER TABLE investissements ADD COLUMN notes TEXT NULL AFTER date_ajout;
  END IF;

  -- Migrate data from alternate columns if they exist ---------------------
  -- title / name -> titre
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'title') > 0 THEN
    UPDATE investissements SET titre = COALESCE(titre, title) WHERE COALESCE(titre, '') = '';
  END IF;
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'name') > 0 THEN
    UPDATE investissements SET titre = COALESCE(titre, name) WHERE COALESCE(titre, '') = '';
  END IF;

  -- price alternatives -> prix
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'price') > 0 THEN
    UPDATE investissements SET prix = COALESCE(prix, price) WHERE COALESCE(prix, 0) = 0;
  END IF;
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'montant') > 0 THEN
    UPDATE investissements SET prix = COALESCE(prix, montant) WHERE COALESCE(prix, 0) = 0;
  END IF;

  -- category id alternatives -> categories_id
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'categorie_id') > 0 THEN
    UPDATE investissements SET categories_id = COALESCE(categories_id, categorie_id) WHERE categories_id IS NULL;
  END IF;
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements' AND COLUMN_NAME = 'category_id') > 0 THEN
    UPDATE investissements SET categories_id = COALESCE(categories_id, category_id) WHERE categories_id IS NULL;
  END IF;

  -- If you want to DROP old columns (title, price, category_id) after verifying migration,
  -- uncomment the following lines (use with caution):
  -- ALTER TABLE investissements DROP COLUMN title;
  -- ALTER TABLE investissements DROP COLUMN price;
  -- ALTER TABLE investissements DROP COLUMN category_id;

END$$
DELIMITER ;

-- Execute and remove procedure
CALL ensure_investissements_schema();
DROP PROCEDURE IF EXISTS ensure_investissements_schema;

-- Optional: add a foreign key (uncomment only if categories table exists and is InnoDB)
-- ALTER TABLE investissements ADD CONSTRAINT fk_invest_cat FOREIGN KEY (categories_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Fini. Vérifiez la table puis exécutez un SELECT pour valider :
-- SELECT id, titre, prix, categories_id, date_ajout, notes FROM investissements LIMIT 50;