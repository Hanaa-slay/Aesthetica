<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PanierController;
use App\Model\CatalogueModel;
use App\Model\CommandeModel;
use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class PanierControllerTest extends TestCase
{
    public function testAddRejectsMalformedProductIdWithoutChangingTheCart(): void
    {
        $previousAccept = $_SERVER['HTTP_ACCEPT'] ?? null;
        unset($_SERVER['HTTP_ACCEPT']);

        try {
            $app = $this->getMockBuilder(Engine::class)
                ->disableOriginalConstructor()
                ->addMethods(['request', 'redirect'])
                ->getMock();
            $app->method('request')->willReturn((object) [
                'data' => (object) ['id_produit' => '4abc', 'quantite' => '1'],
            ]);
            $app->expects($this->once())->method('redirect')->with('/panier');

            $catalogue = $this->createMock(CatalogueModel::class);
            $catalogue->expects($this->never())->method('find');
            $session = $this->createMock(Session::class);
            $session->expects($this->once())->method('set')->with('_flash', [
                'type' => 'error',
                'message' => 'Produit indisponible ou quantité invalide.',
            ]);

            $controller = new PanierController(
                $app,
                $catalogue,
                $this->createMock(CommandeModel::class),
                $this->createMock(UtilisateurModel::class),
                $session
            );

            $controller->ajouter();
        } finally {
            if ($previousAccept === null) {
                unset($_SERVER['HTTP_ACCEPT']);
            } else {
                $_SERVER['HTTP_ACCEPT'] = $previousAccept;
            }
        }
    }

    public function testRegularFormSubmissionRedirectsInsteadOfReturningJson(): void
    {
        $previousAccept = $_SERVER['HTTP_ACCEPT'] ?? null;
        unset($_SERVER['HTTP_ACCEPT']);

        try {
            $app = $this->getMockBuilder(Engine::class)
                ->disableOriginalConstructor()
                ->addMethods(['request', 'json', 'redirect'])
                ->getMock();
            $app->method('request')->willReturn((object) [
                'data' => (object) ['ajax' => '1', 'id_produit' => 4, 'quantite' => 1],
            ]);
            $app->expects($this->never())->method('json');
            $app->expects($this->once())->method('redirect')->with('/panier');

            $catalogue = $this->createMock(CatalogueModel::class);
            $catalogue->method('find')->with(4)->willReturn(['stock' => 5]);

            $session = $this->createMock(Session::class);
            $session->method('get')->with('panier', [])->willReturn([]);
            $session->expects($this->once())->method('set')->with('panier', [4 => 1]);

            $controller = new PanierController(
                $app,
                $catalogue,
                $this->createMock(CommandeModel::class),
                $this->createMock(UtilisateurModel::class),
                $session
            );

            $controller->ajouter();
        } finally {
            if ($previousAccept === null) {
                unset($_SERVER['HTTP_ACCEPT']);
            } else {
                $_SERVER['HTTP_ACCEPT'] = $previousAccept;
            }
        }
    }
}
