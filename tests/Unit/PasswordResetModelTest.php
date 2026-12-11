<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\PasswordResetModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class PasswordResetModelTest extends TestCase
{
    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, mot_de_passe TEXT NOT NULL)');
        $db->runQuery("INSERT INTO utilisateur (id, mot_de_passe) VALUES (1, 'old-hash')");
        $db->runQuery(
            'CREATE TABLE password_reset_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email_hash TEXT NOT NULL,
                user_id INTEGER,
                token_hash TEXT UNIQUE,
                requested_at TEXT NOT NULL,
                expires_at TEXT,
                used_at TEXT
            )'
        );

        return $db;
    }

    public function testResetTokenExpiresAndCanOnlyBeConsumedOnce(): void
    {
        $db = $this->createDatabase();
        $model = new PasswordResetModel($db);
        $tokenHash = hash('sha256', 'raw-token');
        $model->addRequest('email-hash', 1, $tokenHash, '2026-12-11 10:00:00', '2026-12-11 11:00:00');

        $this->assertFalse($model->isTokenValid($tokenHash, '2026-12-11 11:00:00'));
        $this->assertTrue($model->isTokenValid($tokenHash, '2026-12-11 10:30:00'));

        $newHash = password_hash('new-secure-password', PASSWORD_DEFAULT);
        $this->assertTrue($model->consumeTokenAndUpdatePassword($tokenHash, $newHash, '2026-12-11 10:30:00'));
        $this->assertFalse($model->isTokenValid($tokenHash, '2026-12-11 10:31:00'));
        $this->assertFalse($model->consumeTokenAndUpdatePassword($tokenHash, $newHash, '2026-12-11 10:31:00'));
        $this->assertTrue(password_verify('new-secure-password', (string) $db->fetchField('SELECT mot_de_passe FROM utilisateur WHERE id = 1')));
    }

    public function testRequestsForKnownAndUnknownEmailsCanBeCountedForRateLimiting(): void
    {
        $model = new PasswordResetModel($this->createDatabase());
        $model->addRequest('same-email-hash', null, null, '2026-12-11 10:00:00', null);
        $model->addRequest('same-email-hash', 1, hash('sha256', 'token'), '2026-12-11 10:10:00', '2026-12-11 11:10:00');

        $this->assertSame(2, $model->countRequestsSince('same-email-hash', '2026-12-11 09:30:00'));
        $this->assertSame(1, $model->countRequestsSince('same-email-hash', '2026-12-11 10:05:00'));
        $this->assertSame(0, $model->countRequestsSince('other-hash', '2026-12-11 09:30:00'));
    }
}
