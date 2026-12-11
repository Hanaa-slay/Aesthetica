-- Catalogue de test pour les testeurs (SQLite).
-- À exécuter après la création du schéma, depuis la racine du projet :
-- sqlite3 database.sqlite < sql/seed.sql
-- Les images sont déjà dans public/uploads/produits ; image_path est relatif à public/.
-- Le script peut être rejoué sans dupliquer catégories, produits, prix ou stocks.

PRAGMA foreign_keys = ON;
BEGIN;

INSERT OR IGNORE INTO categorie (nom, actif) VALUES
    ('Soins du visage', 1),
    ('Soins du corps', 1),
    ('Huiles essentielles', 1);

INSERT INTO produit (nom, description, id_categorie, image_path, actif, stock_alerte)
SELECT d.nom, d.description, c.id, d.image_path, 1, d.stock_alerte
FROM (
    SELECT 'Sérum vitamine C éclat' AS nom, 'Sérum visage illuminateur à la vitamine C.' AS description, 'Soins du visage' AS categorie, 'uploads/produits/cerum-vitamineC-visage.jpeg' AS image_path, 5 AS stock_alerte
    UNION ALL SELECT 'Sérum botanique visage', 'Soin concentré pour la routine visage.', 'Soins du visage', 'uploads/produits/8b086ef653116e58.jpg', 4
    UNION ALL SELECT 'Soin visage douceur', 'Soin quotidien nourrissant pour le visage.', 'Soins du visage', 'uploads/produits/bb4b7ee6f8f349d3.webp', 5
    UNION ALL SELECT 'Gel contour des yeux et lèvres', 'Gel de soin pour le contour des yeux et des lèvres.', 'Soins du visage', 'uploads/produits/gel-yeux-levres.jpg', 4
    UNION ALL SELECT 'Lotion cryo-active', 'Lotion fraîcheur pour le visage, flacon 100 ml.', 'Soins du visage', 'uploads/produits/lotion-cryo-active-100ml.jpg', 5
    UNION ALL SELECT 'Huile essentielle bio', 'Huile essentielle biologique pour les soins du quotidien.', 'Huiles essentielles', 'uploads/produits/huiles essentielle bio.webp', 3
    UNION ALL SELECT 'Mélange d’huiles essentielles', 'Mélange aromatique d’huiles essentielles.', 'Huiles essentielles', 'uploads/produits/melange-huiles-essentielles.avif', 3
    UNION ALL SELECT 'Huile essentielle aux orchidées', 'Huile de soin parfumée aux orchidées.', 'Soins du corps', 'uploads/produits/huile essentielles aux orchides.webp', 4
    UNION ALL SELECT 'Huile de soin botanique', 'Huile de soin multi-usage pour le corps.', 'Soins du corps', 'uploads/produits/babba31091820831.webp', 4
    UNION ALL SELECT 'Huile pailletée pour le corps', 'Huile illuminatrice pailletée pour le corps.', 'Soins du corps', 'uploads/produits/huile-pailletee-pours-corps.jpg', 5
    UNION ALL SELECT 'Huile précieuse à la vanille', 'Huile corporelle nourrissante au parfum de vanille.', 'Soins du corps', 'uploads/produits/huile-precieuse-vanille.jpg', 4
    UNION ALL SELECT 'Huile végétale de nigelle', 'Huile végétale de nigelle pour la peau et les cheveux.', 'Soins du corps', 'uploads/produits/huille-nigelle.png', 4
    UNION ALL SELECT 'Huile d’argan', 'Huile d’argan nourrissante pour la peau et les cheveux.', 'Soins du corps', 'uploads/produits/huile-argan.png', 4
    UNION ALL SELECT 'Huile de soin naturelle', 'Huile végétale de soin pour le corps.', 'Soins du corps', 'uploads/produits/85e577442f28e98d.jpg', 3
) AS d
JOIN categorie c ON c.nom = d.categorie
WHERE NOT EXISTS (SELECT 1 FROM produit p WHERE p.nom = d.nom);

