-- migrations/add_investment_updates.sql
-- Crée la table `investment_updates` si elle n'existe pas

CREATE TABLE IF NOT EXISTS investment_updates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  investment_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  price INT NULL,
  expected_price INT NULL,
  type VARCHAR(32) NOT NULL DEFAULT 'update', -- 'sale', 'expected', 'adjustment', etc.
  update_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (investment_id),
  INDEX (update_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- NOTE: Ajoutez une contrainte FK manuellement si vous le souhaitez:
-- ALTER TABLE investment_updates ADD CONSTRAINT fk_inv_updates_investments FOREIGN KEY (investment_id) REFERENCES investissements(id) ON DELETE CASCADE;