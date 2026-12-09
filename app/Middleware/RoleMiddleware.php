<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;
use App\Utils\PhpView;

class RoleMiddleware
{
    private const LEVELS = ['client' => 1, 'gestionnaire' => 2, 'admin' => 3];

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

        $role = $user['role'] ?? null;
        $requiredRole = (string) ($params['role'] ?? 'gestionnaire');

        if (
            !is_string($role) ||
            (self::LEVELS[$role] ?? 0) < (self::LEVELS[$requiredRole] ?? PHP_INT_MAX)
        ) {
            $html = PhpView::render($this->app, 'erreurs/403', ['user' => is_array($user) ? $user : null]);
            $this->app->halt(403, $html);
        }
    }
}
