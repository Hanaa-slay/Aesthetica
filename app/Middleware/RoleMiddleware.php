<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RoleMiddleware
{
    private const DEFAULT_ALLOWED_ROLES = ['admin', 'gestionnaire'];

    public function __construct(
        private Engine $app,
        private Session $session
    ) {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $user = $this->session->get('user');

        if (!is_array($user)) {
            $this->app->redirect('/login');
            exit;
        }

        $allowedRoles = $params['roles'] ?? self::DEFAULT_ALLOWED_ROLES;
        $role = $user['role'] ?? null;

        if (
            !is_array($allowedRoles) ||
            !is_string($role) ||
            !in_array($role, $allowedRoles, true)
        ) {
            $this->app->halt(403, 'Accès interdit');
        }
    }
}
