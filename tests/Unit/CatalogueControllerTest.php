<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CatalogueController;
use App\Model\CatalogueModel;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CatalogueControllerTest extends TestCase
{
    public function testRootActionRedirectsToProductCatalogue(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
        $app->expects($this->once())->method('redirect')->with('/produits');

        $controller = new CatalogueController(
            $app,
            $this->createMock(CatalogueModel::class),
            $this->createMock(Session::class)
        );

        $controller->redirigerVersProduits();
    }
}
