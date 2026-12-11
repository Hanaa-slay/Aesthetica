<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class EmailVerifiedMiddleware
{
    public function __construct(private Engine $app, private Session $session) {}
    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) return;
        if (empty($user['email_verified_at'])) { $this->app->redirect('/verification-email'); exit; }
    }
}
