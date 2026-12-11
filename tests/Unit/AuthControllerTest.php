<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testLoginRejectsMalformedEmailAndEmptyPasswordBeforeLookingUpUser(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) ['email' => 'bad-email', 'password' => ''],
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('auth/login', $this->callback(static function (array $data): bool {
                return $data['mode'] === 'login'
                    && isset($data['errors']['email'], $data['errors']['password']);
            }));

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->expects($this->never())->method('getByEmail');

        $controller = new AuthController(
            $app,
            $utilisateurs,
            $this->createMock(Session::class)
        );

        $controller->login();
    }

    public function testRegisterFormRendersLoginTemplateInRegisterMode(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('auth/login', $this->callback(static function (array $data): bool {
                return $data['mode'] === 'register'
                    && isset($data['csrf'])
                    && strlen($data['csrf']) === 64;
            }));

        $controller = new AuthController(
            $app,
            $this->createMock(UtilisateurModel::class),
            $this->createMock(Session::class)
        );

        $controller->registerForm();
    }

    public function testInvalidRegistrationRendersLoginTemplateWithFormValues(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) [
                'nom' => 'Camille Laurent',
                'email' => 'camille@example.fr',
                'password' => '123',
            ],
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('auth/login', $this->callback(static function (array $data): bool {
                return $data['mode'] === 'register'
                    && $data['nom'] === 'Camille Laurent'
                    && $data['email'] === 'camille@example.fr'
                    && isset($data['errors']['password'])
                    && isset($data['errors']['password_confirmation'])
                    && isset($data['csrf']);
            }));

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->expects($this->never())->method('getByEmail');

        $controller = new AuthController(
            $app,
            $utilisateurs,
            $this->createMock(Session::class)
        );

        $controller->register();
    }
}
