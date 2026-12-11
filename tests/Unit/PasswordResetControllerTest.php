<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PasswordResetController;
use App\Model\PasswordResetModel;
use App\Model\UtilisateurModel;
use App\Utils\Config;
use App\Utils\PasswordResetMailer;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class PasswordResetControllerTest extends TestCase
{
    public function testInvalidRequestEmailIsRejectedWithoutRevealingAccountState(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => (object) ['email' => 'invalid-email']]);
        $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['set'])
            ->getMock();
        $session->expects($this->once())->method('set')->with('_flash', [
            'type' => 'info',
            'message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.',
        ]);

        $resets = $this->createMock(PasswordResetModel::class);
        $resets->expects($this->never())->method('countRequestsSince');
        $resets->expects($this->never())->method('addRequest');
        $users = $this->createMock(UtilisateurModel::class);
        $users->expects($this->never())->method('getByEmail');
        $mailer = $this->createMock(PasswordResetMailer::class);
        $mailer->expects($this->never())->method('sendResetLink');

        $controller = new PasswordResetController(
            $app,
            $session,
            $resets,
            $users,
            $mailer,
            new Config(['app' => ['base_url' => '/']])
        );

        $controller->requestReset();
    }

    public function testRateLimitedRequestsDoNotCreateOrSendAnotherToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => (object) ['email' => 'camille@example.test']]);
        $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['set', 'delete'])
            ->getMock();
        $session->expects($this->once())->method('delete')->with('password_reset_development_link');
        $session->expects($this->once())
            ->method('set')
            ->with('_flash', [
                'type' => 'info',
                'message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.',
            ]);

        $resets = $this->createMock(PasswordResetModel::class);
        $resets->method('countRequestsSince')->willReturn(3);
        $resets->expects($this->never())->method('addRequest');

        $users = $this->createMock(UtilisateurModel::class);
        $users->expects($this->never())->method('getByEmail');
        $mailer = $this->createMock(PasswordResetMailer::class);
        $mailer->expects($this->never())->method('sendResetLink');

        $controller = new PasswordResetController(
            $app,
            $session,
            $resets,
            $users,
            $mailer,
            new Config(['app' => ['base_url' => '/']])
        );
        $controller->requestReset();
    }

    public function testKnownAndUnknownAddressesReceiveTheSameResponse(): void
    {
        foreach ([[true, 'development'], [false, 'development'], [true, 'production']] as [$hasAccount, $environment]) {
            $app = $this->getMockBuilder(Engine::class)
                ->disableOriginalConstructor()
                ->addMethods(['request', 'redirect'])
                ->getMock();
            $app->method('request')->willReturn((object) ['data' => (object) ['email' => 'camille@example.test']]);
            $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

            $session = $this->getMockBuilder(Session::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['set', 'delete'])
                ->getMock();
            $session->expects($this->once())->method('delete')->with('password_reset_development_link');
            $sessionWrites = [];
            $shouldExposeLink = $hasAccount && $environment === 'development';
            $session->expects($this->exactly($shouldExposeLink ? 2 : 1))
                ->method('set')
                ->willReturnCallback(static function (string $key, $value) use (&$sessionWrites, $session) {
                    $sessionWrites[$key] = $value;
                    return $session;
                });

            $resets = $this->createMock(PasswordResetModel::class);
            $resets->method('countRequestsSince')->willReturn(0);
            $resets->expects($this->once())->method('addRequest')->with(
                hash('sha256', 'camille@example.test'),
                $hasAccount ? 7 : null,
                $hasAccount ? $this->isType('string') : null,
                $this->isType('string'),
                $hasAccount ? $this->isType('string') : null
            );

            $users = $this->createMock(UtilisateurModel::class);
            $users->method('getByEmail')->willReturn($hasAccount ? new Collection(['id' => 7]) : null);

            $mailer = $this->createMock(PasswordResetMailer::class);
            if ($hasAccount) {
                $mailer->expects($this->once())->method('sendResetLink')->with(
                    'camille@example.test',
                    $this->stringStartsWith('/reinitialiser-mot-de-passe?token=')
                );
            } else {
                $mailer->expects($this->never())->method('sendResetLink');
            }

            $controller = new PasswordResetController(
                $app,
                $session,
                $resets,
                $users,
                $mailer,
                new Config(['app' => ['base_url' => '/', 'env' => $environment]])
            );
            $controller->requestReset();

            self::assertArrayHasKey('_flash', $sessionWrites);
            self::assertSame($shouldExposeLink, array_key_exists('password_reset_development_link', $sessionWrites));
            if ($shouldExposeLink) {
                self::assertStringStartsWith('/reinitialiser-mot-de-passe?token=', $sessionWrites['password_reset_development_link']);
            }
        }
    }
}
