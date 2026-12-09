<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Categories;
use App\Model\Produit;
use App\Model\UtilisateurModel;
use App\Utils\Csrf;
use App\Utils\ProduitImageUploader;
use flight\Engine;
use flight\net\UploadedFile;
use flight\Session;
use InvalidArgumentException;
use Throwable;

/**
 * Backoffice pages shared by administrators and managers.
 */
class BackofficeController
{
    public function __construct(
        private Engine $app,
        private Session $session,
        private Produit $produits,
        private Categories $categories,
        private UtilisateurModel $utilisateurs,
        private Csrf $csrf,
        private ProduitImageUploader $images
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
            'flash' => $this->pullFlash(),
        ]);
    }

    public function produitNouveau(): void
    {
        $this->renderForm('create', $this->emptyForm());
    }

    public function produitCreer(): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf();
            return;
        }

        $form = $this->formFromRequest();
        $errors = $this->validateForm($form, true);

        $imagePath = null;
        if ($errors === []) {
            $image = $this->uploadedImage();
            if ($image !== null) {
                try {
                    $imagePath = $this->images->store($image);
                } catch (InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        if ($errors !== []) {
            $this->renderForm('create', $form, 0, $errors);
            return;
        }

        /** @var int $prix */
        $prix = (int) $form['prix'];
        $form['image_path'] = $imagePath;

        try {
            $this->produits->create($form, $prix);
        } catch (Throwable $e) {
            $this->images->delete($imagePath);
            throw $e;
        }

        $this->flash('success', 'Le produit a été créé.');
        $this->app->redirect('/gestion/produits');
    }

    public function produitModifier(string $id): void
    {
        $produit = $this->produits->getById((int) $id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable');
            return;
        }

        $this->renderForm('edit', [
            'nom' => (string) $produit['nom'],
            'description' => $produit['description'] !== null ? (string) $produit['description'] : '',
            'id_categorie' => (int) $produit['id_categorie'],
            'prix' => $this->produits->getPrixActuel((int) $produit['id']),
            'stock_alerte' => (int) $produit['stock_alerte'],
            'actif' => (int) $produit['actif'],
            'image_path' => $produit['image_path'] !== null ? (string) $produit['image_path'] : null,
        ], (int) $produit['id']);
    }

    public function produitMettreAJour(string $id): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf();
            return;
        }

        $produit = $this->produits->getById((int) $id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable');
            return;
        }

        $currentImage = $produit['image_path'] !== null ? (string) $produit['image_path'] : null;
        $form = $this->formFromRequest($currentImage);
        $errors = $this->validateForm($form, false);

        $newImagePath = null;
        if ($errors === []) {
            $image = $this->uploadedImage();
            if ($image !== null) {
                try {
                    $newImagePath = $this->images->store($image);
                } catch (InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        if ($errors !== []) {
            $this->renderForm('edit', $form, (int) $produit['id'], $errors);
            return;
        }

        try {
            $form['image_path'] = $newImagePath !== null ? $newImagePath : $currentImage;
            $prix = $form['prix'] === null ? null : (int) $form['prix'];
            $this->produits->update((int) $produit['id'], $form, $prix);
        } catch (Throwable $e) {
            $this->images->delete($newImagePath);
            throw $e;
        }

        if ($newImagePath !== null) {
            $this->images->delete($currentImage);
        }

        $this->flash('success', 'Le produit a été mis à jour.');
        $this->app->redirect('/gestion/produits');
    }

    public function produitSupprimer(string $id): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf();
            return;
        }

        $produit = $this->produits->getById((int) $id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable');
            return;
        }

        $produitId = (int) $produit['id'];

        if ($this->produits->hasDependencies($produitId)) {
            $this->produits->setActif($produitId, false);
            $this->flash('info', 'Ce produit est lié à des commandes ou des mouvements de stock : il a été désactivé.');
        } else {
            $imagePath = $produit['image_path'] !== null ? (string) $produit['image_path'] : null;
            $this->produits->delete($produitId);
            $this->images->delete($imagePath);
            $this->flash('success', 'Le produit a été supprimé.');
        }

        $this->app->redirect('/gestion/produits');
    }

    public function produitReactiver(string $id): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf();
            return;
        }

        $produit = $this->produits->getById((int) $id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable');
            return;
        }

        $this->produits->setActif((int) $produit['id'], true);
        $this->flash('success', 'Le produit a été réactivé.');
        $this->app->redirect('/gestion/produits');
    }

    public function utilisateurs(): void
    {
        $utilisateurs = $this->utilisateurs->getAll();

        $this->app->render('backoffice/utilisateurs', [
            'user' => $this->currentUser(),
            'active_nav' => 'utilisateurs',
            'utilisateurs' => $utilisateurs,
            'total' => count($utilisateurs),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function utilisateurChangerRole(string $id): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf('/gestion/utilisateurs');
            return;
        }

        $user = $this->currentUser();

        if ($user === null || ($user['role'] ?? null) !== 'admin') {
            $this->flash('error', 'Seul un administrateur peut modifier les rôles.');
            $this->app->redirect('/gestion/utilisateurs');
            return;
        }

        $role = (string) ($this->app->request()->data->role ?? '');

        if (!in_array($role, UtilisateurModel::ROLES, true)) {
            $this->flash('error', 'Rôle invalide.');
            $this->app->redirect('/gestion/utilisateurs');
            return;
        }

        $utilisateur = $this->utilisateurs->getById((int) $id);
        if ($utilisateur === null) {
            $this->app->halt(404, 'Utilisateur introuvable');
            return;
        }

        if ((int) $utilisateur['id'] === (int) ($user['id'] ?? 0)) {
            $this->flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            $this->app->redirect('/gestion/utilisateurs');
            return;
        }

        $this->utilisateurs->updateRole((int) $utilisateur['id'], $role);
        $this->flash('success', 'Le rôle de ' . (string) $utilisateur['nom'] . ' a été mis à jour.');
        $this->app->redirect('/gestion/utilisateurs');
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

    /**
     * @return array<string, mixed>
     */
    private function emptyForm(): array
    {
        return [
            'nom' => '',
            'description' => '',
            'id_categorie' => 0,
            'prix' => null,
            'stock_alerte' => 5,
            'actif' => 1,
            'image_path' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formFromRequest(?string $imagePath = null): array
    {
        $d = $this->app->request()->data;
        $prix = trim((string) ($d->prix ?? ''));

        return [
            'nom' => trim((string) ($d->nom ?? '')),
            'description' => trim((string) ($d->description ?? '')),
            'id_categorie' => (int) ($d->id_categorie ?? 0),
            'prix' => $prix === '' ? null : (int) $prix,
            'stock_alerte' => (int) ($d->stock_alerte ?? 5),
            'actif' => ((string) ($d->actif ?? '0')) === '1' ? 1 : 0,
            'image_path' => $imagePath,
        ];
    }

    /**
     * @param array<string, mixed> $form
     * @return array<int, string>
     */
    private function validateForm(array $form, bool $isCreate): array
    {
        $errors = [];

        if ($form['nom'] === '') {
            $errors[] = 'Le nom du produit est obligatoire.';
        }

        if ($form['id_categorie'] <= 0) {
            $errors[] = 'Choisissez une catégorie.';
        } elseif ($this->categories->getById((int) $form['id_categorie']) === null) {
            $errors[] = 'La catégorie sélectionnée n’existe pas.';
        }

        if ($form['stock_alerte'] < 0) {
            $errors[] = 'Le seuil d’alerte doit être un nombre positif.';
        }

        if ($isCreate && $form['prix'] === null) {
            $errors[] = 'Le prix initial est obligatoire.';
        }

        if ($form['prix'] !== null && $form['prix'] <= 0) {
            $errors[] = 'Le prix doit être supérieur à zéro.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $form
     * @param array<int, string>   $errors
     */
    private function renderForm(string $mode, array $form, int $produitId = 0, array $errors = []): void
    {
        $this->app->render('backoffice/produit_form', [
            'user' => $this->currentUser(),
            'active_nav' => 'produits',
            'mode' => $mode,
            'produit_id' => $produitId,
            'form' => $form,
            'categories' => $this->categories->getAll(),
            'errors' => $errors,
        ]);
    }

    private function uploadedImage(): ?UploadedFile
    {
        $files = $this->app->request()->getUploadedFiles();
        $image = $files['image'] ?? null;

        if (!$image instanceof UploadedFile || $image->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $image;
    }

    private function csrfIsValid(): bool
    {
        $token = $this->app->request()->data->csrf_token ?? null;

        return $this->csrf->validate(is_string($token) ? $token : null);
    }

    private function rejectCsrf(string $redirect = '/gestion/produits'): void
    {
        $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
        $this->app->redirect($redirect);
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
    }

    /**
     * @return array<string, string>|null
     */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get('flash');

        if (!is_array($flash)) {
            return null;
        }

        $this->session->delete('flash');

        $type = isset($flash['type']) && is_string($flash['type']) ? $flash['type'] : 'info';
        $message = isset($flash['message']) && is_string($flash['message']) ? $flash['message'] : '';

        return ['type' => $type, 'message' => $message];
    }
}
