<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * Stock movements (entries from replenishment, exits from orders).
 */
class MouvementStock
{
    public const TYPES = ['entree', 'sortie'];

    public function __construct(private SimplePdo $db) {}

    /**
     * Record a stock entry (replenishment). Returns the new movement id.
     */
    public function addEntree(int $idProduit, int $quantite, ?int $prixAchat = null, ?string $date = null): int
    {
        return (int) $this->db->insert('mouvement_stock', [
            'id_produit' => $idProduit,
            'id_commande' => null,
            'date_mouvement' => $date !== null ? $date : date('Y-m-d H:i:s'),
            'type' => 'entree',
            'quantite' => $quantite,
            'prix_achat' => $prixAchat,
        ]);
    }

    /**
     * Filtered and paginated stock movement history with product/category.
     *
     * Supported filters: recherche, categorie, type (entree|sortie),
     * date_debut and date_fin (Y-m-d).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>|Collection>
     */
    public function searchWithDetails(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $limit = max(0, $limit);
        $offset = max(0, $offset);

        $sql = 'SELECT m.id, m.id_produit, m.id_commande, m.date_mouvement, m.type,
                       m.quantite, m.prix_achat,
                       p.nom AS produit, p.image_path, c.nom AS categorie
                  FROM mouvement_stock m
                  INNER JOIN produit p ON p.id = m.id_produit
                  INNER JOIN categorie c ON c.id = p.id_categorie'
            . $this->where($filters)
            . ' ORDER BY m.date_mouvement DESC, m.id DESC'
            . ' LIMIT ' . $limit . ' OFFSET ' . $offset;

        return $this->db->fetchAll($sql, $this->params($filters));
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countWithDetails(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) AS total
                  FROM mouvement_stock m
                  INNER JOIN produit p ON p.id = m.id_produit
                  INNER JOIN categorie c ON c.id = p.id_categorie'
            . $this->where($filters);

        $row = $this->db->fetchRow($sql, $this->params($filters));

        return $row === null ? 0 : (int) $row['total'];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function where(array $filters): string
    {
        $conditions = [];

        $recherche = isset($filters['recherche']) ? trim((string) $filters['recherche']) : '';
        if ($recherche !== '') {
            $conditions[] = '(p.nom LIKE ? OR c.nom LIKE ?)';
        }

        $categorie = isset($filters['categorie']) ? (int) $filters['categorie'] : 0;
        if ($categorie > 0) {
            $conditions[] = 'p.id_categorie = ?';
        }

        $type = isset($filters['type']) ? (string) $filters['type'] : '';
        if (in_array($type, self::TYPES, true)) {
            $conditions[] = 'm.type = ?';
        }

        $dateDebut = isset($filters['date_debut']) ? trim((string) $filters['date_debut']) : '';
        if ($dateDebut !== '') {
            $conditions[] = 'DATE(m.date_mouvement) >= ?';
        }

        $dateFin = isset($filters['date_fin']) ? trim((string) $filters['date_fin']) : '';
        if ($dateFin !== '') {
            $conditions[] = 'DATE(m.date_mouvement) <= ?';
        }

        return $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, mixed>
     */
    private function params(array $filters): array
    {
        $params = [];

        $recherche = isset($filters['recherche']) ? trim((string) $filters['recherche']) : '';
        if ($recherche !== '') {
            $like = '%' . $recherche . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $categorie = isset($filters['categorie']) ? (int) $filters['categorie'] : 0;
        if ($categorie > 0) {
            $params[] = $categorie;
        }

        $type = isset($filters['type']) ? (string) $filters['type'] : '';
        if (in_array($type, self::TYPES, true)) {
            $params[] = $type;
        }

        $dateDebut = isset($filters['date_debut']) ? trim((string) $filters['date_debut']) : '';
        if ($dateDebut !== '') {
            $params[] = $dateDebut;
        }

        $dateFin = isset($filters['date_fin']) ? trim((string) $filters['date_fin']) : '';
        if ($dateFin !== '') {
            $params[] = $dateFin;
        }

        return $params;
    }
}
