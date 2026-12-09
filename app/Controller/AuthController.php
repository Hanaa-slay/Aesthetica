<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;

class AuthController
{
    public function __construct(
        private Engine $app,
        private UtilisateurModel $utilisateurs,
        private Session $session
    ) {
    }

    public function loginForm(): void
    {
        $this->app->render('auth/login', ['mode' => 'login']);
    }

    public function login(): void
    {
        $d = $this->app->request()->data;
        $email = trim((string) ($d->email ?? ''));
        $password = (string) ($d->password ?? '');

        $utilisateur = $this->utilisateurs->getByEmail($email);

        if ($utilisateur === null || !password_verify($password, (string) $utilisateur['mot_de_passe'])) {
            $this->app->render('auth/login', [
                'mode' => 'login',
                'error' => 'Identifiants incorrects. Vérifiez votre email et votre mot de passe.',
                'email' => $email,
            ]);
            return;
        }

        $this->session->set('user', ['id' => $utilisateur['id'], 'nom' => $utilisateur['nom'], 'role' => $utilisateur['role']]);
        $returnTo = $this->session->get('return_after_login');
        $this->session->delete('return_after_login');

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
        $this->app->render('auth/login', ['mode' => 'register']);
    }

    public function register(): void
    {
        $d = $this->app->request()->data;
        $nom = trim((string) ($d->nom ?? ''));
        $email = trim((string) ($d->email ?? ''));
        $password = (string) ($d->password ?? '');

        $error = null;
        if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $error = 'Champs invalides (mot de passe : 6 caractères minimum)';
        } elseif ($this->utilisateurs->getByEmail($email) !== null) {
            $error = 'Cet email est déjà utilisé';
        }

        if ($error !== null) {
            $this->app->render('auth/login', [
                'mode' => 'register',
                'error' => $error,
                'nom' => $nom,
                'email' => $email,
            ]);
            return;
        }

        $this->utilisateurs->create($nom, $email, password_hash($password, PASSWORD_DEFAULT));

        $utilisateur = $this->utilisateurs->getByEmail($email);
        if ($utilisateur === null || !password_verify($password, (string) $utilisateur['mot_de_passe'])) {
            $this->app->render('auth/login', [
                'mode' => 'register',
                'error' => 'Une erreur est survenue',
                'nom' => $nom,
                'email' => $email,
            ]);
            return;
        }

        $this->session->set('user', ['id' => $utilisateur['id'], 'nom' => $utilisateur['nom'], 'role' => $utilisateur['role']]);
        $returnTo = $this->session->get('return_after_login');
        $this->session->delete('return_after_login');
        $this->app->redirect($returnTo === '/panier/valider' ? '/panier/valider' : '/produits');
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->app->redirect('/produits');
    }
}
