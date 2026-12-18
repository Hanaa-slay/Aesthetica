CREATE TABLE categorie (
  id INTEGER PRIMARY KEY,
  nom TEXT NOT NULL UNIQUE, 
  actif integer not null default 1 check (actif in (0,1))
);

CREATE TABLE produit (
  id INTEGER PRIMARY KEY,
  nom TEXT NOT NULL,
  description TEXT,
  id_categorie INTEGER NOT NULL REFERENCES categorie(id),
  image_path TEXT,
  actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
  deleted_at TEXT,
  deleted_actif INTEGER CHECK (deleted_actif IN (0,1)),
  stock_alerte integer not null default 5 check (stock_alerte >= 0)
);

CREATE TABLE prix_produit (
  id INTEGER PRIMARY KEY,
  id_produit INTEGER NOT NULL REFERENCES produit(id),
  prix INTEGER NOT NULL CHECK (prix > 0),
  date_prix_produit TEXT NOT NULL 
);

CREATE TABLE utilisateur (
  id INTEGER PRIMARY KEY,
  nom TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  mot_de_passe TEXT NOT NULL,
  numero TEXT,
  email_verified_at TEXT,
  pending_email TEXT,
  role TEXT NOT NULL DEFAULT 'client'
       CHECK (role IN ('client','gestionnaire','admin'))
);

CREATE TABLE email_verification_tokens (
  id INTEGER PRIMARY KEY,
  user_id INTEGER REFERENCES utilisateur(id),
  email_hash TEXT NOT NULL,
  token_hash TEXT UNIQUE,
  requested_at TEXT NOT NULL,
  expires_at TEXT,
  used_at TEXT
);
CREATE INDEX idx_email_verification_email_request
ON email_verification_tokens(email_hash, requested_at);

CREATE TABLE audit_log (
  id INTEGER PRIMARY KEY,
  action TEXT NOT NULL,
  actor_user_id INTEGER REFERENCES utilisateur(id) ON DELETE SET NULL,
  target_user_id INTEGER REFERENCES utilisateur(id) ON DELETE SET NULL,
  target_type TEXT,
  target_id INTEGER,
  old_role TEXT,
  new_role TEXT,
  occurred_at TEXT NOT NULL
);
CREATE INDEX idx_audit_log_time ON audit_log(occurred_at DESC);
CREATE INDEX idx_audit_log_actor ON audit_log(actor_user_id);
CREATE INDEX idx_audit_log_target ON audit_log(target_user_id);

CREATE TABLE password_reset_tokens (
  id INTEGER PRIMARY KEY,
  email_hash TEXT NOT NULL,
  user_id INTEGER REFERENCES utilisateur(id),
  token_hash TEXT UNIQUE,
  requested_at TEXT NOT NULL,
  expires_at TEXT,
  used_at TEXT
);
CREATE INDEX idx_password_reset_email_request
ON password_reset_tokens(email_hash, requested_at);

CREATE TABLE statut_commande (
  id INTEGER PRIMARY KEY,
  nom TEXT NOT NULL UNIQUE check (nom IN ('commandé', 'en cours', 'annulé', 'livré'))
);

CREATE TABLE commande (
  id INTEGER PRIMARY KEY,
  id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id),
  date TEXT NOT NULL,
  adresse_livraison TEXT NOT NULL
);

CREATE TABLE commande_fille (
  id INTEGER PRIMARY KEY,
  id_commande INTEGER NOT NULL REFERENCES commande(id),
  id_produit INTEGER NOT NULL REFERENCES produit(id),
  qte INTEGER NOT NULL CHECK (qte > 0),
  prix INTEGER NOT NULL  
);

CREATE TABLE commande_statut (
  id INTEGER PRIMARY KEY,
  id_commande INTEGER NOT NULL REFERENCES commande(id),
  id_ancien_statut_commande INTEGER REFERENCES statut_commande(id),
  id_statut_commande INTEGER NOT NULL REFERENCES statut_commande(id),
  id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id), -- auteur
  date TEXT NOT NULL  -- 'YYYY-MM-DD HH:MM:SS'
);

CREATE TABLE mouvement_stock (
  id INTEGER PRIMARY KEY,
  id_produit INTEGER NOT NULL REFERENCES produit(id),
  id_commande INTEGER REFERENCES commande(id), -- NULL si entree
  date_mouvement TEXT NOT NULL,
  type TEXT NOT NULL CHECK (type IN ('entree','sortie')),
  quantite INTEGER NOT NULL CHECK (quantite > 0),
  prix_achat INTEGER  -- pour entree , permet la marge
);


-- Index
CREATE INDEX idx_prix
ON prix_produit(id_produit, date_prix_produit);

CREATE INDEX idx_commande_user
ON commande(id_utilisateur);

CREATE INDEX idx_statut
ON commande_statut(id_commande, date);

CREATE INDEX idx_mvt
ON mouvement_stock(id_produit);

CREATE INDEX idx_fille
ON commande_fille(id_commande);

-- Vue : statut courant de chaque commande
CREATE VIEW v_commande AS
SELECT
    c.id,
    c.id_utilisateur,
    u.nom,
    c.date,

    (
        SELECT s.nom
        FROM commande_statut cs
        JOIN statut_commande s
            ON s.id = cs.id_statut_commande
        WHERE cs.id_commande = c.id
        ORDER BY cs.date DESC, cs.id DESC
        LIMIT 1
    ) AS statut,

    (
        SELECT COALESCE(SUM(qte * prix), 0)
        FROM commande_fille f
        WHERE f.id_commande = c.id
    ) AS total

FROM commande c
JOIN utilisateur u ON u.id = c.id_utilisateur
;

-- The fresh SQLite schema already includes the changes from this migration.
CREATE TABLE _migrations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  applied_at TEXT NOT NULL
);
INSERT INTO _migrations (name, applied_at)
VALUES
  ('20261211120000_add_soft_delete_and_password_resets.sql', datetime('now')),
  ('20261211170000_add_email_verification_and_audit_log.sql', datetime('now')),
  ('20261211180000_add_previous_order_status.sql', datetime('now')),
  ('20261211190000_add_product_trash_restore.sql', datetime('now'));


