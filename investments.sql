-- investments.sql
-- Création des tables pour gérer des catégories (regroupements d'investissements)

USE dofus_data;

-- table des catégories
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  key_name VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  created_at DATE NOT NULL DEFAULT (CURRENT_DATE()),
  notes TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- table des investissements
CREATE TABLE IF NOT EXISTS investments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL,
  name VARCHAR(255) NOT NULL,
  amount BIGINT NOT NULL DEFAULT 0, -- en kamas
  created_at DATE NOT NULL DEFAULT (CURRENT_DATE()),
  notes TEXT,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- exemples d'insertion
INSERT INTO categories (key_name, name, notes) VALUES
  ('exploration', 'Exploration', 'Regroupement pour investissements exploration'),
  ('ressources_songes', 'Ressources Songes', 'Investissements sur les songes')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO investments (category_id, name, amount, created_at, notes) VALUES
  ((SELECT id FROM categories WHERE key_name='exploration' LIMIT 1), 'Sombre machine', 1200000, '2025-11-22', 'Achat initial'),
  ((SELECT id FROM categories WHERE key_name='ressources_songes' LIMIT 1), 'Songe étoilé - Lot', 3500000, '2025-11-21', 'Rachat stockage');

-- consultation rapide
SELECT c.id, c.key_name, c.name, i.id as inv_id, i.name AS inv_name, i.amount, i.created_at
FROM categories c
LEFT JOIN investments i ON i.category_id = c.id
ORDER BY c.name, i.created_at DESC;