INSERT INTO prix_produit (id_produit, prix, date_prix_produit)
SELECT p.id, d.prix, '2026-12-01'
FROM (
    SELECT 'Sérum vitamine C éclat' AS nom, 42000 AS prix
    UNION ALL SELECT 'Sérum botanique visage', 38000
    UNION ALL SELECT 'Soin visage douceur', 35000
    UNION ALL SELECT 'Gel contour des yeux et lèvres', 28000
    UNION ALL SELECT 'Lotion cryo-active', 32000
    UNION ALL SELECT 'Huile essentielle bio', 24000
    UNION ALL SELECT 'Mélange d’huiles essentielles', 30000
    UNION ALL SELECT 'Huile essentielle aux orchidées', 27000
    UNION ALL SELECT 'Huile de soin botanique', 26000
    UNION ALL SELECT 'Huile pailletée pour le corps', 33000
    UNION ALL SELECT 'Huile précieuse à la vanille', 36000
    UNION ALL SELECT 'Huile végétale de nigelle', 22000
    UNION ALL SELECT 'Huile d’argan', 25000
    UNION ALL SELECT 'Huile de soin naturelle', 20000
) AS d
JOIN produit p ON p.nom = d.nom
WHERE NOT EXISTS (
    SELECT 1 FROM prix_produit pp
    WHERE pp.id_produit = p.id AND pp.date_prix_produit = '2026-12-01'
);

INSERT INTO mouvement_stock (id_produit, date_mouvement, type, quantite, prix_achat)
SELECT p.id, '2026-12-01 08:00:00', 'entree', d.quantite, d.prix_achat
FROM (
    SELECT 'Sérum vitamine C éclat' AS nom, 18 AS quantite, 25000 AS prix_achat
    UNION ALL SELECT 'Sérum botanique visage', 12, 22000
    UNION ALL SELECT 'Soin visage douceur', 20, 20000
    UNION ALL SELECT 'Gel contour des yeux et lèvres', 10, 16000
    UNION ALL SELECT 'Lotion cryo-active', 15, 19000
    UNION ALL SELECT 'Huile essentielle bio', 12, 14000
    UNION ALL SELECT 'Mélange d’huiles essentielles', 10, 18000
    UNION ALL SELECT 'Huile essentielle aux orchidées', 14, 16000
    UNION ALL SELECT 'Huile de soin botanique', 16, 15000
    UNION ALL SELECT 'Huile pailletée pour le corps', 12, 19000
    UNION ALL SELECT 'Huile précieuse à la vanille', 15, 21000
    UNION ALL SELECT 'Huile végétale de nigelle', 18, 12000
    UNION ALL SELECT 'Huile d’argan', 15, 14000
    UNION ALL SELECT 'Huile de soin naturelle', 10, 11000
) AS d
JOIN produit p ON p.nom = d.nom
WHERE NOT EXISTS (
    SELECT 1 FROM mouvement_stock m
    WHERE m.id_produit = p.id AND m.date_mouvement = '2026-12-01 08:00:00'
      AND m.type = 'entree' AND m.quantite = d.quantite
);

-- Comptes de test. Mot de passe commun : Testeur123!
-- Le mot de passe est stocké sous forme de hash compatible avec password_verify().
INSERT OR IGNORE INTO utilisateur (nom, email, mot_de_passe, numero, role) VALUES
    ('Admin Test', 'admin.test@aesthetica.mg', '$2y$10$AOGMkZhvf6XaB5dsGclk.OYhqCSFR71lXWYviZPRNQ8HiE0jzuUlG', '0340000101', 'admin'),
    ('Gestionnaire Test', 'gestionnaire.test@aesthetica.mg', '$2y$10$AOGMkZhvf6XaB5dsGclk.OYhqCSFR71lXWYviZPRNQ8HiE0jzuUlG', '0340000102', 'gestionnaire'),
    ('Client Test', 'client.test@aesthetica.mg', '$2y$10$AOGMkZhvf6XaB5dsGclk.OYhqCSFR71lXWYviZPRNQ8HiE0jzuUlG', '0340000103', 'client'),
    ('Client Test 2', 'client2.test@aesthetica.mg', '$2y$10$AOGMkZhvf6XaB5dsGclk.OYhqCSFR71lXWYviZPRNQ8HiE0jzuUlG', '0340000104', 'client');

UPDATE utilisateur SET email_verified_at = COALESCE(email_verified_at, datetime('now'));

INSERT OR IGNORE INTO statut_commande (nom) VALUES
    ('commandé'), ('en cours'), ('annulé'), ('livré');

-- Commandes couvrant les principaux états visibles dans le back-office.
INSERT INTO commande (id_utilisateur, date, adresse_livraison)
SELECT u.id, d.date_commande, d.adresse
FROM (
    SELECT 'client.test@aesthetica.mg' AS email, '2026-12-02 09:15:00' AS date_commande, 'Analakely, Antananarivo' AS adresse
    UNION ALL SELECT 'client.test@aesthetica.mg', '2026-12-05 14:30:00', 'Andohalo, Antananarivo'
    UNION ALL SELECT 'client2.test@aesthetica.mg', '2026-12-07 11:00:00', 'Ivandry, Antananarivo'
    UNION ALL SELECT 'client2.test@aesthetica.mg', '2026-12-09 16:45:00', 'Ankorondrano, Antananarivo'
) AS d
JOIN utilisateur u ON u.email = d.email
WHERE NOT EXISTS (
    SELECT 1 FROM commande c WHERE c.id_utilisateur = u.id AND c.date = d.date_commande
);

