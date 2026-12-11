<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use flight\util\Collection;

require_once dirname(__DIR__, 2) . '/app/helpers/html.php';
require_once dirname(__DIR__, 2) . '/app/helpers/csrf.php';

final class ClientViewsTest extends TestCase
{
    public function testProductDetailKeepsEscapedContentAndAddToCartForm(): void
    {
        $html = $this->render('produit_detail', [
            'product' => ['id' => 8, 'id_categorie' => 2, 'nom' => '<Sérum>', 'categorie' => 'Visage', 'description' => 'Description', 'prix_actuel' => 25000, 'image_path' => null],
            'remainingStock' => 3,
            'csrf' => 'token',
            'backQuery' => 'categorie=2',
        ]);

        self::assertStringContainsString('&lt;Sérum&gt;', $html);
        self::assertStringContainsString('action="/panier/ajouter"', $html);
        self::assertStringContainsString('data-cart-add', $html);
        self::assertStringNotContainsString('name="ajax"', $html);
        self::assertStringContainsString('max="3"', $html);
        self::assertStringContainsString('name="_csrf" value="token"', $html);
    }

    public function testProductCatalogueKeepsOnlyTheCategorySelectFilter(): void
    {
        $html = $this->render('produits', [
            'items' => [],
            'categories' => [
                ['id' => 1, 'nom' => 'Visage'],
                ['id' => 2, 'nom' => 'Corps'],
            ],
            'filters' => ['q' => '', 'categorie' => '', 'prix_min' => '', 'prix_max' => ''],
            'total' => 0,
            'page' => 1,
            'pages' => 1,
        ]);

        self::assertSame(1, substr_count($html, 'name="categorie"'));
        self::assertStringNotContainsString('aria-label="Filtrer par catégorie"', $html);
        self::assertStringNotContainsString('href="/produits?categorie=', $html);
        self::assertStringContainsString('<option value="1"', $html);
        self::assertStringContainsString('Visage</option>', $html);
    }

    public function testProfileUsesTheSharedStorefrontShellAndStyles(): void
    {
        $html = $this->render('profil', [
            'profile' => new Collection(['id' => 2, 'nom' => 'Miora', 'email' => 'miora@example.test', 'numero' => null]),
            'user' => ['id' => 2, 'nom' => 'Miora', 'role' => 'client'],
            'values' => [],
            'errors' => [],
            'csrf' => 'csrf-token',
            'currentPath' => '/mon-compte',
            'title' => 'Mon profil',
            'cart' => [],
        ]);

        self::assertStringContainsString('href="/css/global.css"', $html);
        self::assertStringNotContainsString('href="/css/style.css"', $html);
        self::assertStringContainsString('Mon profil', $html);
        self::assertStringContainsString('rounded-lg border border-light-outline-variant', $html);
        self::assertStringContainsString('name="_csrf" value="csrf-token"', $html);
        self::assertStringContainsString('Aesthettica', $html);
    }

    public function testHomeAddToCartFormIsInterceptedWithoutAjaxFlag(): void
    {
        $html = $this->render('accueil', [
            'items' => [['id' => 8, 'nom' => 'Sérum', 'categorie' => 'Visage', 'description' => '', 'prix_actuel' => 25000, 'stock' => 3, 'image_path' => null]],
            'cart' => [],
            'csrf' => 'token',
        ]);

        self::assertStringContainsString('action="/panier/ajouter"', $html);
        self::assertStringContainsString('data-cart-add', $html);
        self::assertStringNotContainsString('name="ajax"', $html);
    }

    public function testProductDetailUsesSafeDefaultsForIncompleteProductData(): void
    {
        $html = $this->render('produit_detail', ['product' => []]);

        self::assertStringContainsString('Soin botanique', $html);
        self::assertStringContainsString('Prix indisponible', $html);
        self::assertStringContainsString('Stock indisponible', $html);
    }

    public function testCartRendersEmptyStateAndCheckoutActions(): void
    {
        $empty = $this->render('panier', ['lines' => [], 'total' => 0, 'csrf' => 'token']);
        self::assertStringContainsString('Votre panier est vide', $empty);

        $filled = $this->render('panier', [
            'lines' => [['id' => 4, 'quantite' => 2, 'produit' => ['id' => 4, 'nom' => 'Crème', 'categorie' => 'Visage', 'image_path' => null], 'prix' => 10000, 'stock' => 5, 'sous_total' => 20000]],
            'total' => 20000,
            'csrf' => 'token',
        ]);
        self::assertStringContainsString('action="/panier/modifier"', $filled);
        self::assertStringContainsString('action="/panier/retirer"', $filled);
        self::assertStringContainsString('href="/panier/valider"', $filled);
        self::assertStringContainsString('20 000 Ar', $filled);
    }

    public function testOrderListAndDetailPreservePaginationHistoryAndCancellation(): void
    {
        $list = $this->render('commandes', [
            'items' => [['id' => 12, 'date' => '2026-12-01', 'statut' => 'commandé', 'total' => 30000]],
            'page' => 1,
            'pages' => 2,
        ]);
        self::assertStringContainsString('Commande', $list);
        self::assertStringContainsString('href="/mes-commandes/12"', $list);
        self::assertStringContainsString('aria-label="Pagination commandes"', $list);

        $detail = $this->render('commande_detail', [
            'commande' => ['id' => 12, 'date' => '2026-12-01', 'statut' => 'commandé', 'total' => 30000],
            'lines' => [['nom' => 'Sérum', 'qte' => 1, 'prix' => 30000, 'sous_total' => 30000]],
            'history' => [['date' => '2026-12-01', 'ancien_statut' => null, 'nouveau_statut' => 'commandé', 'auteur' => 'client']],
            'csrf' => 'token',
        ]);
        self::assertStringContainsString('Historique des statuts', $detail);
        self::assertStringContainsString('action="/mes-commandes/12/annuler"', $detail);
        self::assertStringContainsString('name="_csrf" value="token"', $detail);
    }

    public function testOrderDetailAcceptsFlightCollectionFromDatabase(): void
    {
        $html = $this->render('commande_detail', [
            'commande' => new Collection([
                'id' => 10,
                'date' => '2026-12-10',
                'statut' => 'commandé',
                'total' => 25000,
            ]),
        ]);

        self::assertStringContainsString('Commande #10', $html);
        self::assertStringContainsString('action="/mes-commandes/10/annuler"', $html);
    }

    public function testPaymentKeepsAllPaymentOptionsAndOrderSummary(): void
    {
        $html = $this->render('paiement', [
            'lines' => [['produit' => ['nom' => 'Huile'], 'quantite' => 1, 'prix' => 15000, 'sous_total' => 15000]],
            'total' => 15000,
            'csrf' => 'token',
        ]);

        self::assertStringContainsString('value="mobile_money"', $html);
        self::assertStringContainsString('value="carte"', $html);
        self::assertStringContainsString('value="livraison"', $html);
        self::assertStringContainsString('action="/panier/valider"', $html);
        self::assertStringContainsString('15 000 Ar', $html);
    }

    /** @param array<string, mixed> $data */
    private function render(string $view, array $data): string
    {
        $path = dirname(__DIR__, 2) . '/app/views/client/' . $view . '.php';
        extract($data, EXTR_SKIP);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
