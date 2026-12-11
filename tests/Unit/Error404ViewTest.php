<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class Error404ViewTest extends TestCase
{
    public function test404PageOffersBrandedRecoveryLinks(): void
    {
        ob_start();
        require dirname(__DIR__, 2) . '/app/views/erreurs/404.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('<title>Produit introuvable — Aesthettica</title>', $html);
        self::assertStringContainsString('href="/css/global.css"', $html);
        self::assertStringContainsString('Erreur 404', $html);
        self::assertStringContainsString('href="/"', $html);
        self::assertStringContainsString('href="/produits"', $html);
        self::assertStringContainsString('Retour au catalogue', $html);
    }
}
