<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use App\Utils\Config;
use App\Utils\EmailVerificationService;
use App\Utils\PhpView;
use flight\Engine;
use flight\Session;

class EmailVerificationController
{
    public function __construct(
        private Engine $app,
        private Session $session,
        private UtilisateurModel $users,
        private EmailVerificationService $verification,
        private Config $config
    ) {
    }

    public function index(): void
    {
        $isDevelopment = $this->config->env() === 'development';
        $link = null;
        if ($isDevelopment) {
            $candidate = $this->session->get('email_verification_development_link');
            if (is_string($candidate)) $link = $candidate;
        }
        $user = $this->session->get('user');
        $email = '';
        if (is_array($user) && isset($user['id'])) {
            $profile = $this->users->getById((int) $user['id']);
            if ($profile !== null) {
                $email = trim((string) ($profile['pending_email'] ?: $profile['email']));
                $needsVerification = !empty($profile['pending_email']) || empty($profile['email_verified_at']);
                if ($link === null && $needsVerification && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $newLink = $this->verification->resend($email);
                    if ($isDevelopment && $newLink !== null) {
                        $link = $newLink;
                        $this->session->set('email_verification_development_link', $newLink);
                    }
                }
            }
        }

        PhpView::render($this->app, 'client/verification_email', [
            'title' => 'Vérification de l’adresse e-mail',
            'currentPath' => '/verification-email',
            'user' => $user,
            'cart' => $this->session->get('panier', []),
            'csrf' => $this->csrfToken(),
            'flashMessage' => flash(null, null, $this->session),
            'developmentLink' => $link,
            'verificationEmail' => $email,
        ]);
    }

    public function resend(): void
    {
        $email = trim((string) ($this->app->request()->data->email ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $link = $this->verification->resend($email);
            if ($link !== null && $this->config->env() === 'development') $this->session->set('email_verification_development_link', $link);
        }
        flash('info', 'Si cette adresse attend une vérification, un lien a été envoyé.', $this->session);
        $this->app->redirect('/verification-email');
    }

    public function verify(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        if ($this->verification->verify($token)) {
            $this->session->delete('email_verification_development_link');
            flash('success', 'Adresse e-mail vérifiée. Vous pouvez maintenant accéder à votre compte.', $this->session);
            $this->app->redirect('/login');
            return;
        }
        $this->session->delete('email_verification_development_link');
        flash('error', 'Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau.', $this->session);
        $this->app->redirect('/verification-email');
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') { $token = bin2hex(random_bytes(32)); $this->session->set('csrf_token', $token); }
        return $token;
    }
}
