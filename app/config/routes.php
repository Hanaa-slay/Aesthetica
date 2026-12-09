<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\BackofficeController;
use App\Controller\HomeController;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;
use App\Controller\AuthController;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
    
    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/logout', [AuthController::class, 'logout']);

    $router->get('/produits', [HomeController::class, 'produitsPage']);

    $router->group('/gestion', function (Router $router) {
        $router->get('/dashboard', [BackofficeController::class, 'dashboard']);
        $router->get('/produits', [BackofficeController::class, 'produits']);
        $router->get('/utilisateurs', [BackofficeController::class, 'utilisateurs']);
    }, [RoleMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);
    