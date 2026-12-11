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
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use flight\net\Router;
use App\Controller\AuthController;
use App\Controller\CatalogueController;
use App\Controller\PanierController;
use App\Controller\CommandeController;
use App\Controller\ProfilController;
use App\Controller\PasswordResetController;
use App\Controller\EmailVerificationController;
use App\Controller\AuditLogController;
use App\Middleware\EmailVerifiedMiddleware;
use App\Middleware\AdminOnlyMiddleware;

$router->group('', function (Router $router) {
    $router->get('/', [CatalogueController::class, 'redirigerVersProduits']);
    
    $router->group('', function (Router $router) {
        $router->get('/login', [AuthController::class, 'loginForm']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->get('/register', [AuthController::class, 'registerForm']);
        $router->post('/register', [AuthController::class, 'register']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/mot-de-passe-oublie', [PasswordResetController::class, 'requestForm']);
        $router->post('/mot-de-passe-oublie', [PasswordResetController::class, 'requestReset']);
        $router->get('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'resetForm']);
        $router->post('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'resetPassword']);
        $router->get('/verification-email', [EmailVerificationController::class, 'index']);
        $router->post('/verification-email', [EmailVerificationController::class, 'resend']);
        $router->get('/verifier-email', [EmailVerificationController::class, 'verify']);
    }, [CsrfMiddleware::class]);

    $router->group('/mon-compte', function (Router $router) {
        $router->get('/', [ProfilController::class, 'index']);
        $router->post('/', [ProfilController::class, 'update']);
        $router->post('/mot-de-passe', [ProfilController::class, 'updatePassword']);
    }, [AuthMiddleware::class, EmailVerifiedMiddleware::class, CsrfMiddleware::class]);

    $router->get('/produits', [CatalogueController::class, 'index']);
    $router->get('/produits/@id:[0-9]+', [CatalogueController::class, 'detail']);

    $router->group('/panier', function (Router $router) {
        $router->get('/', [PanierController::class, 'index']);
        $router->post('/ajouter', [PanierController::class, 'ajouter']);
        $router->post('/modifier', [PanierController::class, 'modifier']);
        $router->post('/retirer', [PanierController::class, 'retirer']);
        $router->post('/vider', [PanierController::class, 'vider']);
        $router->get('/valider', [PanierController::class, 'validerForm'])->addMiddleware(EmailVerifiedMiddleware::class);
        $router->post('/valider', [PanierController::class, 'valider'])->addMiddleware(EmailVerifiedMiddleware::class);
    }, [CsrfMiddleware::class]);

    $router->group('/mes-commandes', function (Router $router) {
        $router->get('/', [CommandeController::class, 'index']);
        $router->get('/@id:[0-9]+', [CommandeController::class, 'detail']);
        $router->post('/@id:[0-9]+/annuler', [CommandeController::class, 'annuler']);
    }, [AuthMiddleware::class, EmailVerifiedMiddleware::class, CsrfMiddleware::class]);

    $router->group('/gestion', function (Router $router) {
        $router->get('/dashboard', [BackofficeController::class, 'dashboard']);
        $router->get('/corbeille', [BackofficeController::class, 'corbeille']);
        $router->post('/corbeille/produits/@id:[0-9]+/restaurer', [BackofficeController::class, 'produitRestaurer']);
        $router->post('/corbeille/produits/@id:[0-9]+/supprimer-definitivement', [BackofficeController::class, 'produitSupprimerDefinitivement'])->addMiddleware(AdminOnlyMiddleware::class);
        $router->get('/produits', [BackofficeController::class, 'produits']);
        $router->get('/produits/nouveau', [BackofficeController::class, 'produitNouveau']);
        $router->post('/produits', [BackofficeController::class, 'produitCreer']);
        $router->get('/produits/@id:[0-9]+/modifier', [BackofficeController::class, 'produitModifier']);
        $router->post('/produits/@id:[0-9]+', [BackofficeController::class, 'produitMettreAJour']);
        $router->post('/produits/@id:[0-9]+/supprimer', [BackofficeController::class, 'produitSupprimer']);
        $router->post('/produits/@id:[0-9]+/reactiver', [BackofficeController::class, 'produitReactiver']);
        $router->get('/stock', [BackofficeController::class, 'stock']);
        $router->post('/stock', [BackofficeController::class, 'stockEntree']);
        $router->get('/stock/mouvements', [BackofficeController::class, 'stockMouvements']);
        $router->get('/commandes', [BackofficeController::class, 'commandes']);
        $router->post('/commandes/@id:[0-9]+/confirmer', [BackofficeController::class, 'commandeConfirmer']);
        $router->post('/commandes/@id:[0-9]+/livrer', [BackofficeController::class, 'commandeLivrer']);
        $router->post('/commandes/@id:[0-9]+/annuler', [BackofficeController::class, 'commandeAnnuler']);
        $router->get('/utilisateurs', [BackofficeController::class, 'utilisateurs']);
        $router->post('/utilisateurs/@id/role', [BackofficeController::class, 'utilisateurChangerRole']);
    }, [AuthMiddleware::class, EmailVerifiedMiddleware::class, RoleMiddleware::class]);

    $router->group('/admin', function (Router $router) {
        $router->get('/journal', [AuditLogController::class, 'index']);
    }, [AuthMiddleware::class, AdminOnlyMiddleware::class, EmailVerifiedMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);
    
