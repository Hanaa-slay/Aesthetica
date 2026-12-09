<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\CsrfMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CsrfMiddlewareTest extends TestCase
{
    public function testAcceptsPostWithMatchingSessionToken(): void
    {
        $token = str_repeat('a', 64);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'method' => 'POST',
            'data' => (object) ['_csrf' => $token],
        ]);
        $app->expects($this->never())->method('halt');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('get')->with('csrf_token', '')->willReturn($token);

        (new CsrfMiddleware($app, $session))->before([]);
        $this->assertTrue(true);
    }
}
