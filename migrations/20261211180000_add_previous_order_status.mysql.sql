ALTER TABLE commande_statut
    ADD COLUMN id_ancien_statut_commande INT NULL,
    ADD CONSTRAINT fk_commande_statut_previous_status
        FOREIGN KEY (id_ancien_statut_commande) REFERENCES statut_commande(id);

CREATE INDEX idx_commande_statut_previous_status
    ON commande_statut(id_ancien_statut_commande);
