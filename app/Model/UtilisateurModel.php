<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

class UtilisateurModel
{
    public function __construct(private SimplePdo $db) {}

    /**
     * @return array<int, array<string, mixed>|Collection>
     */
    public function getAll(): array
    {
        return $this->db->fetchAll('SELECT id, nom, email, numero, role FROM utilisateur ORDER BY nom');
    }

    public function getById(int $id): ?Collection
    {
        return $this->db->fetchRow('SELECT * FROM utilisateur WHERE id = ?', [$id]) ?: null;
    }

    public function getByEmail(string $email): ?Collection
    {
        return $this->db->fetchRow('SELECT * FROM utilisateur WHERE email = ?', [$email]) ?: null;
    }

    public function create(string $nom, string $email, string $hash, string $role = 'client'): void
    {
        $this->db->runQuery(
            'INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)',
            [$nom, $email, $hash, $role]
        );
    }
}