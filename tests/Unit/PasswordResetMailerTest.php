<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\PasswordResetMailer;
use PHPUnit\Framework\TestCase;

class PasswordResetMailerTest extends TestCase
{
    public function testSimulatedMessageWritesResetLinkToConfiguredMailbox(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'aesthetica-mailbox-');
        self::assertNotFalse($path);

        try {
            (new PasswordResetMailer($path))->sendResetLink(
                'camille@example.test',
                '/reinitialiser-mot-de-passe?token=test-token'
            );
            $message = file_get_contents($path);

            self::assertIsString($message);
            self::assertStringContainsString('To: camille@example.test', $message);
            self::assertStringContainsString('/reinitialiser-mot-de-passe?token=test-token', $message);
        } finally {
            unlink($path);
        }
    }
}
