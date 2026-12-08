<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class CsrfMiddleware
{
    public function __construct(private Engine $app, private Session $session) {}

    /** @param array<string, mixed> $params */
    public function before(array $params): void
    {
        if (strtoupper((string) $this->app->request()->method) !== 'POST') return;
        $data = $this->app->request()->data;
        $provided = (string) ($data->_csrf ?? '');
        $expected = (string) $this->sessionToken();
        if ($provided === '' || $expected === '' || !hash_equals($expected, $provided)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page puis réessayez.');
        }
    }

    private function sessionToken(): string
    {
        // Session is injected by Flight's session service via Engine mapping.
        return (string) $this->session->get('csrf_token', '');
    }
}
