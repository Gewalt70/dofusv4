-- TABLE DES OBJETS
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL
);

-- TABLE DES PRIX (avec référence à l'objet)
CREATE TABLE prix (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    date DATE NOT NULL,
    prix INT NOT NULL,
    FOREIGN KEY (item_id) REFERENCES items(id)
);

-- INSERTION DES OBJETS
INSERT INTO items (code, nom) VALUES
('galet_brasillant', 'Galet brasillant'),
('culotte_missiz_frizz', 'Culotte de Missiz Frizz'),
('verou_servitude', 'Verou de servitude');

-- INSERTION DES PRIX
-- ID des objets : (tu peux vérifier avec SELECT * FROM items)
-- Supposons galet = 2,culotte = 3,verrou = 4

INSERT INTO prix (item_id, date, prix) VALUES
-- 03/06/2023
(2,'2023-06-03', 450000),
(3,'2023-06-03', 180000),
(4,'2023-06-03', 120000),
-- 15/04/2024
(2,'2024-04-15', 400000),
(3,'2024-04-15', 700000),
(4,'2024-04-15', 774000),
-- 15/09/2024
(2,'2024-09-15', 240000),
(3,'2024-09-15', 450000),
(4,'2024-09-15', 600000),
-- 29/10/2024
(2,'2024-10-29', 150000),
(3,'2024-10-29', 390000),
(4,'2024-10-29', 650000),
-- 15/11/2024
(2,'2024-11-15', 180000),
(3,'2024-11-15', 780000),
(4,'2024-11-15', 900000),
-- 30/11/2024
(2,'2024-11-30', 180000),
(3,'2024-11-30', 385000),
(4,'2024-11-30', 670000),
-- 16/01/2025
(2,'2025-01-16', 230000),
(3,'2025-01-16', 339000),
(4,'2025-01-16', 528000),
-- 15/02/2025
(2,'2025-02-15', 230000),
(3,'2025-02-15', 450000),
(4,'2025-02-15', 468000),
-- 07/03/2025
(2,'2025-03-07', 250000),
(3,'2025-03-07', 500000),
(4,'2025-03-07', 1000000),
-- 20/04/2025
(2,'2025-04-20', 300000),
(3,'2025-04-20', 900000),
(4,'2025-04-20', 400000),
-- 08/06/2025
(2,'2025-06-08', 200000),
(3,'2025-06-08', 1200000),
(4,'2025-06-08', 675000);
