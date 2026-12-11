<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use App\Utils\PhpView;
use App\Utils\Config;
use App\Utils\EmailVerificationService;
use flight\Engine;
use flight\Session;

class ProfilController
{
    public function __construct(
        private Engine $app,
        private UtilisateurModel $utilisateurs,
        private Session $session,
        private ?EmailVerificationService $verification = null,
        private ?Config $config = null
    ) {
    }

    public function index(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        $this->renderProfile($user, [], []);
    }

    public function update(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data;
        $nomInput = $data->nom ?? null;
        $emailInput = $data->email ?? null;
        $numeroInput = $data->numero ?? null;
        $nom = is_string($nomInput) ? trim($nomInput) : '';
        $email = is_string($emailInput) ? trim($emailInput) : '';
        $numero = is_string($numeroInput) ? trim($numeroInput) : '';
        $values = [
            'nom' => $nom,
            'email' => $email,
            'numero' => $numero,
        ];
        $errors = validate($values, [
            'nom' => 'required|min:2',
            'email' => 'required|email',
        ]);
        if ($values['numero'] !== '' && strlen($values['numero']) > 30) {
            $errors['numero'] = 'Le numéro ne peut pas dépasser 30 caractères.';
        }
        if (strlen($values['nom']) > 100) {
            $errors['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
        }
        if (strlen($values['email']) > 254) {
            $errors['email'] = 'L’adresse email ne peut pas dépasser 254 caractères.';
        }

        $id = (int) $user['id'];
        if (!isset($errors['email']) && !$this->utilisateurs->isEmailAvailable($values['email'], $id)) {
            $errors['email'] = 'Cette adresse email est déjà utilisée.';
        }

        if ($errors !== []) {
            $this->renderProfile($user, $values, $errors);
            return;
        }

        $oldEmail = (string) ($user['email'] ?? '');
        if (strtolower($oldEmail) !== strtolower($values['email'])) {
            $link = $this->verification?->requestEmailChange($id, $values['email']);
            if ($link === null) {
                $errors['email'] = 'Impossible d’envoyer le lien maintenant. Réessayez dans une heure.';
                $this->renderProfile($user, $values, $errors);
                return;
            }
            if ($this->config?->env() === 'development') $this->session->set('email_verification_development_link', $link);
        }
        $this->utilisateurs->updateProfile(
            $id,
            $values['nom'],
            $oldEmail,
            $values['numero'] !== '' ? $values['numero'] : null
        );
        $this->session->set('user', [
            'id' => $id,
            'nom' => $values['nom'],
            'role' => $user['role'],
            'email_verified_at' => $user['email_verified_at'] ?? null,
        ]);
        flash('success', 'Vos informations ont été mises à jour.', $this->session);
        $this->app->redirect('/mon-compte');
    }

    public function updatePassword(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        $storedUser = $this->utilisateurs->getById((int) $user['id']);
        if ($storedUser === null) {
            $this->session->clear();
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $currentPasswordInput = $data->mot_de_passe_actuel ?? null;
        $newPasswordInput = $data->nouveau_mot_de_passe ?? null;
        $confirmationInput = $data->confirmation_mot_de_passe ?? null;
        $currentPassword = is_string($currentPasswordInput) ? $currentPasswordInput : '';
        $newPassword = is_string($newPasswordInput) ? $newPasswordInput : '';
        $confirmation = is_string($confirmationInput) ? $confirmationInput : '';
        $errors = [];

        if (!password_verify($currentPassword, (string) $storedUser['mot_de_passe'])) {
            $errors['mot_de_passe_actuel'] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($newPassword) < 6) {
            $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        }
        if ($newPassword !== $confirmation) {
            $errors['confirmation_mot_de_passe'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }

        if ($errors !== []) {
            $this->renderProfile($user, [], $errors);
            return;
        }

        $id = (int) $user['id'];
        $this->utilisateurs->updatePassword($id, password_hash($newPassword, PASSWORD_DEFAULT));
        $this->session->regenerate(true);
        flash('success', 'Votre mot de passe a été modifié.', $this->session);
        $this->app->redirect('/mon-compte');
    }

    /** @param array<string, string> $values
     *  @param array<string, string> $errors
     *  @param array<string, mixed> $user
     */
    private function renderProfile(array $user, array $values, array $errors): void
    {
        $profile = $this->utilisateurs->getById((int) $user['id']);
        if ($profile === null) {
            $this->session->clear();
            $this->app->redirect('/login');
            return;
        }

        $developmentLink = null;
        if ($this->config?->env() === 'development') {
            $candidateLink = $this->session->get('email_verification_development_link');
            if (is_string($candidateLink)) $developmentLink = $candidateLink;
        }
        $this->session->delete('email_verification_development_link');

        PhpView::render($this->app, 'client/profil', [
            'user' => $user,
            'currentPath' => '/mon-compte',
            'title' => 'Mon profil',
            'cart' => $this->session->get('panier', []),
            'csrf' => $this->csrfToken(),
            'flashMessage' => flash(null, null, $this->session),
            'profile' => $profile,
            'values' => $values,
            'errors' => $errors,
            'developmentLink' => $developmentLink,
        ]);
    }

    /** @return array<string, mixed>|null */
    private function currentUser(): ?array
    {
        $user = $this->session->get('user');
        if (!is_array($user) || !isset($user['id'])) {
            $this->app->redirect('/login');
            return null;
        }

        $storedUser = $this->utilisateurs->getById((int) $user['id']);
        if ($storedUser === null) {
            $this->session->clear();
            $this->app->redirect('/login');
            return null;
        }

        $freshUser = [
            'id' => (int) $storedUser['id'],
            'nom' => (string) $storedUser['nom'],
            'role' => (string) $storedUser['role'],
            'email_verified_at' => $storedUser['email_verified_at'] ?? null,
            'email' => (string) $storedUser['email'],
        ];
        $this->session->set('user', $freshUser);
        return $freshUser;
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
