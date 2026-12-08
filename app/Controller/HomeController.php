<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\Engine;
use flight\Session;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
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

    public function dashboard(): void {
        $this->app->render('backoffice/dashboard', [
            'user' => $this->session->get('user'),
        ]);
    }
}
