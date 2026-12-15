<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\PasswordResetModel;
use App\Model\UtilisateurModel;
use App\Utils\Config;
use App\Utils\PasswordResetMailer;
use App\Utils\PhpView;
use flight\Engine;
use flight\Session;

class PasswordResetController
{
    private const REQUEST_LIMIT = 3;
    private const REQUEST_WINDOW_SECONDS = 3600;
    private const TOKEN_TTL_SECONDS = 3600;

    public function __construct(
        private Engine $app,
        private Session $session,
        private PasswordResetModel $resets,
        private UtilisateurModel $utilisateurs,
        private PasswordResetMailer $mailer,
        private Config $config
    ) {
    }

    public function requestForm(): void
    {
        $resetLink = $this->session->get('password_reset_development_link');
        $this->session->delete('password_reset_development_link');
        $this->renderRequestForm(
            $this->config->env() === 'development' && is_string($resetLink) ? $resetLink : null
        );
    }

    public function requestReset(): void
    {
        $emailInput = $this->app->request()->data->email ?? null;
        $email = is_string($emailInput) ? trim($emailInput) : '';
        if (strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $now = time();
            $requestedAt = date('Y-m-d H:i:s', $now);
            $emailHash = hash('sha256', strtolower($email));
            $cutoff = date('Y-m-d H:i:s', $now - self::REQUEST_WINDOW_SECONDS);

            if ($this->resets->countRequestsSince($emailHash, $cutoff) < self::REQUEST_LIMIT) {
                $user = $this->utilisateurs->getByEmail($email);
                $token = $user === null ? null : rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
                $expiresAt = $token === null
                    ? null
                    : date('Y-m-d H:i:s', $now + self::TOKEN_TTL_SECONDS);

                $this->resets->addRequest(
                    $emailHash,
                    $user === null ? null : (int) $user['id'],
                    $token === null ? null : hash('sha256', $token),
                    $requestedAt,
                    $expiresAt
                );

                if ($user !== null && $token !== null) {
                    $url = $this->config->baseUrl() . 'reinitialiser-mot-de-passe?token=' . rawurlencode($token);
                    $this->mailer->sendResetLink($email, $url);
                    if ($this->config->env() === 'development') {
                        flash('info', 'Lien de réinitialisation généré pour ce compte.', $this->session);
                        $this->renderRequestForm($url);
                        return;
                    }
                }
            }
        }

        // Same response for unknown addresses, invalid input, and rate limited requests.
        flash('info', 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.', $this->session);
        $this->app->redirect('/mot-de-passe-oublie');
    }

    public function resetForm(): void
    {
        $tokenInput = $this->app->request()->query->token ?? null;
        $token = is_string($tokenInput) ? $tokenInput : '';
        $this->renderResetForm($token, $this->tokenIsValid($token));
    }

    private function renderRequestForm(?string $developmentResetLink = null): void
    {
        PhpView::render($this->app, 'auth/password_reset_request', [
            'baseUrl' => $this->config->baseUrl(),
            'csrf' => $this->csrfToken(),
            'title' => 'Mot de passe oublié',
            'currentPath' => '/mot-de-passe-oublie',
            'user' => null,
            'cart' => [],
            'developmentResetLink' => $developmentResetLink,
            'flashMessage' => flash(null, null, $this->session),
        ]);
    }

    public function resetPassword(): void
    {
        $data = $this->app->request()->data;
        $tokenInput = $data->token ?? null;
        $token = is_string($tokenInput) ? $tokenInput : '';
        if (!$this->tokenIsValid($token)) {
            $this->renderResetForm($token, false, 'Ce lien est invalide, expiré ou déjà utilisé.');
            return;
        }

        $passwordInput = $data->password ?? null;
        $confirmationInput = $data->password_confirmation ?? null;
        $password = is_string($passwordInput) ? $passwordInput : '';
        $confirmation = is_string($confirmationInput) ? $confirmationInput : '';
        $errors = [];
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'La confirmation ne correspond pas.';
        }
        if ($errors !== []) {
            $this->renderResetForm($token, true, null, $errors);
            return;
        }

        $consumed = $this->resets->consumeTokenAndUpdatePassword(
            hash('sha256', $token),
            password_hash($password, PASSWORD_DEFAULT),
            date('Y-m-d H:i:s')
        );
        if (!$consumed) {
            $this->renderResetForm($token, false, 'Ce lien est invalide, expiré ou déjà utilisé.');
            return;
        }

        flash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.', $this->session);
        $this->app->redirect('/login');
    }

    /** @param array<string, string> $errors */
    private function renderResetForm(string $token, bool $valid, ?string $error = null, array $errors = []): void
    {
        PhpView::render($this->app, 'auth/password_reset', [
            'baseUrl' => $this->config->baseUrl(),
            'csrf' => $this->csrfToken(),
            'title' => 'Réinitialiser le mot de passe',
            'currentPath' => '/reinitialiser-mot-de-passe',
            'user' => null,
            'cart' => [],
            'token' => $token,
            'valid' => $valid,
            'error' => $error,
            'errors' => $errors,
        ]);
    }

    private function tokenIsValid(string $token): bool
    {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return false;
        }

        return $this->resets->isTokenValid(hash('sha256', $token), date('Y-m-d H:i:s'));
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }
}
