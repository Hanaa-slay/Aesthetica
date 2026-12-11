<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class PasswordResetViewTest extends TestCase
{
    public function testRequestFormEscapesFlashMessageAndIncludesCsrf(): void
    {
        $baseUrl = '/shop/';
        $csrf = '<csrf>';
        $flashMessage = ['message' => '<script>alert(1)</script>'];

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/auth/password_reset_request.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('value="&lt;csrf&gt;"', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('/shop/mot-de-passe-oublie', $html);
    }

    public function testResetFormEscapesErrorsAndIncludesSingleUseToken(): void
    {
        $baseUrl = '/';
        $csrf = 'csrf-token';
        $token = 'safe-token';
        $valid = true;
        $error = null;
        $errors = ['password' => '<script>alert(1)</script>'];

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/auth/password_reset.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('name="token" value="safe-token"', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
