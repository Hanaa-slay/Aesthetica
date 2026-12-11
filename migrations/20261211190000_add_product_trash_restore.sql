ALTER TABLE produit
    ADD COLUMN deleted_actif INTEGER CHECK (deleted_actif IN (0, 1));

-- Earlier soft deletes deactivated all products; restore those legacy records as active.
UPDATE produit
SET deleted_actif = 1
WHERE deleted_at IS NOT NULL AND deleted_actif IS NULL;
