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

}