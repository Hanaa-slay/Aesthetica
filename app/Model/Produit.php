<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;
use Throwable;

class Produit
{
    private const DETAILS_SELECT = "SELECT p.id, p.nom, p.description, p.image_path, p.actif, p.stock_alerte,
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
           INNER JOIN categorie c ON c.id = p.id_categorie";

    private const DETAILS_FROM = " FROM produit p
           INNER JOIN categorie c ON c.id = p.id_categorie";

    public function __construct(private SimplePdo $db) {}

    /**
     * @return array<int, array<string, mixed>|Collection>
     */
    public function getAll(): array
    {
        return $this->db->fetchAll('SELECT * FROM produit WHERE deleted_at IS NULL ORDER BY nom');
    }

    public function getById(int $id): ?Collection
    {
        return $this->db->fetchRow('SELECT * FROM produit WHERE id = ? AND deleted_at IS NULL', [$id]) ?: null;
    }

    public function getDeletedById(int $id): ?Collection
    {
        return $this->db->fetchRow('SELECT * FROM produit WHERE id = ? AND deleted_at IS NOT NULL', [$id]) ?: null;
    }

    /** @return array<int, array<string,mixed>|Collection> */
    public function searchDeleted(int $limit = 20, int $offset = 0): array
    {
        return $this->db->fetchAll(
            "SELECT p.id, p.nom, p.image_path, p.actif, p.deleted_actif, p.deleted_at, c.nom AS categorie,
                    EXISTS (SELECT 1 FROM commande_fille f WHERE f.id_produit = p.id)
                    OR EXISTS (SELECT 1 FROM mouvement_stock m WHERE m.id_produit = p.id) AS has_dependencies
             FROM produit p JOIN categorie c ON c.id = p.id_categorie
             WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC, p.id DESC
             LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
    }

    public function countDeleted(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE deleted_at IS NOT NULL');
    }

    /**
     * Every product with its category, current price and current stock.
     *
     * @return array<int, array<string, mixed>|Collection>
     */
    public function getAllWithDetails(): array
    {
        return $this->searchWithDetails([], 100000, 0);
    }

    /**
     * Filtered and paginated product list with category, current price and stock.
     *
     * Supported filters: recherche, categorie, statut (actif|inactif),
     * stock_faible (truthy to keep rows at or below the alert threshold).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>|Collection>
     */
    public function searchWithDetails(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $limit = max(0, $limit);
        $offset = max(0, $offset);

        $sql = self::DETAILS_SELECT
            . $this->detailsWhere($filters)
            . ' ORDER BY p.nom'
            . ' LIMIT ' . $limit . ' OFFSET ' . $offset;

        return $this->db->fetchAll($sql, $this->detailsParams($filters));
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countWithDetails(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) AS total'
            . self::DETAILS_FROM
            . $this->detailsWhere($filters);

        $row = $this->db->fetchRow($sql, $this->detailsParams($filters));

        return $row === null ? 0 : (int) $row['total'];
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
     * Current stock: sum of entries minus exits.
     */
    public function getStock(int $id): int
    {
        $row = $this->db->fetchRow(
            "SELECT COALESCE(SUM(CASE WHEN type = 'entree' THEN quantite ELSE -quantite END), 0) AS stock
               FROM mouvement_stock
              WHERE id_produit = ?",
            [$id]
        );

        return $row === null ? 0 : (int) $row['stock'];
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

    /** Mark a product as deleted while preserving order, stock, and price history. */
    public function delete(int $id): void
    {
        $this->db->runQuery(
            'UPDATE produit SET deleted_at = ?, deleted_actif = actif, actif = 0 WHERE id = ? AND deleted_at IS NULL',
            [date('Y-m-d H:i:s'), $id]
        );
    }

    public function restore(int $id): bool
    {
        $result = $this->db->runQuery(
            'UPDATE produit SET actif = COALESCE(deleted_actif, 1), deleted_actif = NULL, deleted_at = NULL
             WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        );
        return $result->rowCount() === 1;
    }

    /** Permanently remove only unreferenced products that are already in the trash. */
    public function permanentlyDelete(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $product = $this->getDeletedById($id);
            if ($product === null || $this->hasDependencies($id)) {
                $this->db->rollBack();
                return false;
            }
            $this->db->runQuery('DELETE FROM prix_produit WHERE id_produit = ?', [$id]);
            $deleted = $this->db->runQuery('DELETE FROM produit WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
            if ($deleted->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function detailsWhere(array $filters): string
    {
        $conditions = ['p.deleted_at IS NULL'];

        $recherche = isset($filters['recherche']) ? trim((string) $filters['recherche']) : '';
        if ($recherche !== '') {
            $conditions[] = '(p.nom LIKE ? OR p.description LIKE ? OR c.nom LIKE ?)';
        }

        $categorie = isset($filters['categorie']) ? (int) $filters['categorie'] : 0;
        if ($categorie > 0) {
            $conditions[] = 'p.id_categorie = ?';
        }

        $statut = isset($filters['statut']) ? (string) $filters['statut'] : '';
        if ($statut === 'actif') {
            $conditions[] = 'p.actif = 1';
        } elseif ($statut === 'inactif') {
            $conditions[] = 'p.actif = 0';
        }

        if (!empty($filters['stock_faible'])) {
            $conditions[] = "COALESCE((SELECT SUM(CASE WHEN m.type = 'entree' THEN m.quantite ELSE -m.quantite END)
                                          FROM mouvement_stock m
                                         WHERE m.id_produit = p.id), 0) <= p.stock_alerte";
        }

        return ' WHERE ' . implode(' AND ', $conditions);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, mixed>
     */
    private function detailsParams(array $filters): array
    {
        $params = [];

        $recherche = isset($filters['recherche']) ? trim((string) $filters['recherche']) : '';
        if ($recherche !== '') {
            $like = '%' . $recherche . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $categorie = isset($filters['categorie']) ? (int) $filters['categorie'] : 0;
        if ($categorie > 0) {
            $params[] = $categorie;
        }

        return $params;
    }
}
