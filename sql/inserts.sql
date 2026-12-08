PRAGMA foreign_keys = ON;
BEGIN;

INSERT INTO categorie (id, nom, actif) VALUES
(1,'Soins du visage',1),
(2,'Maquillage',1),
(3,'Soins du corps',1),
(4,'Cheveux',1),
(5,'Parfums',1),
(6,'Anciennes collections',0);

INSERT INTO produit (id, nom, description, id_categorie, image_path, actif, stock_alerte) VALUES
(1,'Crème hydratante aloe vera','Crème légère pour tous types de peau, 50 ml',1,'uploads/creme-aloe.jpg',1,5),
(2,'Sérum vitamine C','Sérum éclat anti-taches, 30 ml',1,'uploads/serum-vitc.jpg',1,5),
(3,'Rouge à lèvres mat','Teinte rouge intense, longue tenue',2,'uploads/rouge-levres.jpg',1,10),
(4,'Mascara volume','Mascara noir waterproof',2,'uploads/mascara.jpg',1,8),
(5,'Huile de coco vierge','Huile pour corps et cheveux, 250 ml',3,'uploads/huile-coco.jpg',1,5),
(6,'Gommage au café','Exfoliant corporel, 200 g',3,'uploads/gommage-cafe.jpg',1,5),
(7,'Shampoing au ravintsara','Shampoing purifiant, 300 ml',4,'uploads/shampoing.jpg',1,6),
(8,'Masque capillaire karité','Masque nourrissant, 250 ml',4,'uploads/masque-karite.jpg',1,4),
(9,'Eau de parfum vanille','Parfum à la vanille, 50 ml',5,'uploads/parfum-vanille.jpg',1,3),
(10,'Fond de teint (ancien)','Produit retiré de la vente',6,NULL,0,0);

INSERT INTO prix_produit (id_produit, prix, date_prix_produit) VALUES
(1,25000,'2026-09-01'),(2,45000,'2026-09-01'),(3,18000,'2026-09-01'),
(4,22000,'2026-09-01'),(5,15000,'2026-09-01'),(6,20000,'2026-09-01'),
(7,16000,'2026-09-01'),(8,28000,'2026-09-01'),(9,75000,'2026-09-01'),
(10,30000,'2026-09-01'),
(1,28000,'2026-11-01'),(3,20000,'2026-11-01'),(9,80000,'2026-11-15');

INSERT INTO utilisateur (id, nom, email, mot_de_passe, numero, role) VALUES
(1,'Admin','admin@aesthetica.mg','password123','0340000001','admin'),
(2,'Hery Rakoto','hery@aesthetica.mg','password123','0320000002','gestionnaire'),
(3,'Miora Rabe','miora@example.com','password123','0330000003','client'),
(4,'Tojo Andria','tojo@example.com','password123','0340000004','client'),
(5,'Fanja Razafy','fanja@example.com','password123','0380000005','client'),
(6,'Njaka Randria','njaka@example.com','password123',NULL,'client');

INSERT INTO statut_commande (id, nom) VALUES
(1,'commandé'),(2,'en cours'),(3,'annulé'),(4,'livré');

INSERT INTO commande (id, id_utilisateur, date, adresse_livraison) VALUES
(1,3,'2026-09-15 10:20:00','Analakely, Antananarivo'),
(2,4,'2026-10-03 14:05:00','Andoharanofotsy, Antananarivo'),
(3,5,'2026-10-22 09:30:00','Ivandry, Antananarivo'),
(4,3,'2026-11-05 16:45:00','Analakely, Antananarivo'),
(5,6,'2026-11-18 11:10:00','Ambanidia, Antananarivo'),
(6,4,'2026-11-29 18:00:00','Andoharanofotsy, Antananarivo'),
(7,5,'2026-12-04 08:15:00','Ivandry, Antananarivo'),
(8,3,'2026-12-08 09:00:00','Analakely, Antananarivo');

INSERT INTO commande_fille (id_commande, id_produit, qte, prix) VALUES
(1,1,2,25000),(1,3,1,18000),
(2,5,3,15000),(2,7,2,16000),
(3,9,1,75000),(3,2,1,45000),
(4,3,4,20000),(4,4,2,22000),
(5,6,2,20000),(5,8,1,28000),
(6,1,1,28000),(6,9,2,80000),
(7,2,2,45000),(7,5,1,15000),
(8,4,1,22000),(8,7,3,16000);

INSERT INTO commande_statut (id_commande, id_statut_commande, id_utilisateur, date) VALUES
(1,1,3,'2026-09-15 10:20:00'),(1,2,2,'2026-09-15 13:00:00'),(1,4,2,'2026-09-17 15:00:00'),
(2,1,4,'2026-10-03 14:05:00'),(2,2,2,'2026-10-04 08:00:00'),(2,4,2,'2026-10-06 11:30:00'),
(3,1,5,'2026-10-22 09:30:00'),(3,2,2,'2026-10-22 14:00:00'),(3,4,2,'2026-10-24 10:00:00'),
(4,1,3,'2026-11-05 16:45:00'),(4,2,1,'2026-11-06 08:30:00'),(4,4,1,'2026-11-08 12:00:00'),
(5,1,6,'2026-11-18 11:10:00'),(5,3,6,'2026-11-18 12:00:00'),
(6,1,4,'2026-11-29 18:00:00'),(6,2,2,'2026-11-30 08:00:00'),(6,4,2,'2026-12-02 16:00:00'),
(7,1,5,'2026-12-04 08:15:00'),(7,2,2,'2026-12-04 10:00:00'),
(8,1,3,'2026-12-08 09:00:00');

-- entrées de stock
INSERT INTO mouvement_stock (id_produit, date_mouvement, type, quantite, prix_achat) VALUES
(1,'2026-09-01 08:00:00','entree',30,15000),
(2,'2026-09-01 08:00:00','entree',20,28000),
(3,'2026-09-01 08:00:00','entree',12,10000),
(4,'2026-09-01 08:00:00','entree',25,13000),
(5,'2026-09-01 08:00:00','entree',40,8000),
(6,'2026-09-01 08:00:00','entree',15,11000),
(7,'2026-09-01 08:00:00','entree',20,9000),
(8,'2026-09-01 08:00:00','entree',3,17000),
(9,'2026-09-01 08:00:00','entree',5,50000);

-- sorties : commandes validées par le gestionnaire
INSERT INTO mouvement_stock (id_produit, id_commande, date_mouvement, type, quantite)
SELECT f.id_produit, f.id_commande, cs.date, 'sortie', f.qte
FROM commande_fille f
JOIN commande_statut cs ON cs.id_commande = f.id_commande AND cs.id_statut_commande = 2
ORDER BY cs.date, f.id;

COMMIT;