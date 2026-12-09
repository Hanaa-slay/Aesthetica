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

}