<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Produit;
use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;

/**
 * Backoffice pages shared by administrators and managers.
 */
class BackofficeController
{
    public function __construct(
        private Engine $app,
        private Session $session,
        private Produit $produits,
        private UtilisateurModel $utilisateurs
    ) {
    }

    public function dashboard(): void
    {
        $this->app->render('backoffice/dashboard', [
            'user' => $this->currentUser(),
            'active_nav' => 'dashboard',
        ]);
    }

    public function produits(): void
    {
        $produits = $this->produits->getAllWithDetails();

        $this->app->render('backoffice/produits', [
            'user' => $this->currentUser(),
            'active_nav' => 'produits',
            'produits' => $produits,
            'total' => count($produits),
        ]);
    }

    public function utilisateurs(): void
    {
        $utilisateurs = $this->utilisateurs->getAll();

        $this->app->render('backoffice/utilisateurs', [
            'user' => $this->currentUser(),
            'active_nav' => 'utilisateurs',
            'utilisateurs' => $utilisateurs,
            'total' => count($utilisateurs),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentUser(): ?array
    {
        $user = $this->session->get('user');

        if (!is_array($user)) {
            return null;
        }

        /** @var array<string, mixed> $user */
        return $user;
    }
}
