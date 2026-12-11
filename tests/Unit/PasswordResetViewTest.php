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
        $title = 'Mot de passe oublié';
        $currentPath = '/mot-de-passe-oublie';
        $user = null;
        $cart = [];
        $categories = [];
        $developmentResetLink = null;
        $flashMessage = ['message' => '<script>alert(1)</script>'];

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/auth/password_reset_request.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('value="&lt;csrf&gt;"', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('/shop/mot-de-passe-oublie', $html);
        self::assertStringContainsString('href="/css/global.css"', $html);
        self::assertStringContainsString('Aesthettica', $html);
        self::assertStringNotContainsString('Lien de test (mode développement)', $html);
    }

    public function testRequestPageDisplaysDevelopmentLinkOnlyWhenProvided(): void
    {
        $baseUrl = '/';
        $csrf = 'csrf-token';
        $title = 'Mot de passe oublié';
        $currentPath = '/mot-de-passe-oublie';
        $user = null;
        $cart = [];
        $categories = [];
        $flashMessage = null;
        $developmentResetLink = '/reinitialiser-mot-de-passe?token=raw-token';

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/auth/password_reset_request.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('Lien de test (mode développement)', $html);
        self::assertStringContainsString('href="/reinitialiser-mot-de-passe?token=raw-token"', $html);
    }

    public function testResetFormEscapesErrorsAndIncludesSingleUseToken(): void
    {
        $baseUrl = '/';
        $csrf = 'csrf-token';
        $title = 'Réinitialiser le mot de passe';
        $currentPath = '/reinitialiser-mot-de-passe';
        $user = null;
        $cart = [];
        $categories = [];
        $token = 'safe-token';
        $valid = true;
        $error = null;
        $errors = ['password' => '<script>alert(1)</script>'];

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/auth/password_reset.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('name="token" value="safe-token"', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('href="/css/global.css"', $html);
    }
}
