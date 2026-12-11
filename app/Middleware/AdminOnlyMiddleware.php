<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AdminOnlyMiddleware
{
    public function __construct(private Engine $app, private Session $session) {}
    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        $user = $this->session->get('user');
        if (!is_array($user) || ($user['role'] ?? null) !== 'admin') { $this->app->halt(403, 'Accès réservé à l’administrateur.'); exit; }
    }
}
