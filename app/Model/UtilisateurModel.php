<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

class UtilisateurModel
{
    public const ROLES = ['client', 'gestionnaire', 'admin'];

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

    /**
     * Update a user's role. Returns false when the role is not allowed.
     */
    public function updateRole(int $id, string $role): bool
    {
        if (!in_array($role, self::ROLES, true)) {
            return false;
        }

        $this->db->runQuery(
            'UPDATE utilisateur SET role = ? WHERE id = ?',
            [$role, $id]
        );

        return true;
    }
}