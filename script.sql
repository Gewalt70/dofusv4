CREATE DATABASE IF NOT EXISTS dofus_data CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dofus_data;

-- Table des objets
CREATE TABLE IF NOT EXISTS items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  key_name VARCHAR(50) NOT NULL UNIQUE,
  label VARCHAR(255) NOT NULL
);

-- Table des prix
CREATE TABLE IF NOT EXISTS prices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  date DATE NOT NULL,
  price INT NOT NULL,
  FOREIGN KEY (item_id) REFERENCES items(id)
);

-- Exemples d'insertion
INSERT INTO items (key_name, label) VALUES
('kabahal', 'Sceptre brisé de Kabahal'),
('galet', 'Galet brasillant'),
('culotte', 'Culotte de Missiz Frizz'),
('verou', 'Verou de servitude');

-- Exemple de prix pour kabahal
INSERT INTO prices (item_id, date, price)
SELECT id, '2023-06-03', 70000 FROM items WHERE key_name = 'kabahal'
UNION ALL
SELECT id, '2024-04-15', 120000 FROM items WHERE key_name = 'kabahal'
UNION ALL
SELECT id, '2024-09-15', 190000 FROM items WHERE key_name = 'kabahal';
