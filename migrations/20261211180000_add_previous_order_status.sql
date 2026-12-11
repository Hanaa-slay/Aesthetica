ALTER TABLE commande_statut
    ADD COLUMN id_ancien_statut_commande INTEGER REFERENCES statut_commande(id);

CREATE INDEX idx_commande_statut_previous_status
    ON commande_statut(id_ancien_statut_commande);
