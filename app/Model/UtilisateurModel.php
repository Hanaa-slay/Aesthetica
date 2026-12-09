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

    /**
     * Filtered and paginated user list.
     *
     * Supported filters: recherche (nom/email/numero), role.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>|Collection>
     */
    public function search(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $limit = max(0, $limit);
        $offset = max(0, $offset);

        $sql = 'SELECT id, nom, email, numero, role FROM utilisateur'
            . $this->where($filters)
            . ' ORDER BY nom'
            . ' LIMIT ' . $limit . ' OFFSET ' . $offset;

        return $this->db->fetchAll($sql, $this->params($filters));
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countSearch(array $filters = []): int
    {
        $row = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM utilisateur' . $this->where($filters),
            $this->params($filters)
        );

        return $row === null ? 0 : (int) $row['total'];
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

    /**
     * @param array<string, mixed> $filters
     */
    private function where(array $filters): string
    {
        $conditions = [];

        $recherche = isset($filters['recherche']) ? trim((string) $filters['recherche']) : '';
        if ($recherche !== '') {
            $conditions[] = '(nom LIKE ? OR email LIKE ? OR numero LIKE ?)';
        }

        $role = isset($filters['role']) ? (string) $filters['role'] : '';
        if (in_array($role, self::ROLES, true)) {
            $conditions[] = 'role = ?';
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
            $params[] = $like;
        }

        $role = isset($filters['role']) ? (string) $filters['role'] : '';
        if (in_array($role, self::ROLES, true)) {
            $params[] = $role;
        }

        return $params;
    }
}