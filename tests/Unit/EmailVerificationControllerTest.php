<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\EmailVerificationController;
use App\Model\UtilisateurModel;
use App\Utils\Config;
use App\Utils\EmailVerificationService;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class EmailVerificationControllerTest extends TestCase
{
    public function testDevelopmentPageResendsAndShowsDirectLinkForUnverifiedSignedInUser(): void
    {
        $url = '/verifier-email?token=development-token';
        $session = $this->session(['id' => 7, 'nom' => 'Camille', 'role' => 'client', 'email_verified_at' => null]);
        $users = $this->createMock(UtilisateurModel::class);
        $users->expects($this->once())->method('getById')->with(7)->willReturn(new Collection([
            'id' => 7,
            'email' => 'camille@example.test',
            'pending_email' => null,
            'email_verified_at' => null,
        ]));
        $verification = $this->createMock(EmailVerificationService::class);
        $verification->expects($this->once())->method('resend')->with('camille@example.test')->willReturn($url);

        $app = new Engine();
        $controller = new EmailVerificationController(
            $app,
            $session,
            $users,
            $verification,
            new Config(['app' => ['env' => 'development']])
        );
        $controller->index();

        $html = $app->response()->getBody();
        $this->assertStringContainsString('Lien de développement', $html);
        $this->assertStringContainsString($url, $html);
    }

    public function testProductionPageDoesNotExposeTheVerificationUrl(): void
    {
        $url = '/verifier-email?token=production-token';
        $session = $this->session(['id' => 8, 'nom' => 'Alex', 'role' => 'client', 'email_verified_at' => null]);
        $users = $this->createMock(UtilisateurModel::class);
        $users->method('getById')->willReturn(new Collection([
            'id' => 8,
            'email' => 'alex@example.test',
            'pending_email' => null,
            'email_verified_at' => null,
        ]));
        $verification = $this->createMock(EmailVerificationService::class);
        $verification->expects($this->once())->method('resend')->with('alex@example.test')->willReturn($url);

        $app = new Engine();
        $controller = new EmailVerificationController(
            $app,
            $session,
            $users,
            $verification,
            new Config(['app' => ['env' => 'production']])
        );
        $controller->index();

        $html = $app->response()->getBody();
        $this->assertStringNotContainsString($url, $html);
        $this->assertStringNotContainsString('Lien de développement', $html);
    }

    public function testDevelopmentLinkRemainsVisibleAcrossPageRefreshes(): void
    {
        $url = '/verifier-email?token=kept-development-token';
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) use ($url) {
            if ($key === 'user') return ['id' => 7, 'nom' => 'Camille', 'role' => 'client'];
            if ($key === 'panier') return [];
            if ($key === 'csrf_token') return 'csrf-token';
            if ($key === 'email_verification_development_link') return $url;
            return null;
        });
        $deletedKeys = [];
        $session->method('delete')->willReturnCallback(static function (string $key) use (&$deletedKeys, $session) {
            $deletedKeys[] = $key;
            return $session;
        });
        $users = $this->createMock(UtilisateurModel::class);
        $users->method('getById')->willReturn(new Collection([
            'id' => 7,
            'email' => 'camille@example.test',
            'pending_email' => null,
            'email_verified_at' => null,
        ]));
        $verification = $this->createMock(EmailVerificationService::class);
        $verification->expects($this->never())->method('resend');
        $app = new Engine();

        (new EmailVerificationController(
            $app,
            $session,
            $users,
            $verification,
            new Config(['app' => ['env' => 'development']])
        ))->index();

        self::assertStringContainsString($url, $app->response()->getBody());
        self::assertNotContains('email_verification_development_link', $deletedKeys);
    }

    /** @param array<string,mixed> $user */
    private function session(array $user): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) use ($user) {
            if ($key === 'user') return $user;
            if ($key === 'panier') return [];
            if ($key === 'csrf_token') return 'csrf-token';
            return null;
        });
        $session->method('delete')->willReturnSelf();
        return $session;
    }
}
