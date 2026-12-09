<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Csrf;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CsrfTest extends TestCase
{
    public function testTokenIsStableAndValidates(): void
    {
        /** @var array<string, string> $store */
        $store = [];

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static function (string $key, $default = null) use (&$store) {
                return $store[$key] ?? $default;
            }
        );
        $session->method('set')->willReturnCallback(
            static function (string $key, $value) use (&$store, $session): Session {
                $store[$key] = $value;

                return $session;
            }
        );

        $csrf = new Csrf($session);
        $token = $csrf->token();

        $this->assertSame(64, strlen($token));
        $this->assertSame($token, $csrf->token());
        $this->assertTrue($csrf->validate($token));
        $this->assertFalse($csrf->validate('different-token'));
        $this->assertFalse($csrf->validate(null));
        $this->assertFalse($csrf->validate(''));
    }
}
