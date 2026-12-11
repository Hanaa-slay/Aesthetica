<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CatalogueModel;
use App\Utils\PhpView;
use flight\Engine;
use flight\Session;

class CatalogueController
{
    public function __construct(private Engine $app, private CatalogueModel $catalogue, private Session $session) {}

    public function redirigerVersProduits(): void
    {
        $this->app->redirect('/produits');
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $filters = ['q' => (string) ($query->q ?? ''), 'categorie' => (string) ($query->categorie ?? ''), 'prix_min' => (string) ($query->prix_min ?? ''), 'prix_max' => (string) ($query->prix_max ?? '')];
        $page = max(1, (int) ($query->page ?? 1));
        $result = $this->catalogue->liste($filters, $page);
        $user = $this->session->get('user');
        $cart = $this->session->get('panier', []);
        PhpView::render($this->app, 'client/produits', ['user' => is_array($user) ? $user : null, 'currentPath' => '/produits', 'csrf' => $this->csrfToken(), 'flashMessage' => flash(null, null, $this->session), 'items' => $result['items'], 'cart' => is_array($cart) ? $cart : [], 'total' => $result['total'], 'filters' => $filters, 'page' => $page, 'pages' => max(1, (int) ceil($result['total'] / 12)), 'categories' => $this->catalogue->categories()]);
    }

    public function accueil(): void
    {
        $result = $this->catalogue->liste([], 1, 6);
        $user = $this->session->get('user');
        $cart = $this->session->get('panier', []);
        PhpView::render($this->app, 'client/accueil', ['user' => is_array($user) ? $user : null, 'currentPath' => '/', 'csrf' => $this->csrfToken(), 'flashMessage' => flash(null, null, $this->session), 'items' => $result['items'], 'cart' => is_array($cart) ? $cart : [], 'categories' => $this->catalogue->categories()]);
    }

    public function detail(string $id): void
    {
        $product = $this->catalogue->find((int) $id);
        if ($product === null) {
            $this->app->response()->status(404);
            PhpView::render($this->app, 'erreurs/404');
            return;
        }
        $user = $this->session->get('user');
        $query = $this->app->request()->query;
        $backQuery = http_build_query(['q' => (string) ($query->q ?? ''), 'categorie' => (string) ($query->categorie ?? ''), 'prix_min' => (string) ($query->prix_min ?? ''), 'prix_max' => (string) ($query->prix_max ?? '')]);
        $cart = $this->session->get('panier', []);
        $inCart = is_array($cart) ? (int) ($cart[(int) $id] ?? 0) : 0;
        $remainingStock = max(0, (int) ($product['stock'] ?? 0) - $inCart);
        PhpView::render($this->app, 'client/produit_detail', ['user' => is_array($user) ? $user : null, 'currentPath' => '/produits', 'csrf' => $this->csrfToken(), 'flashMessage' => flash(null, null, $this->session), 'backQuery' => $backQuery, 'product' => $product, 'remainingStock' => $remainingStock, 'cart' => is_array($cart) ? $cart : []]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') { $token = bin2hex(random_bytes(32)); $this->session->set('csrf_token', $token); }
        return $token;
    }
}
