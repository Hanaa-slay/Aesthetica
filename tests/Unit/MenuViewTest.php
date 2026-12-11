<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class MenuViewTest extends TestCase
{
    public function testLoggedInUserNameLinksToProfileBesideCart(): void
    {
        $user = ['id' => 4, 'nom' => 'Miora <Rabe>', 'role' => 'client'];
        $currentPath = '/produits';
        $csrf = 'test-token';

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/layout/menu.php';
        $html = (string) ob_get_clean();

        $cartPosition = strpos($html, '<a href="/panier"');
        $profilePosition = strpos($html, '<a href="/mon-compte"');

        $this->assertNotFalse($cartPosition);
        $this->assertNotFalse($profilePosition);
        $this->assertLessThan($profilePosition, $cartPosition);
        $this->assertStringContainsString('Miora &lt;Rabe&gt;</a>', $html);
    }

    public function testClientCatalogueHeaderShowsProfileButtonBesideCart(): void
    {
        $user = ['id' => 4, 'nom' => 'Miora Rabe', 'role' => 'client'];
        $csrf = 'test-token';
        $categories = [];
        $items = [];
        $cart = [];
        $filters = ['q' => '', 'categorie' => '', 'prix_min' => '', 'prix_max' => ''];
        $total = 0;
        $page = 1;
        $pages = 1;
        $flashMessage = null;

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/client/produits.php';
        $html = (string) ob_get_clean();

        $cartPosition = strpos($html, '<a href="/panier"');
        $profilePosition = strpos($html, '<a href="/mon-compte"');

        $this->assertNotFalse($cartPosition);
        $this->assertNotFalse($profilePosition);
        $this->assertLessThan($profilePosition, $cartPosition);
        $this->assertStringContainsString('aria-label="Profil de Miora Rabe"', $html);
    }
}
