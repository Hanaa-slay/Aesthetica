<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use flight\net\Router;
use App\Controller\AuthController;
use App\Controller\CatalogueController;
use App\Controller\PanierController;
use App\Controller\CommandeController;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [CatalogueController::class, 'accueil']);
    
    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/logout', [AuthController::class, 'logout']);

    $router->get('/produits', [CatalogueController::class, 'index']);
    $router->get('/produits/@id:[0-9]+', [CatalogueController::class, 'detail']);

    $router->group('/panier', function (Router $router) {
        $router->get('/', [PanierController::class, 'index']);
        $router->post('/ajouter', [PanierController::class, 'ajouter']);
        $router->post('/modifier', [PanierController::class, 'modifier']);
        $router->post('/retirer', [PanierController::class, 'retirer']);
        $router->post('/vider', [PanierController::class, 'vider']);
        $router->get('/valider', [PanierController::class, 'validerForm']);
        $router->post('/valider', [PanierController::class, 'valider']);
    }, [CsrfMiddleware::class]);

    $router->group('/mes-commandes', function (Router $router) {
        $router->get('/', [CommandeController::class, 'index']);
        $router->get('/@id:[0-9]+', [CommandeController::class, 'detail']);
        $router->post('/@id:[0-9]+/annuler', [CommandeController::class, 'annuler']);
    }, [AuthMiddleware::class, CsrfMiddleware::class]);

    $router->group('/gestion', function (Router $router) {
        $router->get('/dashboard', [HomeController::class, 'dashboard']);
        $router->get('/produits', [HomeController::class, 'gestionProduits']);
        $router->get('/commandes', [HomeController::class, 'gestionCommandes']);
    }, [AuthMiddleware::class, RoleMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);
    
