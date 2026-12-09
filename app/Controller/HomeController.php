<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function index(): void
    {
    // retourne vers liste produits clients
        $this->app->redirect('/produits');
    }

    public function produitsPage(): void
    {
        $user = $this->session->get('user');
        $this->app->render('produits/liste', [
            'user' => is_array($user) ? $user : null,
        ]);
    }
}
