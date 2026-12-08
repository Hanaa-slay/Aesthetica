<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Controller\HomeController;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersWelcomeViaEngine(): void
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/produits');

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        $controller = new HomeController($app, $config, $this->createMock(Session::class));
        $controller->index();
    }

    public function testProduitsPagePassesSessionUserToTemplate(): void
    {
        $user = ['id' => 4, 'nom' => 'Camille', 'role' => 'client'];
        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('get')->with('user')->willReturn($user);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('produits/liste', ['user' => $user]);

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        $controller = new HomeController($app, $config, $session);
        $controller->produitsPage();
    }
}
