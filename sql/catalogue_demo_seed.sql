-- Données locales de démonstration pour le catalogue client.
-- Peut être rejoué sans dupliquer les catégories, produits, prix ou stocks.
BEGIN;

INSERT OR IGNORE INTO categorie (nom, actif) VALUES
    ('Soins du visage', 1),
    ('Maquillage', 1),
    ('Soins du corps', 1),
    ('Cheveux', 1),
    ('Parfums', 1),
    ('Archives', 0);

INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT 'Crème hydratante aloe vera', 'Crème légère pour tous types de peau, 50 ml.', c.id, NULL, 1, 5
FROM categorie c WHERE c.nom = 'Soins du visage'
AND NOT EXISTS (SELECT 1 FROM produit WHERE nom = 'Crème hydratante aloe vera');
INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT 'Sérum vitamine C', 'Sérum éclat anti-taches, 30 ml.', c.id, NULL, 1, 5
FROM categorie c WHERE c.nom = 'Soins du visage'
AND NOT EXISTS (SELECT 1 FROM produit WHERE nom = 'Sérum vitamine C');
INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT 'Rouge à lèvres mat', 'Teinte rouge intense, longue tenue.', c.id, NULL, 1, 10
FROM categorie c WHERE c.nom = 'Maquillage'
AND NOT EXISTS (SELECT 1 FROM produit WHERE nom = 'Rouge à lèvres mat');
INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT 'Huile de coco vierge', 'Huile nourrissante pour le corps et les cheveux, 250 ml.', c.id, NULL, 1, 5
FROM categorie c WHERE c.nom = 'Soins du corps'
AND NOT EXISTS (SELECT 1 FROM produit WHERE nom = 'Huile de coco vierge');
INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT 'Gommage au café', 'Exfoliant corporel doux, 200 g.', c.id, NULL, 1, 5
FROM categorie c WHERE c.nom = 'Soins du corps'
AND NOT EXISTS (SELECT 1 FROM produit WHERE nom = 'Gommage au café');
INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT 'Shampoing au ravintsara', 'Shampoing purifiant, 300 ml.', c.id, NULL, 1, 6
FROM categorie c WHERE c.nom = 'Cheveux'
AND NOT EXISTS (SELECT 1 FROM produit WHERE nom = 'Shampoing au ravintsara');
INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT 'Eau de parfum vanille', 'Eau de parfum douce à la vanille, 50 ml.', c.id, NULL, 1, 3
FROM categorie c WHERE c.nom = 'Parfums'
AND NOT EXISTS (SELECT 1 FROM produit WHERE nom = 'Eau de parfum vanille');

INSERT INTO prix_produit (id_produit, prix, date_prix_produit)
SELECT p.id, prices.prix, '2026-09-01'
FROM (SELECT 'Crème hydratante aloe vera' AS nom, 25000 AS prix
      UNION ALL SELECT 'Sérum vitamine C', 45000
      UNION ALL SELECT 'Rouge à lèvres mat', 18000
      UNION ALL SELECT 'Huile de coco vierge', 15000
      UNION ALL SELECT 'Gommage au café', 20000
      UNION ALL SELECT 'Shampoing au ravintsara', 16000
      UNION ALL SELECT 'Eau de parfum vanille', 75000) prices
JOIN produit p ON p.nom = prices.nom
WHERE NOT EXISTS (SELECT 1 FROM prix_produit pp WHERE pp.id_produit = p.id AND pp.date_prix_produit = '2026-09-01');

INSERT INTO mouvement_stock (id_produit, date_mouvement, type, quantite, prix_achat)
SELECT p.id, '2026-09-01 08:00:00', 'entree', 20, NULL
FROM produit p
WHERE p.nom IN ('Crème hydratante aloe vera', 'Sérum vitamine C', 'Rouge à lèvres mat',
                'Huile de coco vierge', 'Gommage au café', 'Shampoing au ravintsara', 'Eau de parfum vanille')
AND NOT EXISTS (
    SELECT 1 FROM mouvement_stock m WHERE m.id_produit = p.id
      AND m.date_mouvement = '2026-09-01 08:00:00' AND m.type = 'entree' AND m.quantite = 20
);

COMMIT;
