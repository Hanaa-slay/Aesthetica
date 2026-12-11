<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class EmailVerificationModel
{
    public function __construct(private SimplePdo $db) {}

    public function countRequestsSince(string $hash, string $since): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM email_verification_tokens WHERE email_hash = ? AND requested_at >= ?', [$hash, $since]);
    }

    public function addRequest(?int $userId, string $emailHash, ?string $tokenHash, string $requestedAt, ?string $expiresAt): void
    {
        $this->db->runQuery('INSERT INTO email_verification_tokens (user_id, email_hash, token_hash, requested_at, expires_at) VALUES (?, ?, ?, ?, ?)', [$userId, $emailHash, $tokenHash, $requestedAt, $expiresAt]);
    }

    public function beginEmailChange(int $userId, string $emailHash, string $tokenHash, string $now, string $expiresAt, string $email): void
    {
        $this->db->transaction(function () use ($userId, $emailHash, $tokenHash, $now, $expiresAt, $email): void {
            $this->db->runQuery('UPDATE email_verification_tokens SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [$now, $userId]);
            $this->db->runQuery('UPDATE utilisateur SET pending_email = ? WHERE id = ?', [$email, $userId]);
            $this->addRequest($userId, $emailHash, $tokenHash, $now, $expiresAt);
        });
    }

    public function verify(string $tokenHash, string $now): bool
    {
        return (bool) $this->db->transaction(function () use ($tokenHash, $now): bool {
            $token = $this->db->fetchRow('SELECT id, user_id, email_hash FROM email_verification_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [$tokenHash, $now]);
            if ($token === null || $token['user_id'] === null) return false;
            $userId = (int) $token['user_id'];
            $user = $this->db->fetchRow('SELECT email, pending_email, email_verified_at FROM utilisateur WHERE id = ?', [$userId]);
            if ($user === null) return false;
            $targetEmail = $user['pending_email'] ?: $user['email'];
            if (!hash_equals((string) $token['email_hash'], hash('sha256', strtolower((string) $targetEmail)))) return false;
            if (!$user['pending_email'] && $user['email_verified_at']) return false;
            $claimed = $this->db->runQuery('UPDATE email_verification_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL AND expires_at > ?', [$now, (int) $token['id'], $now]);
            if ($claimed->rowCount() !== 1) return false;
            if ($user['pending_email']) {
                $this->db->runQuery('UPDATE utilisateur SET email = pending_email, pending_email = NULL, email_verified_at = ? WHERE id = ?', [$now, $userId]);
            } else {
                $this->db->runQuery('UPDATE utilisateur SET email_verified_at = ? WHERE id = ?', [$now, $userId]);
            }
            $this->db->runQuery('UPDATE email_verification_tokens SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [$now, $userId]);
            return true;
        });
    }
}
