<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfilController;
use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ProfilControllerTest extends TestCase
{
    public function testPasswordChangeVerifiesOldPasswordHashesNewPasswordAndRegeneratesSession(): void
    {
        $user = ['id' => 11, 'nom' => 'Tojo', 'role' => 'admin'];
        $stored = new Collection([
            'id' => 11,
            'nom' => 'Tojo',
            'role' => 'admin',
            'mot_de_passe' => password_hash('ancien-password', PASSWORD_DEFAULT),
        ]);
        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(static function (string $key) use ($user) {
            return $key === 'user' ? $user : null;
        });
        $session->expects($this->exactly(2))->method('set');
        $session->expects($this->once())->method('regenerate')->with(true);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) [
                'mot_de_passe_actuel' => 'ancien-password',
                'nouveau_mot_de_passe' => 'nouveau-password',
                'confirmation_mot_de_passe' => 'nouveau-password',
            ],
        ]);
        $app->expects($this->once())->method('redirect')->with('/mon-compte');

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->expects($this->exactly(2))->method('getById')->with(11)->willReturn($stored);
        $utilisateurs->expects($this->once())->method('updatePassword')
            ->with(11, $this->callback(static function (string $hash): bool {
                return password_verify('nouveau-password', $hash);
            }));

        $controller = new ProfilController($app, $utilisateurs, $session);
        $controller->updatePassword();
    }

    public function testProfileUpdateUsesSessionIdAndDoesNotAcceptRoleFromRequest(): void
    {
        $user = ['id' => 7, 'nom' => 'Miora', 'role' => 'client', 'email' => 'miora@example.com'];
        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(static function (string $key) use ($user) {
            return $key === 'user' ? $user : null;
        });
        $sessionWrites = [];
        $session->expects($this->exactly(3))->method('set')->willReturnCallback(
            static function (string $key, $value) use (&$sessionWrites, $session) {
                $sessionWrites[$key] = $value;
                return $session;
            }
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) [
                'id' => 999,
                'nom' => ' Miora Rabe ',
                'email' => 'miora@example.com',
                'numero' => ' 0330000003 ',
                'role' => 'admin',
            ],
        ]);
        $app->expects($this->once())->method('redirect')->with('/mon-compte');

        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->expects($this->once())->method('getById')->with(7)->willReturn(
            new Collection(['id' => 7, 'nom' => 'Miora', 'email' => 'miora@example.com', 'role' => 'client', 'email_verified_at' => '2026-12-01'])
        );
        $utilisateurs->expects($this->once())->method('isEmailAvailable')
            ->with('miora@example.com', 7)->willReturn(true);
        $utilisateurs->expects($this->once())->method('updateProfile')
            ->with(7, 'Miora Rabe', 'miora@example.com', '0330000003');

        $controller = new ProfilController($app, $utilisateurs, $session);
        $controller->update();
        $this->assertSame(['id' => 7, 'nom' => 'Miora Rabe', 'role' => 'client', 'email_verified_at' => '2026-12-01'], $sessionWrites['user']);
        $this->assertSame('Vos informations ont été mises à jour.', $sessionWrites['_flash']['message']);
    }
}
