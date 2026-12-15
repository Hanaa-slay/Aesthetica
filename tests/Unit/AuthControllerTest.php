<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\UtilisateurModel;
use flight\util\Collection;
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

    public function testPasswordCreatedForAccountCanBeUsedOnSubsequentLogin(): void
    {
        $form = (object) ['data' => (object) [
            'nom' => 'Camille Laurent',
            'email' => 'camille@example.test',
            'password' => 'skincare123',
            'password_confirmation' => 'skincare123',
            'numero' => '',
        ]];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturnCallback(static function () use (&$form) {
            return $form;
        });
        $app->expects($this->exactly(2))
            ->method('redirect')
            ->willReturnCallback(static function (string $path): void {
                static $paths = ['/login', '/produits'];
                TestCase::assertSame(array_shift($paths), $path);
            });

        $userRow = null;
        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->method('isEmailAvailable')->willReturn(true);
        $utilisateurs->expects($this->once())
            ->method('create')
            ->willReturnCallback(static function (string $nom, string $email, string $hash) use (&$userRow): void {
                $userRow = [
                    'id' => 17,
                    'nom' => $nom,
                    'email' => $email,
                    'mot_de_passe' => $hash,
                    'role' => 'client',
                    'email_verified_at' => date('Y-m-d H:i:s'),
                ];
            });
        $utilisateurs->method('getByEmail')->willReturnCallback(static function () use (&$userRow) {
            return $userRow === null ? null : new Collection($userRow);
        });

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete', 'regenerate'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) {
            return $key === 'csrf_token' ? 'csrf-token' : null;
        });
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();
        $session->expects($this->once())->method('regenerate')->with(true);

        $controller = new AuthController($app, $utilisateurs, $session);
        $controller->register();

        self::assertIsArray($userRow);
        self::assertTrue(password_verify('skincare123', $userRow['mot_de_passe']));
        $form = (object) ['data' => (object) [
            'email' => 'camille@example.test',
            'password' => 'skincare123',
        ]];
        $controller->login();
    }

    public function testUnverifiedLegacyClientCanReturnToCheckoutAfterLogin(): void
    {
        $hash = password_hash('skincare123', PASSWORD_DEFAULT);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => (object) [
            'email' => 'camille@example.test',
            'password' => 'skincare123',
        ]]);
        $app->expects($this->once())->method('redirect')->with('/panier/valider');

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->method('getByEmail')->willReturn(new Collection([
            'id' => 23,
            'nom' => 'Camille Laurent',
            'email' => 'camille@example.test',
            'mot_de_passe' => $hash,
            'role' => 'client',
            'email_verified_at' => null,
        ]));
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete', 'regenerate'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) {
            return $key === 'return_after_login' ? '/panier/valider' : null;
        });
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();
        $session->expects($this->once())->method('regenerate')->with(true);

        (new AuthController($app, $utilisateurs, $session))->login();
    }
}
