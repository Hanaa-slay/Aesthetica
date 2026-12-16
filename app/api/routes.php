<?php

require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/Reponse.php';

$router->group('/api/v1', function (\flight\net\Router $router): void {
    $router->get('/commandes', [\CommandeControllerV1::class, 'lister']);
    $router->get('/commandes/@id', [\CommandeControllerV1::class, 'lire']);
    $router->post('/commandes', [\CommandeControllerV1::class, 'creer']);
    $router->put('/commandes/@id', [\CommandeControllerV1::class, 'modifier']);
    $router->delete('/commandes/@id', [\CommandeControllerV1::class, 'supprimer']);
});

Flight::map('notFound', function () {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
    } else {
        Flight::halt(404, 'Page introuvable');
    }
});
