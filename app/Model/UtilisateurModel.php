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

    public function emailUsedByAnotherUser(string $email, int $idUtilisateur): bool
    {
        return $this->db->fetchField(
            'SELECT 1 FROM utilisateur WHERE email = ? AND id <> ?',
            [$email, $idUtilisateur]
        ) !== false;
    }

    public function updateProfile(int $id, string $nom, string $email, ?string $numero): void
    {
        $this->db->runQuery(
            'UPDATE utilisateur SET nom = ?, email = ?, numero = ? WHERE id = ?',
            [$nom, $email, $numero, $id]
        );
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $this->db->runQuery('UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?', [$passwordHash, $id]);
    }

    public function create(string $nom, string $email, string $hash, string $role = 'client', ?string $numero = null): void
    {
        $this->db->runQuery(
            'INSERT INTO utilisateur (nom, email, mot_de_passe, role, numero) VALUES (?, ?, ?, ?, ?)',
            [$nom, $email, $hash, $role, $numero]
        );
    }
}
