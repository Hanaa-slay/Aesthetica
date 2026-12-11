<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use App\Model\AuditLogModel;
use App\Utils\Config;
use App\Utils\EmailVerificationService;
use flight\Engine;
use flight\Session;

class AuthController
{
    public function __construct(
        private Engine $app,
        private UtilisateurModel $utilisateurs,
        private Session $session,
        private ?EmailVerificationService $verification = null,
        private ?Config $config = null,
        private ?AuditLogModel $audit = null
    ) {
    }

    public function loginForm(): void
    {
        $this->renderAuth(['mode' => 'login']);
    }

    public function login(): void
    {
        $d = $this->app->request()->data;
        $emailInput = $d->email ?? null;
        $passwordInput = $d->password ?? null;
        $email = is_string($emailInput) ? trim($emailInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $errors = [];

        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse email invalide.';
        }
        if ($password === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        }

        if ($errors !== []) {
            $this->renderAuth([
                'mode' => 'login',
                'email' => $email,
                'errors' => $errors,
                'error' => 'Email ou mot de passe incorrect',
            ]);
            return;
        }

        $utilisateur = $this->utilisateurs->getByEmail($email);

        if ($utilisateur === null || !password_verify($password, (string) $utilisateur['mot_de_passe'])) {
            $this->audit?->record('auth.login_failed', null, $utilisateur === null ? null : (int) $utilisateur['id'], 'user', $utilisateur === null ? null : (int) $utilisateur['id']);
            $this->renderAuth([
                'mode' => 'login',
                'error' => 'Email ou mot de passe incorrect',
                'email' => $email,
            ]);
            return;
        }

        // Keep the anonymous session cart while replacing the session identifier.
        $this->session->regenerate(true);
        $this->session->set('user', ['id' => $utilisateur['id'], 'nom' => $utilisateur['nom'], 'role' => $utilisateur['role'], 'email_verified_at' => $utilisateur['email_verified_at'] ?? null]);
        if (empty($utilisateur['email_verified_at'])) {
            flash('info', 'Vérifiez votre adresse e-mail pour accéder aux fonctions de votre compte.', $this->session);
            $this->app->redirect('/verification-email');
            return;
        }
        $returnTo = $this->session->get('return_after_login');
        $this->session->delete('return_after_login');
        flash('success', 'Connexion réussie.', $this->session);

        if ($utilisateur['role'] === 'client') {
            $this->app->redirect($returnTo === '/panier/valider' ? '/panier/valider' : '/produits');
        } else if ($utilisateur['role'] === 'gestionnaire') {
            $this->app->redirect('/gestion/dashboard');
        } else {
            $this->app->redirect('/gestion/dashboard');
        }
    }

    public function registerForm(): void
    {
        $this->renderAuth(['mode' => 'register']);
    }

    public function register(): void
    {
        $d = $this->app->request()->data;
        $nomInput = $d->nom ?? null;
        $emailInput = $d->email ?? null;
        $passwordInput = $d->password ?? null;
        $confirmationInput = $d->password_confirmation ?? null;
        $numeroInput = $d->numero ?? null;
        $nom = is_string($nomInput) ? trim($nomInput) : '';
        $email = is_string($emailInput) ? trim($emailInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $confirmation = is_string($confirmationInput) ? $confirmationInput : '';
        $numero = is_string($numeroInput) ? trim($numeroInput) : '';

        $errors = [];
        if (strlen($nom) < 2) $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        if (strlen($nom) > 100) $errors['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Adresse email invalide.';
        if (strlen($password) < 6) $errors['password'] = 'Le mot de passe doit contenir au moins 6 caractères.';
        if ($password !== $confirmation) $errors['password_confirmation'] = 'La confirmation ne correspond pas.';
        if (strlen($numero) > 30) $errors['numero'] = 'Le numéro ne peut pas dépasser 30 caractères.';
        if ($errors === [] && !$this->utilisateurs->isEmailAvailable($email)) {
            $errors['email'] = 'Cette adresse email est déjà utilisée.';
        }

        if ($errors !== []) {
            $this->renderAuth([
                'mode' => 'register',
                'errors' => $errors,
                'nom' => $nom, 'email' => $email, 'numero' => $numero,
            ]);
            return;
        }

        $this->utilisateurs->create($nom, $email, password_hash($password, PASSWORD_DEFAULT), 'client', $numero !== '' ? $numero : null);

        $utilisateur = $this->utilisateurs->getByEmail($email);
        if ($utilisateur === null || !password_verify($password, (string) $utilisateur['mot_de_passe'])) {
            $this->renderAuth([
                'mode' => 'register',
                'error' => 'Une erreur est survenue',
                'nom' => $nom,
                'email' => $email,
            ]);
            return;
        }

        $link = $this->verification?->sendRegistrationLink((int) $utilisateur['id'], $email);
        if ($link !== null && $this->config?->env() === 'development') $this->session->set('email_verification_development_link', $link);
        flash('success', 'Compte créé. Consultez votre e-mail pour vérifier votre adresse avant de vous connecter.', $this->session);
        $this->app->redirect('/verification-email');
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->session->regenerate(true);
        flash('info', 'Vous êtes déconnecté.', $this->session);
        $this->app->redirect('/produits');
    }

    /** @param array<string, mixed> $data */
    private function renderAuth(array $data): void
    {
        $data['csrf'] = $this->csrfToken();
        $data['flashMessage'] = flash(null, null, $this->session);
        $this->app->render('auth/login', $data);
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
