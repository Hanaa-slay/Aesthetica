<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    public function __construct(private Engine $app, private Session $session, private UtilisateurModel $utilisateurs) {}

    /** @param array<string, mixed> $params */
    public function before(array $params): void
    {
        $user = $this->session->get('user');
        if (!is_array($user) || !isset($user['id'])) {
            $this->app->redirect('/login');
            exit;
        }
        $fresh = $this->utilisateurs->getById((int) $user['id']);
        if ($fresh === null) {
            $this->session->clear();
            $this->app->redirect('/login');
            exit;
        }
        $this->session->set('user', ['id' => $fresh['id'], 'nom' => $fresh['nom'], 'role' => $fresh['role'], 'email_verified_at' => $fresh['email_verified_at'] ?? null]);
    }
}
