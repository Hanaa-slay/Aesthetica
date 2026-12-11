<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class CatalogueModel
{
    public function __construct(private SimplePdo $db) {}

    /** @return array<int, array<string, mixed>|\flight\util\Collection> */
    public function categories(): array
    {
        return $this->db->fetchAll('SELECT id, nom FROM categorie WHERE actif = 1 ORDER BY nom');
    }

    /** @param array<string, mixed> $filters
     *  @return array{items: array<int, array<string, mixed>|\flight\util\Collection>, total: int}
     */
    public function liste(array $filters, int $page, int $perPage = 12): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $now = date('Y-m-d H:i:s');
        $where = 'p.deleted_at IS NULL AND p.actif = 1 AND c.actif = 1';
        $params = [$now];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') { $where .= ' AND p.nom LIKE ?'; $params[] = '%' . $q . '%'; }
        $category = (int) ($filters['categorie'] ?? 0);
        if ($category > 0) { $where .= ' AND p.id_categorie = ?'; $params[] = $category; }
        $min = $filters['prix_min'] ?? '';
        if ($min !== '' && is_numeric($min)) { $where .= ' AND price.prix >= ?'; $params[] = (float) $min; }
        $max = $filters['prix_max'] ?? '';
        if ($max !== '' && is_numeric($max)) { $where .= ' AND price.prix <= ?'; $params[] = (float) $max; }
        $base = ' FROM produit p JOIN categorie c ON c.id = p.id_categorie LEFT JOIN prix_produit price ON price.id = (SELECT pp.id FROM prix_produit pp WHERE pp.id_produit = p.id AND pp.date_prix_produit <= ? ORDER BY pp.date_prix_produit DESC, pp.id DESC LIMIT 1) WHERE ' . $where;
        $total = (int) $this->db->fetchField('SELECT COUNT(DISTINCT p.id)' . $base, $params);
        $items = $this->db->fetchAll(
            'SELECT p.*, c.nom AS categorie, price.prix AS prix_actuel,
                    (SELECT COALESCE(SUM(CASE type WHEN \'sortie\' THEN -quantite ELSE quantite END), 0)
                     FROM mouvement_stock WHERE id_produit = p.id) AS stock' . $base .
            ' ORDER BY p.id DESC LIMIT ? OFFSET ?',
            array_merge($params, [$perPage, $offset])
        );
        return ['items' => $items, 'total' => $total];
    }

    /** @return array<string, mixed>|\flight\util\Collection|null */
    public function find(int $id)
    {
        $now = date('Y-m-d H:i:s');
        return $this->db->fetchRow('SELECT p.*, c.nom AS categorie, price.prix AS prix_actuel, (SELECT COALESCE(SUM(CASE type WHEN \'sortie\' THEN -quantite ELSE quantite END), 0) FROM mouvement_stock WHERE id_produit = p.id) AS stock FROM produit p JOIN categorie c ON c.id = p.id_categorie LEFT JOIN prix_produit price ON price.id = (SELECT pp.id FROM prix_produit pp WHERE pp.id_produit = p.id AND pp.date_prix_produit <= ? ORDER BY pp.date_prix_produit DESC, pp.id DESC LIMIT 1) WHERE p.id = ? AND p.deleted_at IS NULL AND p.actif = 1 AND c.actif = 1', [$now, $id]) ?: null;
    }
}
