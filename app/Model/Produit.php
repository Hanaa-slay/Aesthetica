<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

class Produit
{
    public function __construct(private SimplePdo $db) {}

    /**
     * @return array<int, array<string, mixed>|Collection>
     */
    public function getAll(): array
    {
        return $this->db->fetchAll('SELECT * FROM produit ORDER BY nom');
    }

    public function getById(int $id): ?Collection
    {
        return $this->db->fetchRow('SELECT * FROM produit WHERE id = ?', [$id]) ?: null;
    }

    /**
     * Produits with their category, current price and current stock.
     *
     * @return array<int, array<string, mixed>|Collection>
     */
    public function getAllWithDetails(): array
    {
        return $this->db->fetchAll(
            "SELECT p.id, p.nom, p.description, p.image_path, p.actif, p.stock_alerte,
                    c.nom AS categorie,
                    (SELECT pp.prix
                       FROM prix_produit pp
                      WHERE pp.id_produit = p.id
                      ORDER BY pp.date_prix_produit DESC, pp.id DESC
                      LIMIT 1) AS prix,
                    COALESCE((SELECT SUM(CASE WHEN m.type = 'entree' THEN m.quantite ELSE -m.quantite END)
                                FROM mouvement_stock m
                               WHERE m.id_produit = p.id), 0) AS stock
               FROM produit p
               INNER JOIN categorie c ON c.id = p.id_categorie
              ORDER BY p.nom"
        );
    }

    /**
     * Latest known price for a product (null when no price exists yet).
     */
    public function getPrixActuel(int $id): ?int
    {
        $row = $this->db->fetchRow(
            'SELECT prix FROM prix_produit
              WHERE id_produit = ?
              ORDER BY date_prix_produit DESC, id DESC
              LIMIT 1',
            [$id]
        );

        return $row === null ? null : (int) $row['prix'];
    }

    /**
     * Create a product together with its first price.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data, int $prix): int
    {
        return (int) $this->db->transaction(function () use ($data, $prix): int {
            $id = (int) $this->db->insert('produit', [
                'nom' => (string) $data['nom'],
                'description' => $data['description'] !== null ? (string) $data['description'] : null,
                'id_categorie' => (int) $data['id_categorie'],
                'image_path' => $data['image_path'] !== null ? (string) $data['image_path'] : null,
                'actif' => (int) $data['actif'],
                'stock_alerte' => (int) $data['stock_alerte'],
            ]);

            $this->db->runQuery(
                'INSERT INTO prix_produit (id_produit, prix, date_prix_produit) VALUES (?, ?, ?)',
                [$id, $prix, date('Y-m-d H:i:s')]
            );

            return $id;
        });
    }

    /**
     * Update a product. A new price is only appended when it differs from the
     * current one, so price history is preserved.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data, ?int $prix): void
    {
        $this->db->transaction(function () use ($id, $data, $prix): void {
            $this->db->runQuery(
                'UPDATE produit
                    SET nom = ?, description = ?, id_categorie = ?, image_path = ?,
                        actif = ?, stock_alerte = ?
                  WHERE id = ?',
                [
                    (string) $data['nom'],
                    $data['description'] !== null ? (string) $data['description'] : null,
                    (int) $data['id_categorie'],
                    $data['image_path'] !== null ? (string) $data['image_path'] : null,
                    (int) $data['actif'],
                    (int) $data['stock_alerte'],
                    $id,
                ]
            );

            if ($prix !== null && $prix !== $this->getPrixActuel($id)) {
                $this->db->runQuery(
                    'INSERT INTO prix_produit (id_produit, prix, date_prix_produit) VALUES (?, ?, ?)',
                    [$id, $prix, date('Y-m-d H:i:s')]
                );
            }
        });
    }

    public function setActif(int $id, bool $actif): void
    {
        $this->db->runQuery(
            'UPDATE produit SET actif = ? WHERE id = ?',
            [$actif ? 1 : 0, $id]
        );
    }

    /**
     * A product referenced by orders or stock movements must be kept for
     * history: callers should deactivate it instead of deleting it.
     */
    public function hasDependencies(int $id): bool
    {
        $row = $this->db->fetchRow(
            'SELECT (SELECT COUNT(*) FROM commande_fille WHERE id_produit = ?)
                  + (SELECT COUNT(*) FROM mouvement_stock WHERE id_produit = ?) AS total',
            [$id, $id]
        );

        return $row !== null && (int) $row['total'] > 0;
    }

    /**
     * Permanently delete a product and its prices (only for unreferenced rows).
     */
    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->db->runQuery('DELETE FROM prix_produit WHERE id_produit = ?', [$id]);
            $this->db->runQuery('DELETE FROM produit WHERE id = ?', [$id]);
        });
    }
}