-- Lignes de commande, avec le prix de vente enregistré au moment de l'achat.
INSERT INTO commande_fille (id_commande, id_produit, qte, prix)
SELECT c.id, p.id, d.qte, d.prix
FROM (
    SELECT '2026-12-02 09:15:00' AS date_commande, 'Sérum vitamine C éclat' AS produit, 1 AS qte, 42000 AS prix
    UNION ALL SELECT '2026-12-02 09:15:00', 'Huile précieuse à la vanille', 2, 36000
    UNION ALL SELECT '2026-12-05 14:30:00', 'Gel contour des yeux et lèvres', 1, 28000
    UNION ALL SELECT '2026-12-05 14:30:00', 'Huile d’argan', 1, 25000
    UNION ALL SELECT '2026-12-07 11:00:00', 'Mélange d’huiles essentielles', 2, 30000
    UNION ALL SELECT '2026-12-07 11:00:00', 'Huile végétale de nigelle', 1, 22000
    UNION ALL SELECT '2026-12-09 16:45:00', 'Lotion cryo-active', 1, 32000
) AS d
JOIN commande c ON c.date = d.date_commande
JOIN produit p ON p.nom = d.produit
WHERE NOT EXISTS (
    SELECT 1 FROM commande_fille f WHERE f.id_commande = c.id AND f.id_produit = p.id
);

-- Historique de statut : une commande livrée passe d’abord par « commandé » et « en cours ».
INSERT INTO commande_statut (id_commande, id_statut_commande, id_utilisateur, date)
SELECT c.id, s.id, u.id, d.date_statut
FROM (
    SELECT '2026-12-02 09:15:00' AS date_commande, 'commandé' AS statut, 'client.test@aesthetica.mg' AS auteur, '2026-12-02 09:15:00' AS date_statut
    UNION ALL SELECT '2026-12-02 09:15:00', 'en cours', 'gestionnaire.test@aesthetica.mg', '2026-12-02 13:00:00'
    UNION ALL SELECT '2026-12-02 09:15:00', 'livré', 'gestionnaire.test@aesthetica.mg', '2026-12-03 15:30:00'
    UNION ALL SELECT '2026-12-05 14:30:00', 'commandé', 'client.test@aesthetica.mg', '2026-12-05 14:30:00'
    UNION ALL SELECT '2026-12-05 14:30:00', 'en cours', 'gestionnaire.test@aesthetica.mg', '2026-12-05 17:00:00'
    UNION ALL SELECT '2026-12-07 11:00:00', 'commandé', 'client2.test@aesthetica.mg', '2026-12-07 11:00:00'
    UNION ALL SELECT '2026-12-07 11:00:00', 'annulé', 'client2.test@aesthetica.mg', '2026-12-07 12:10:00'
    UNION ALL SELECT '2026-12-09 16:45:00', 'commandé', 'client2.test@aesthetica.mg', '2026-12-09 16:45:00'
) AS d
JOIN commande c ON c.date = d.date_commande
JOIN statut_commande s ON s.nom = d.statut
JOIN utilisateur u ON u.email = d.auteur
WHERE NOT EXISTS (
    SELECT 1 FROM commande_statut cs
    WHERE cs.id_commande = c.id AND cs.id_statut_commande = s.id AND cs.date = d.date_statut
);

-- Sorties de stock pour les commandes prises en charge ou livrées.
INSERT INTO mouvement_stock (id_produit, id_commande, date_mouvement, type, quantite, prix_achat)
SELECT p.id, c.id, d.date_mouvement, 'sortie', f.qte, NULL
FROM commande c
JOIN commande_fille f ON f.id_commande = c.id
JOIN produit p ON p.id = f.id_produit
JOIN (
    SELECT '2026-12-02 09:15:00' AS date_commande, '2026-12-03 15:30:00' AS date_mouvement
    UNION ALL SELECT '2026-12-05 14:30:00', '2026-12-05 17:00:00'
) AS d ON d.date_commande = c.date
WHERE NOT EXISTS (
    SELECT 1 FROM mouvement_stock m
    WHERE m.id_commande = c.id AND m.id_produit = p.id AND m.type = 'sortie'
);

COMMIT;
