<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\BackofficeController;
use App\Model\Produit;
use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class BackofficeControllerTest extends TestCase
{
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
        $session->method('get')->with('user')->willReturn($user);

        $controller = new BackofficeController(
            $app,
            $session,
            $this->createMock(Produit::class),
            $this->createMock(UtilisateurModel::class)
        );

        $controller->dashboard();
    }

    public function testProduitsRendersProductList(): void
    {
        $user = ['id' => 2, 'nom' => 'Hery Rakoto', 'role' => 'gestionnaire'];
        $produits = [
            ['id' => 1, 'nom' => 'Crème aloe vera', 'categorie' => 'Soins du visage', 'prix' => 28000, 'stock' => 12],
        ];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/produits', [
                'user' => $user,
                'active_nav' => 'produits',
                'produits' => $produits,
                'total' => 1,
            ]);

        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn($user);

        $produitModel = $this->createMock(Produit::class);
        $produitModel->expects($this->once())
            ->method('getAllWithDetails')
            ->willReturn($produits);

        $controller = new BackofficeController(
            $app,
            $session,
            $produitModel,
            $this->createMock(UtilisateurModel::class)
        );

        $controller->produits();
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
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('backoffice/utilisateurs', [
                'user' => $user,
                'active_nav' => 'utilisateurs',
                'utilisateurs' => $utilisateurs,
                'total' => 2,
            ]);

        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn($user);

        $utilisateurModel = $this->createMock(UtilisateurModel::class);
        $utilisateurModel->expects($this->once())
            ->method('getAll')
            ->willReturn($utilisateurs);

        $controller = new BackofficeController(
            $app,
            $session,
            $this->createMock(Produit::class),
            $utilisateurModel
        );

        $controller->utilisateurs();
    }
}
