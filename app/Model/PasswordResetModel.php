<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class PasswordResetModel
{
    public function __construct(private SimplePdo $db) {}

    public function countRequestsSince(string $emailHash, string $since): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM password_reset_tokens WHERE email_hash = ? AND requested_at >= ?',
            [$emailHash, $since]
        );
    }

    public function addRequest(
        string $emailHash,
        ?int $userId,
        ?string $tokenHash,
        string $requestedAt,
        ?string $expiresAt
    ): void {
        $this->db->runQuery(
            'INSERT INTO password_reset_tokens (email_hash, user_id, token_hash, requested_at, expires_at, used_at)
             VALUES (?, ?, ?, ?, ?, NULL)',
            [$emailHash, $userId, $tokenHash, $requestedAt, $expiresAt]
        );
    }

    public function isTokenValid(string $tokenHash, string $now): bool
    {
        return $this->db->fetchField(
            'SELECT 1 FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [$tokenHash, $now]
        ) !== false;
    }

    public function consumeTokenAndUpdatePassword(string $tokenHash, string $passwordHash, string $now): bool
    {
        return (bool) $this->db->transaction(function () use ($tokenHash, $passwordHash, $now): bool {
            $token = $this->db->fetchRow(
                'SELECT t.id, t.user_id FROM password_reset_tokens t
                 INNER JOIN utilisateur u ON u.id = t.user_id
                 WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > ?',
                [$tokenHash, $now]
            );
            if ($token === null || $token['user_id'] === null) {
                return false;
            }

            $claimed = $this->db->runQuery(
                'UPDATE password_reset_tokens SET used_at = ?
                 WHERE id = ? AND used_at IS NULL AND expires_at > ?',
                [$now, (int) $token['id'], $now]
            );
            if ($claimed->rowCount() !== 1) {
                return false;
            }

            $this->db->runQuery(
                'UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?',
                [$passwordHash, (int) $token['user_id']]
            );
            // A successful reset invalidates every other outstanding link for this account.
            $this->db->runQuery(
                'UPDATE password_reset_tokens SET used_at = ? WHERE user_id = ? AND used_at IS NULL',
                [$now, (int) $token['user_id']]
            );

            return true;
        });
    }
}
