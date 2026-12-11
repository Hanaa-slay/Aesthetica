<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\EmailVerificationModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class EmailVerificationModelTest extends TestCase
{
    private function database(string $emailVerifiedAt = ''): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, email TEXT, pending_email TEXT, email_verified_at TEXT)');
        $db->runQuery('INSERT INTO utilisateur VALUES (1, ?, NULL, ?)', ['old@example.com', $emailVerifiedAt ?: null]);
        $db->runQuery('CREATE TABLE email_verification_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, email_hash TEXT, token_hash TEXT, requested_at TEXT, expires_at TEXT, used_at TEXT)');
        return $db;
    }

    public function testInitialAddressTokenIsSingleUse(): void
    {
        $db = $this->database();
        $model = new EmailVerificationModel($db);
        $hash = hash('sha256', 'raw-token');
        $model->addRequest(1, hash('sha256', 'old@example.com'), $hash, '2026-12-11 10:00:00', '2026-12-11 11:00:00');
        $this->assertTrue($model->verify($hash, '2026-12-11 10:30:00'));
        $this->assertFalse($model->verify($hash, '2026-12-11 10:31:00'));
        $this->assertSame('2026-12-11 10:30:00', $db->fetchField('SELECT email_verified_at FROM utilisateur WHERE id = 1'));
    }

    public function testPendingAddressReplacesCurrentOnlyAfterVerification(): void
    {
        $db = $this->database('2026-12-01 10:00:00');
        $model = new EmailVerificationModel($db);
        $hash = hash('sha256', 'new@example.com');
        $tokenHash = hash('sha256', 'raw-token');
        $model->beginEmailChange(1, $hash, $tokenHash, '2026-12-11 10:00:00', '2026-12-11 11:00:00', 'new@example.com');
        $this->assertSame('old@example.com', $db->fetchField('SELECT email FROM utilisateur WHERE id = 1'));
        $this->assertTrue($model->verify($tokenHash, '2026-12-11 10:30:00'));
        $this->assertSame('new@example.com', $db->fetchField('SELECT email FROM utilisateur WHERE id = 1'));
        $this->assertFalse($model->verify($tokenHash, '2026-12-11 10:31:00'));
    }
}
