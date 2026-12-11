ALTER TABLE produit
    ADD COLUMN deleted_actif TINYINT NULL;

UPDATE produit
SET deleted_actif = 1
WHERE deleted_at IS NOT NULL AND deleted_actif IS NULL;
