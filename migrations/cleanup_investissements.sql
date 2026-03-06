-- cleanup_investissements.sql
-- Script idempotent pour renommer/migrer les anciennes colonnes vers le schéma harmonisé
-- Utilisation : exécutez ce script une fois après avoir vérifié les changements souhaités.
-- Il :
--  - détecte la table d'investissements existante ('investissements' ou 'investments')
--  - copie les valeurs des colonnes alternatives dans les nouvelles colonnes (ex: title -> titre)
--  - supprime les anciennes colonnes après migration
-- IMPORTANT : sauvegardez la base avant exécution.

DELIMITER $$
CREATE PROCEDURE cleanup_investissements()
BEGIN
  DECLARE tname VARCHAR(64) DEFAULT NULL;
  -- Labeled block to allow LEAVE on early exit
  main_block: BEGIN

  -- Détecte la table à nettoyer
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investissements') > 0 THEN
    SET tname = 'investissements';
  ELSEIF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'investments') > 0 THEN
    SET tname = 'investments';
  ELSE
    SELECT 'Aucune table d\'investissements trouvée. Aucune action effectuée.' AS info;
    -- Quitter le bloc principal sans exécuter la suite
    LEAVE main_block;
  END IF;

  -- Helper: renommer/migrer une colonne source -> target
  -- Si target n'existe pas, on l'ajoute avec le même type que la source
  -- Puis on copie les valeurs, puis on supprime la colonne source

  -- TITLE / NAME -> titre
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'title') > 0 THEN
    -- créer titre si indisponible
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'titre') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'title' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'title' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN titre ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET titre = COALESCE(titre, title) WHERE titre IS NULL OR titre = ""');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    SET @sql = CONCAT('ALTER TABLE ', tname, ' DROP COLUMN title');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'name') > 0 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'titre') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'name' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'name' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN titre ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET titre = COALESCE(titre, name) WHERE titre IS NULL OR titre = ""');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    SET @sql = CONCAT('ALTER TABLE ', tname, ' DROP COLUMN name');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- PRICE alternatives -> prix
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'price') > 0 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'prix') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'price' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'price' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN prix ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET prix = COALESCE(prix, price) WHERE COALESCE(prix,0) = 0');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    SET @sql = CONCAT('ALTER TABLE ', tname, ' DROP COLUMN price');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'montant') > 0 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'prix') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'montant' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'montant' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN prix ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET prix = COALESCE(prix, montant) WHERE COALESCE(prix,0) = 0');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    SET @sql = CONCAT('ALTER TABLE ', tname, ' DROP COLUMN montant');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- CATEGORY id alternatives -> categories_id
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'category_id') > 0 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'categories_id') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'category_id' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'category_id' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN categories_id ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET categories_id = COALESCE(categories_id, category_id) WHERE categories_id IS NULL');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    SET @sql = CONCAT('ALTER TABLE ', tname, ' DROP COLUMN category_id');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'categorie_id') > 0 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'categories_id') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'categorie_id' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'categorie_id' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN categories_id ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET categories_id = COALESCE(categories_id, categorie_id) WHERE categories_id IS NULL');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    SET @sql = CONCAT('ALTER TABLE ', tname, ' DROP COLUMN categorie_id');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- DATE alternatives -> date_ajout (only copy, do not drop other date cols automatically)
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'date_added') > 0 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'date_ajout') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'date_added' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'date_added' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN date_ajout ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET date_ajout = COALESCE(date_ajout, date_added) WHERE date_ajout IS NULL');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    -- Not dropping date_added automatically to be safe
  END IF;

  -- NOTES alternatives -> notes (copy and drop sources if safe)
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'note') > 0 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'notes') = 0 THEN
      SET @typ = (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'note' LIMIT 1);
      SET @nullok = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tname AND COLUMN_NAME = 'note' LIMIT 1);
      SET @sql = CONCAT('ALTER TABLE ', tname, ' ADD COLUMN notes ', @typ, IF(@nullok='YES',' NULL',' NOT NULL'));
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
    SET @sql = CONCAT('UPDATE ', tname, ' SET notes = COALESCE(notes, note) WHERE notes IS NULL OR notes = ""');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    SET @sql = CONCAT('ALTER TABLE ', tname, ' DROP COLUMN note');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT CONCAT('Cleanup applied to table: ', tname) AS info;

  END main_block;
END$$
DELIMITER ;

-- Exécute la procédure et la supprime
CALL cleanup_investissements();
DROP PROCEDURE IF EXISTS cleanup_investissements;

-- Après vérification, vous pouvez ajouter des contraintes (FK) si nécessaire:
-- ALTER TABLE investissements ADD CONSTRAINT fk_invest_cat FOREIGN KEY (categories_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Vérifiez le résultat :
-- SELECT id, titre, prix, categories_id, date_ajout, notes FROM investissements LIMIT 50;