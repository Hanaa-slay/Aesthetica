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
use flight\net\Router;
use App\Controller\AuthController;
use App\Controller\CatalogueController;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [CatalogueController::class, 'accueil']);
    
    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/logout', [AuthController::class, 'logout']);

    $router->get('/produits', [CatalogueController::class, 'index']);
    $router->get('/produits/@id:[0-9]+', [CatalogueController::class, 'detail']);

    $router->group('/gestion', function (Router $router) {
        $router->get('/dashboard', [HomeController::class, 'dashboard']);
        $router->get('/produits', [HomeController::class, 'gestionProduits']);
        $router->get('/commandes', [HomeController::class, 'gestionCommandes']);
    }, [AuthMiddleware::class, RoleMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);
    
