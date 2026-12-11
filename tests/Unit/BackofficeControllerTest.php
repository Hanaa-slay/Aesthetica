<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\BackofficeController;
use App\Model\Categories;
use App\Model\CommandeModel;
use App\Model\AuditLogModel;
use App\Model\MouvementStock;
use App\Model\Produit;
use App\Model\UtilisateurModel;
use App\Utils\Csrf;
use App\Utils\Paginator;
use App\Utils\ProduitImageUploader;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class BackofficeControllerTest extends TestCase
{
    public function testRestoreFromTrashIsLogged(): void
    {
        $user = ['id' => 3, 'nom' => 'Gestionnaire', 'role' => 'gestionnaire'];
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['redirect', 'request'])->getMock();
        $app->method('request')->willReturn($this->request(['csrf_token' => 'valid-token']));
        $app->expects($this->once())->method('redirect')->with('/gestion/corbeille');
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn($user);
        $session->expects($this->once())->method('set')->with('flash', ['type' => 'success', 'message' => 'Le produit a été restauré dans le catalogue.']);
        $products = $this->createMock(Produit::class);
        $products->expects($this->once())->method('getDeletedById')->with(12)->willReturn(new Collection(['id' => 12]));
        $products->expects($this->once())->method('restore')->with(12)->willReturn(true);
        $audit = $this->createMock(AuditLogModel::class);
        $audit->expects($this->once())->method('record')->with('product.restored', 3, null, 'product', 12, null, null);

        $this->controller($app, $session, $products, csrf: $this->validCsrf(), audit: $audit)->produitRestaurer('12');
    }

    public function testPermanentDeletionIsLoggedAndDeletesTheImageForAdmin(): void
    {
        $user = ['id' => 1, 'nom' => 'Admin', 'role' => 'admin'];
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['redirect', 'request'])->getMock();
        $app->method('request')->willReturn($this->request(['csrf_token' => 'valid-token']));
        $app->expects($this->once())->method('redirect')->with('/gestion/corbeille');
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn($user);
        $session->expects($this->once())->method('set')->with('flash', ['type' => 'success', 'message' => 'Le produit a été définitivement supprimé.']);
        $products = $this->createMock(Produit::class);
        $products->expects($this->once())->method('getDeletedById')->with(15)->willReturn(new Collection(['id' => 15, 'image_path' => 'uploads/produits/test.webp']));
        $products->expects($this->once())->method('hasDependencies')->with(15)->willReturn(false);
        $products->expects($this->once())->method('permanentlyDelete')->with(15)->willReturn(true);
        $images = $this->createMock(ProduitImageUploader::class);
        $images->expects($this->once())->method('delete')->with('uploads/produits/test.webp');
        $audit = $this->createMock(AuditLogModel::class);
        $audit->expects($this->once())->method('record')->with('product.permanently_deleted', 1, null, 'product', 15, null, null);

        $this->controller($app, $session, $products, csrf: $this->validCsrf(), images: $images, audit: $audit)
            ->produitSupprimerDefinitivement('15');
    }

    public function testNonAdminCannotPermanentlyDeleteFromTrash(): void
    {
        $user = ['id' => 4, 'nom' => 'Gestionnaire', 'role' => 'gestionnaire'];
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['redirect', 'request'])->getMock();
        $app->method('request')->willReturn($this->request(['csrf_token' => 'valid-token']));
        $app->expects($this->once())->method('redirect')->with('/gestion/corbeille');
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn($user);
        $session->expects($this->once())->method('set')->with('flash', ['type' => 'error', 'message' => 'Seul un administrateur peut supprimer définitivement un produit.']);
        $products = $this->createMock(Produit::class);
        $products->expects($this->never())->method('getDeletedById');

        $this->controller($app, $session, $products, csrf: $this->validCsrf())->produitSupprimerDefinitivement('15');
    }

    public function testGestionnaireCanCancelOrderFromBackoffice(): void
    {
        $user = ['id' => 2, 'nom' => 'Hery Rakoto', 'role' => 'gestionnaire'];
        $request = $this->request(['csrf_token' => 'valid-token', 'retour' => 'statut=en%20cours']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/commandes?statut=en%20cours');

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'success',
            'message' => 'La commande a été annulée. Le stock a été rétabli. (#42)',
        ]);

        $commandes = $this->createMock(CommandeModel::class);
        $commandes->expects($this->once())->method('find')->with(42)
            ->willReturn(new Collection(['id' => 42, 'statut' => 'en cours']));
        $commandes->expects($this->once())->method('changerStatut')
            ->with(42, 'annulé', 'gestionnaire', 2)->willReturn(true);

        $this->controller($app, $session, null, null, null, $this->validCsrf(), null, null, $commandes)
            ->commandeAnnuler('42');
    }

    public function testDashboardRendersWithSessionUser(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/dashboard', [
                'user' => $user,
                'active_nav' => 'dashboard',
            ]);

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $this->controller($app, $session)->dashboard();
    }

    public function testProduitsRendersProductList(): void
    {
        $user = ['id' => 2, 'nom' => 'Hery Rakoto', 'role' => 'gestionnaire'];
        $produits = [
            ['id' => 1, 'nom' => 'Crème aloe vera', 'categorie' => 'Soins du visage', 'prix' => 28000, 'stock' => 12],
        ];
        $categories = [new Collection(['id' => 1, 'nom' => 'Soins du visage'])];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($this->request());
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produits', $this->callback(
                static function (array $data) use ($user, $produits, $categories): bool {
                    return $data['user'] === $user
                        && $data['active_nav'] === 'produits'
                        && $data['produits'] === $produits
                        && $data['total'] === 1
                        && $data['pagination'] instanceof Paginator
                        && $data['pagination']->page() === 1
                        && $data['categories'] === $categories
                        && $data['flash'] === null;
                }
            ));

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $produitModel = $this->createMock(Produit::class);
        $produitModel->expects($this->once())
            ->method('countWithDetails')
            ->willReturn(1);
        $produitModel->expects($this->once())
            ->method('searchWithDetails')
            ->willReturn($produits);

        $categoriesModel = $this->createMock(Categories::class);
        $categoriesModel->method('getAll')->willReturn($categories);

        $this->controller($app, $session, $produitModel, $categoriesModel)->produits();
    }

    public function testProduitsAppliesSearchFiltersAndPagination(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $query = [
            'recherche' => 'crème',
            'categorie' => '2',
            'statut' => 'actif',
            'page' => '2',
        ];
        $filtres = ['recherche' => 'crème', 'categorie' => 2, 'statut' => 'actif'];

        $request = $this->request([], $query);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produits', $this->callback(
                static function (array $data) use ($filtres): bool {
                    return $data['filtres'] === $filtres
                        && $data['filtres_query'] === 'recherche=cr%C3%A8me&categorie=2&statut=actif'
                        && $data['pagination'] instanceof Paginator
                        && $data['pagination']->page() === 2
                        && $data['pagination']->offset() === 10;
                }
            ));

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $produitModel = $this->createMock(Produit::class);
        $produitModel->expects($this->once())
            ->method('countWithDetails')
            ->with($filtres)
            ->willReturn(15);
        $produitModel->expects($this->once())
            ->method('searchWithDetails')
            ->with($filtres, 10, 10)
            ->willReturn([]);

        $this->controller($app, $session, $produitModel)->produits();
    }

    public function testProduitsShowsAndConsumesFlashMessage(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $flash = ['type' => 'success', 'message' => 'Le produit a été créé.'];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($this->request());
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produits', $this->callback(
                static fn (array $data): bool => $data['flash'] === $flash
            ));

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : ($key === 'flash' ? $flash : null)
        );
        $session->expects($this->once())->method('delete')->with('flash');

        $produitModel = $this->createMock(Produit::class);
        $produitModel->method('countWithDetails')->willReturn(0);
        $produitModel->method('searchWithDetails')->willReturn([]);

        $this->controller($app, $session, $produitModel)->produits();
    }

    public function testUtilisateursRendersUserList(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $utilisateurs = [
            ['id' => 1, 'nom' => 'Admine', 'email' => 'admin@aesthetica.mg', 'numero' => '0340000001', 'role' => 'admin'],
            ['id' => 3, 'nom' => 'Miora Rabe', 'email' => 'miora@example.com', 'numero' => null, 'role' => 'client'],
        ];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($this->request());
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/utilisateurs', $this->callback(
                static function (array $data) use ($user, $utilisateurs): bool {
                    return $data['user'] === $user
                        && $data['active_nav'] === 'utilisateurs'
                        && $data['utilisateurs'] === $utilisateurs
                        && $data['total'] === 2
                        && $data['pagination'] instanceof Paginator
                        && $data['roles'] === UtilisateurModel::ROLES
                        && $data['flash'] === null;
                }
            ));

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $utilisateurModel = $this->createMock(UtilisateurModel::class);
        $utilisateurModel->expects($this->once())
            ->method('countSearch')
            ->willReturn(2);
        $utilisateurModel->expects($this->once())
            ->method('search')
            ->willReturn($utilisateurs);

        $this->controller($app, $session, null, null, $utilisateurModel)->utilisateurs();
    }

    public function testUtilisateurChangerRoleUpdatesRoleAsAdmin(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $target = new Collection(['id' => 5, 'nom' => 'Miora Rabe', 'role' => 'client']);
        $request = $this->request(['csrf_token' => 'valid-token', 'role' => 'gestionnaire']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/gestion/utilisateurs');

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'success',
            'message' => 'Le rôle de Miora Rabe a été mis à jour.',
        ]);

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->method('getById')->with(5)->willReturn($target);
        $utilisateurs->expects($this->once())->method('updateRole')->with(5, 'gestionnaire')->willReturn(true);

        $this->controller(
            $app,
            $session,
            null,
            null,
            $utilisateurs,
            $this->validCsrf()
        )->utilisateurChangerRole('5');
    }

    public function testUtilisateurChangerRoleIsForbiddenForGestionnaire(): void
    {
        $user = ['id' => 2, 'nom' => 'Hery Rakoto', 'role' => 'gestionnaire'];
        $request = $this->request(['csrf_token' => 'valid-token', 'role' => 'admin']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/utilisateurs');

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'error',
            'message' => 'Seul un administrateur peut modifier les rôles.',
        ]);

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->expects($this->never())->method('getById');
        $utilisateurs->expects($this->never())->method('updateRole');

        $this->controller(
            $app,
            $session,
            null,
            null,
            $utilisateurs,
            $this->validCsrf()
        )->utilisateurChangerRole('5');
    }

    public function testUtilisateurChangerRoleRejectsInvalidRole(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $request = $this->request(['csrf_token' => 'valid-token', 'role' => 'superadmin']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/utilisateurs');

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'error',
            'message' => 'Rôle invalide.',
        ]);

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->expects($this->never())->method('getById');
        $utilisateurs->expects($this->never())->method('updateRole');

        $this->controller(
            $app,
            $session,
            null,
            null,
            $utilisateurs,
            $this->validCsrf()
        )->utilisateurChangerRole('5');
    }

    public function testUtilisateurChangerRoleRejectsOwnRole(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $target = new Collection(['id' => 1, 'nom' => 'Admine', 'role' => 'admin']);
        $request = $this->request(['csrf_token' => 'valid-token', 'role' => 'client']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/utilisateurs');

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'error',
            'message' => 'Vous ne pouvez pas modifier votre propre rôle.',
        ]);

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->method('getById')->with(1)->willReturn($target);
        $utilisateurs->expects($this->never())->method('updateRole');

        $this->controller(
            $app,
            $session,
            null,
            null,
            $utilisateurs,
            $this->validCsrf()
        )->utilisateurChangerRole('1');
    }

    public function testProduitNouveauRendersEmptyForm(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $categories = [new Collection(['id' => 1, 'nom' => 'Soins du visage'])];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produit_form', [
                'user' => $user,
                'active_nav' => 'produits',
                'breadcrumbs' => [
                    ['label' => 'Produits', 'url' => 'gestion/produits'],
                    ['label' => 'Nouveau produit'],
                ],
                'mode' => 'create',
                'produit_id' => 0,
                'form' => [
                    'nom' => '',
                    'description' => '',
                    'id_categorie' => 0,
                    'prix' => null,
                    'stock_alerte' => 5,
                    'actif' => 1,
                    'image_path' => null,
                ],
                'categories' => $categories,
                'errors' => [],
            ]);

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $categoriesModel = $this->createMock(Categories::class);
        $categoriesModel->method('getAll')->willReturn($categories);

        $this->controller($app, $session, null, $categoriesModel)->produitNouveau();
    }

    public function testProduitCreerCreatesProductAndRedirects(): void
    {
        $request = $this->request([
            'csrf_token' => 'valid-token',
            'nom' => 'Sérum vitamine C',
            'description' => 'Sérum éclat',
            'id_categorie' => '1',
            'prix' => '45000',
            'stock_alerte' => '6',
            'actif' => '1',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/gestion/produits');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())
            ->method('set')
            ->with('flash', ['type' => 'success', 'message' => 'Le produit a été créé.']);

        $produits = $this->createMock(Produit::class);
        $produits->expects($this->once())
            ->method('create')
            ->with([
                'nom' => 'Sérum vitamine C',
                'description' => 'Sérum éclat',
                'id_categorie' => 1,
                'prix' => 45000,
                'stock_alerte' => 6,
                'actif' => 1,
                'image_path' => null,
            ], 45000)
            ->willReturn(3);

        $categories = $this->createMock(Categories::class);
        $categories->method('getById')->with(1)->willReturn(new Collection(['id' => 1]));

        $this->controller(
            $app,
            $session,
            $produits,
            $categories,
            null,
            $this->validCsrf()
        )->produitCreer();
    }

    public function testProduitCreerRejectsInvalidForm(): void
    {
        $request = $this->request([
            'csrf_token' => 'valid-token',
            'nom' => '',
            'id_categorie' => '0',
            'prix' => '',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produit_form', $this->callback(
                static fn (array $data): bool => $data['mode'] === 'create' && count($data['errors']) >= 2
            ));

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturn(null);

        $produits = $this->createMock(Produit::class);
        $produits->expects($this->never())->method('create');

        $categories = $this->createMock(Categories::class);
        $categories->method('getAll')->willReturn([]);

        $this->controller(
            $app,
            $session,
            $produits,
            $categories,
            null,
            $this->validCsrf()
        )->produitCreer();
    }

    public function testProduitCreerRejectsMalformedIntegerFields(): void
    {
        $request = $this->request([
            'csrf_token' => 'valid-token',
            'nom' => 'Soin de test',
            'id_categorie' => '1',
            'prix' => '18000abc',
            'stock_alerte' => '5.5',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produit_form', $this->callback(
                static function (array $data): bool {
                    return in_array('Le prix doit être supérieur à zéro.', $data['errors'], true)
                        && in_array('Le seuil d’alerte doit être un entier positif ou nul.', $data['errors'], true);
                }
            ));
        $app->expects($this->never())->method('redirect');

        $produits = $this->createMock(Produit::class);
        $produits->expects($this->never())->method('create');

        $categories = $this->createMock(Categories::class);
        $categories->method('getById')->with(1)->willReturn(new Collection(['id' => 1]));
        $categories->method('getAll')->willReturn([]);

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturn(null);

        $this->controller(
            $app,
            $session,
            $produits,
            $categories,
            null,
            $this->validCsrf()
        )->produitCreer();
    }

    public function testProduitCreerRejectsInvalidCsrf(): void
    {
        $request = $this->request(['csrf_token' => 'bad-token']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/gestion/produits');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'error',
            'message' => 'Votre session a expiré. Veuillez réessayer.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->expects($this->never())->method('create');

        $csrf = $this->createMock(Csrf::class);
        $csrf->method('validate')->with('bad-token')->willReturn(false);

        $this->controller($app, $session, $produits, null, null, $csrf)->produitCreer();
    }

    public function testProduitModifierRendersFilledForm(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $produit = new Collection([
            'id' => 4,
            'nom' => 'Mascara volume',
            'description' => 'Mascara noir',
            'id_categorie' => 2,
            'image_path' => 'uploads/produits/mascara.jpg',
            'stock_alerte' => 8,
            'actif' => 1,
        ]);
        $categories = [new Collection(['id' => 2, 'nom' => 'Maquillage'])];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produit_form', [
                'user' => $user,
                'active_nav' => 'produits',
                'breadcrumbs' => [
                    ['label' => 'Produits', 'url' => 'gestion/produits'],
                    ['label' => 'Modifier le produit'],
                ],
                'mode' => 'edit',
                'produit_id' => 4,
                'form' => [
                    'nom' => 'Mascara volume',
                    'description' => 'Mascara noir',
                    'id_categorie' => 2,
                    'prix' => 22000,
                    'stock_alerte' => 8,
                    'actif' => 1,
                    'image_path' => 'uploads/produits/mascara.jpg',
                ],
                'categories' => $categories,
                'errors' => [],
            ]);

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(4)->willReturn($produit);
        $produits->method('getPrixActuel')->with(4)->willReturn(22000);

        $categoriesModel = $this->createMock(Categories::class);
        $categoriesModel->method('getAll')->willReturn($categories);

        $this->controller($app, $session, $produits, $categoriesModel)->produitModifier('4');
    }

    public function testProduitMettreAJourUpdatesProduct(): void
    {
        $produit = new Collection([
            'id' => 4,
            'image_path' => 'uploads/produits/old.jpg',
        ]);

        $request = $this->request([
            'csrf_token' => 'valid-token',
            'nom' => 'Mascara volume intense',
            'description' => 'Mascara noir waterproof',
            'id_categorie' => '2',
            'prix' => '24000',
            'stock_alerte' => '8',
            'actif' => '1',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/gestion/produits');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'success',
            'message' => 'Le produit a été mis à jour.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(4)->willReturn($produit);
        $produits->expects($this->once())
            ->method('update')
            ->with(4, [
                'nom' => 'Mascara volume intense',
                'description' => 'Mascara noir waterproof',
                'id_categorie' => 2,
                'prix' => 24000,
                'stock_alerte' => 8,
                'actif' => 1,
                'image_path' => 'uploads/produits/old.jpg',
            ], 24000);

        $categories = $this->createMock(Categories::class);
        $categories->method('getById')->with(2)->willReturn(new Collection(['id' => 2]));

        $images = $this->createMock(ProduitImageUploader::class);
        $images->expects($this->never())->method('store');
        $images->expects($this->never())->method('delete');

        $this->controller(
            $app,
            $session,
            $produits,
            $categories,
            null,
            $this->validCsrf(),
            $images
        )->produitMettreAJour('4');
    }

    public function testProduitSupprimerSoftDeletesProductAndKeepsItsImage(): void
    {
        $produit = new Collection([
            'id' => 4,
            'image_path' => 'uploads/produits/mascara.jpg',
        ]);

        $request = $this->request(['csrf_token' => 'valid-token']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/produits');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'success',
            'message' => 'Le produit a été supprimé de la liste. Son historique est conservé.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(4)->willReturn($produit);
        $produits->expects($this->once())->method('delete')->with(4);
        $produits->expects($this->never())->method('setActif');

        $images = $this->createMock(ProduitImageUploader::class);
        $images->expects($this->never())->method('delete');

        $this->controller(
            $app,
            $session,
            $produits,
            null,
            null,
            $this->validCsrf(),
            $images
        )->produitSupprimer('4');
    }

    public function testProduitSupprimerSoftDeletesProductEvenWhenItHasDependencies(): void
    {
        $produit = new Collection([
            'id' => 4,
            'image_path' => 'uploads/produits/mascara.jpg',
        ]);

        $request = $this->request(['csrf_token' => 'valid-token']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/produits');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'success',
            'message' => 'Le produit a été supprimé de la liste. Son historique est conservé.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(4)->willReturn($produit);
        $produits->expects($this->once())->method('delete')->with(4);
        $produits->expects($this->never())->method('setActif');

        $images = $this->createMock(ProduitImageUploader::class);
        $images->expects($this->never())->method('delete');

        $this->controller(
            $app,
            $session,
            $produits,
            null,
            null,
            $this->validCsrf(),
            $images
        )->produitSupprimer('4');
    }

    public function testProduitReactiverActivatesProduct(): void
    {
        $produit = new Collection(['id' => 4]);
        $request = $this->request(['csrf_token' => 'valid-token']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/produits');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'success',
            'message' => 'Le produit a été réactivé.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(4)->willReturn($produit);
        $produits->expects($this->once())->method('setActif')->with(4, true);

        $this->controller(
            $app,
            $session,
            $produits,
            null,
            null,
            $this->validCsrf()
        )->produitReactiver('4');
    }

    public function testStockRendersReplenishmentPage(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $produits = [
            ['id' => 1, 'nom' => 'Crème hydratante', 'categorie' => 'Soins du visage', 'stock' => 7, 'stock_alerte' => 5],
        ];
        $categories = [new Collection(['id' => 1, 'nom' => 'Soins du visage'])];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($this->request());
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/stock', $this->callback(
                static function (array $data) use ($user, $produits): bool {
                    return $data['user'] === $user
                        && $data['active_nav'] === 'stock'
                        && $data['produits'] === $produits
                        && $data['total'] === 1
                        && $data['pagination'] instanceof Paginator
                        && $data['pagination_path'] === 'gestion/stock'
                        && $data['flash'] === null;
                }
            ));

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $produitModel = $this->createMock(Produit::class);
        $produitModel->expects($this->once())->method('countWithDetails')->willReturn(1);
        $produitModel->expects($this->once())->method('searchWithDetails')->willReturn($produits);

        $categoriesModel = $this->createMock(Categories::class);
        $categoriesModel->method('getAll')->willReturn($categories);

        $this->controller($app, $session, $produitModel, $categoriesModel)->stock();
    }

    public function testStockEntreeRecordsMovementAndRedirects(): void
    {
        $produit = new Collection(['id' => 1, 'nom' => 'Crème hydratante']);
        $request = $this->request([
            'csrf_token' => 'valid-token',
            'id_produit' => '1',
            'quantite' => '5',
            'prix_achat' => '12000',
            'retour' => 'recherche=cr%C3%A8me&page=2',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())
            ->method('redirect')
            ->with('/gestion/stock?recherche=cr%C3%A8me&page=2');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'success',
            'message' => '+5 unités ajoutées à « Crème hydratante ». Stock actuel : 17.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(1)->willReturn($produit);
        $produits->method('getStock')->with(1)->willReturn(17);

        $mouvements = $this->createMock(MouvementStock::class);
        $mouvements->expects($this->once())
            ->method('addEntree')
            ->with(1, 5, 12000);

        $this->controller(
            $app,
            $session,
            $produits,
            null,
            null,
            $this->validCsrf(),
            null,
            $mouvements
        )->stockEntree();
    }

    public function testStockEntreeRejectsInvalidQuantity(): void
    {
        $produit = new Collection(['id' => 1, 'nom' => 'Crème hydratante']);
        $request = $this->request([
            'csrf_token' => 'valid-token',
            'id_produit' => '1',
            'quantite' => '0',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/stock');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'error',
            'message' => 'La quantité doit être supérieure à zéro.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(1)->willReturn($produit);

        $mouvements = $this->createMock(MouvementStock::class);
        $mouvements->expects($this->never())->method('addEntree');

        $this->controller(
            $app,
            $session,
            $produits,
            null,
            null,
            $this->validCsrf(),
            null,
            $mouvements
        )->stockEntree();
    }

    public function testStockEntreeRejectsMalformedPurchasePrice(): void
    {
        $produit = new Collection(['id' => 1, 'nom' => 'Crème hydratante']);
        $request = $this->request([
            'csrf_token' => 'valid-token',
            'id_produit' => '1',
            'quantite' => '2',
            'prix_achat' => '12000abc',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/stock');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'error',
            'message' => 'Le prix d’achat doit être un entier positif ou nul.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->method('getById')->with(1)->willReturn($produit);
        $mouvements = $this->createMock(MouvementStock::class);
        $mouvements->expects($this->never())->method('addEntree');

        $this->controller(
            $app,
            $session,
            $produits,
            null,
            null,
            $this->validCsrf(),
            null,
            $mouvements
        )->stockEntree();
    }

    public function testStockEntreeRejectsInvalidCsrf(): void
    {
        $request = $this->request(['csrf_token' => 'bad-token']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/stock');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('set')->with('flash', [
            'type' => 'error',
            'message' => 'Votre session a expiré. Veuillez réessayer.',
        ]);

        $produits = $this->createMock(Produit::class);
        $produits->expects($this->never())->method('getById');

        $mouvements = $this->createMock(MouvementStock::class);
        $mouvements->expects($this->never())->method('addEntree');

        $csrf = $this->createMock(Csrf::class);
        $csrf->method('validate')->with('bad-token')->willReturn(false);

        $this->controller($app, $session, $produits, null, null, $csrf, null, $mouvements)->stockEntree();
    }

    public function testStockMouvementsRendersHistory(): void
    {
        $user = ['id' => 1, 'nom' => 'Admine', 'role' => 'admin'];
        $query = ['type' => 'entree', 'categorie' => '1', 'date_debut' => '2026-12-01'];
        $filtres = [
            'recherche' => '',
            'categorie' => 1,
            'type' => 'entree',
            'date_debut' => '2026-12-01',
            'date_fin' => '',
        ];
        $mouvements = [
            [
                'id' => 4,
                'id_produit' => 1,
                'produit' => 'Crème hydratante',
                'categorie' => 'Soins du visage',
                'type' => 'entree',
                'quantite' => 5,
                'prix_achat' => 12000,
                'date_mouvement' => '2026-12-08 10:00:00',
            ],
        ];
        $categories = [new Collection(['id' => 1, 'nom' => 'Soins du visage'])];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($this->request([], $query));
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/stock_mouvements', $this->callback(
                static function (array $data) use ($user, $mouvements, $filtres): bool {
                    return $data['user'] === $user
                        && $data['active_nav'] === 'stock'
                        && $data['mouvements'] === $mouvements
                        && $data['total'] === 1
                        && $data['filtres'] === $filtres
                        && $data['pagination'] instanceof Paginator
                        && $data['flash'] === null;
                }
            ));

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user' ? $user : null
        );

        $mouvementsModel = $this->createMock(MouvementStock::class);
        $mouvementsModel->expects($this->once())
            ->method('countWithDetails')
            ->with($filtres)
            ->willReturn(1);
        $mouvementsModel->expects($this->once())
            ->method('searchWithDetails')
            ->with($filtres, 15, 0)
            ->willReturn($mouvements);

        $categoriesModel = $this->createMock(Categories::class);
        $categoriesModel->method('getAll')->willReturn($categories);

        $this->controller(
            $app,
            $session,
            null,
            $categoriesModel,
            null,
            null,
            null,
            $mouvementsModel
        )->stockMouvements();
    }

    private function validCsrf(): Csrf
    {
        $csrf = $this->createMock(Csrf::class);
        $csrf->method('validate')->willReturn(true);

        return $csrf;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $query
     */
    private function request(array $data = [], array $query = []): Request
    {
        $request = new Request();
        $request->data = new Collection($data);
        $request->files = new Collection([]);
        $request->query = new Collection($query);

        return $request;
    }

    private function controller(
        Engine $app,
        Session $session,
        ?Produit $produits = null,
        ?Categories $categories = null,
        ?UtilisateurModel $utilisateurs = null,
        ?Csrf $csrf = null,
        ?ProduitImageUploader $images = null,
        ?MouvementStock $mouvements = null,
        ?CommandeModel $commandes = null,
        ?AuditLogModel $audit = null
    ): BackofficeController {
        return new BackofficeController(
            $app,
            $session,
            $produits ?? $this->createMock(Produit::class),
            $categories ?? $this->createMock(Categories::class),
            $utilisateurs ?? $this->createMock(UtilisateurModel::class),
            $csrf ?? $this->createMock(Csrf::class),
            $images ?? $this->createMock(ProduitImageUploader::class),
            $mouvements ?? $this->createMock(MouvementStock::class),
            $commandes,
            $audit
        );
    }
}
