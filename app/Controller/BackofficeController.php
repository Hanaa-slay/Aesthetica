<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Categories;
use App\Model\CommandeModel;
use App\Model\MouvementStock;
use App\Model\Produit;
use App\Model\UtilisateurModel;
use App\Model\AuditLogModel;
use App\Utils\Csrf;
use App\Utils\Paginator;
use App\Utils\ProduitImageUploader;
use DateTimeImmutable;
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
        private ProduitImageUploader $images,
        private MouvementStock $mouvements,
        private ?CommandeModel $commandes = null,
        private ?AuditLogModel $audit = null
    ) {
    }

    public function dashboard(): void
    {
        $user = $this->currentUser();

        // Legacy fallback keeps the dashboard renderable without the optional
        // order model (used by lightweight unit tests).
        if ($this->commandes === null) {
            $this->app->render('backoffice/dashboard', [
                'user' => $user,
                'active_nav' => 'dashboard',
            ]);
            return;
        }

        $filtres = $this->dashboardFilters();
        $filtresModel = [
            'date_debut' => $filtres['date_debut'],
            'date_fin' => $filtres['date_fin'],
        ];
        $aujourdhui = date('Y-m-d');

        $totaux = $this->commandes->totauxForGestion($filtresModel);
        $jour = $this->commandes->totauxForGestion([
            'date_debut' => $aujourdhui,
            'date_fin' => $aujourdhui,
        ]);
        $enAttente = $this->commandes->totauxForGestion(['statut' => 'commandé']);
        $serie = $this->commandes->serieForGestion($filtresModel);
        $graphique = $this->chartBars($serie['points']);
        $recentes = $this->commandes->searchForGestion($filtresModel, 5, 0);
        $topProduits = $this->commandes->topProduitsForGestion($filtresModel, 3);

        $this->app->render('backoffice/dashboard', [
            'user' => $user,
            'active_nav' => 'dashboard',
            'filtres' => $filtres,
            'filtres_query' => $this->queryString($filtresModel),
            'presets' => $this->dashboardPresets($filtres['periode']),
            'periode_label' => $this->dashboardPeriodLabel($filtres),
            'totaux' => $totaux,
            'jour' => $jour,
            'en_attente' => $enAttente['en_attente'],
            'panier_moyen' => $totaux['commandes'] > 0 ? intdiv($totaux['ca'], $totaux['commandes']) : 0,
            'serie' => $graphique['bars'],
            'serie_mode' => $serie['mode'],
            'serie_metric' => $graphique['metric'],
            'serie_metric_label' => $graphique['metric_label'],
            'serie_title' => $graphique['title'],
            'serie_total' => $graphique['total'],
            'recentes' => $recentes,
            'top_produits' => $topProduits,
            'aujourdhui' => $aujourdhui,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function produits(): void
    {
        $filtres = $this->produitFilters();
        $pagination = new Paginator(
            $this->produits->countWithDetails($filtres),
            $this->currentPage(),
            10
        );
        $produits = $this->produits->searchWithDetails(
            $filtres,
            $pagination->perPage(),
            $pagination->offset()
        );

        $this->app->render('backoffice/produits', [
            'user' => $this->currentUser(),
            'active_nav' => 'produits',
            'breadcrumbs' => [['label' => 'Produits']],
            'produits' => $produits,
            'total' => $pagination->total(),
            'pagination' => $pagination,
            'pagination_path' => 'gestion/produits',
            'filtres' => $filtres,
            'filtres_query' => $this->queryString($filtres),
            'categories' => $this->categories->getAll(),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function corbeille(): void
    {
        $pagination = new Paginator($this->produits->countDeleted(), $this->currentPage(), 20);
        $this->app->render('backoffice/corbeille', [
            'user' => $this->currentUser(),
            'active_nav' => 'corbeille',
            'breadcrumbs' => [['label' => 'Corbeille']],
            'produits' => $this->produits->searchDeleted($pagination->perPage(), $pagination->offset()),
            'total' => $pagination->total(),
            'pagination' => $pagination,
            'pagination_path' => 'gestion/corbeille',
            'flash' => $this->pullFlash(),
        ]);
    }

    public function produitRestaurer(string $id): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf('/gestion/corbeille');
            return;
        }

        $produit = $this->produits->getDeletedById((int) $id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable dans la corbeille.');
            return;
        }

        $produitId = (int) $produit['id'];
        if (!$this->produits->restore($produitId)) {
            $this->flash('error', 'Le produit n’a pas pu être restauré.');
            $this->app->redirect('/gestion/corbeille');
            return;
        }

        $user = $this->currentUser();
        $this->audit?->record('product.restored', isset($user['id']) ? (int) $user['id'] : null, null, 'product', $produitId);
        $this->flash('success', 'Le produit a été restauré dans le catalogue.');
        $this->app->redirect('/gestion/corbeille');
    }

    public function produitSupprimerDefinitivement(string $id): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf('/gestion/corbeille');
            return;
        }

        $user = $this->currentUser();
        if (!is_array($user) || ($user['role'] ?? null) !== 'admin') {
            $this->flash('error', 'Seul un administrateur peut supprimer définitivement un produit.');
            $this->app->redirect('/gestion/corbeille');
            return;
        }

        $produit = $this->produits->getDeletedById((int) $id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable dans la corbeille.');
            return;
        }

        $produitId = (int) $produit['id'];
        if ($this->produits->hasDependencies($produitId) || !$this->produits->permanentlyDelete($produitId)) {
            $this->flash('error', 'Suppression définitive refusée : ce produit est lié à des commandes ou à des mouvements de stock.');
            $this->app->redirect('/gestion/corbeille');
            return;
        }

        $this->audit?->record('product.permanently_deleted', (int) $user['id'], null, 'product', $produitId);
        $this->images->delete(isset($produit['image_path']) ? (string) $produit['image_path'] : null);
        $this->flash('success', 'Le produit a été définitivement supprimé.');
        $this->app->redirect('/gestion/corbeille');
    }

    public function stock(): void
    {
        $filtres = $this->stockFilters();
        $pagination = new Paginator(
            $this->produits->countWithDetails($filtres),
            $this->currentPage(),
            12
        );
        $produits = $this->produits->searchWithDetails(
            $filtres,
            $pagination->perPage(),
            $pagination->offset()
        );

        $this->app->render('backoffice/stock', [
            'user' => $this->currentUser(),
            'active_nav' => 'stock',
            'breadcrumbs' => [['label' => 'Réapprovisionnement']],
            'produits' => $produits,
            'total' => $pagination->total(),
            'pagination' => $pagination,
            'pagination_path' => 'gestion/stock',
            'filtres' => $filtres,
            'filtres_query' => $this->queryString($filtres),
            'retour' => $this->queryString(array_merge($filtres, ['page' => $pagination->page()])),
            'categories' => $this->categories->getAll(),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function stockEntree(): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf('/gestion/stock');
            return;
        }

        $data = $this->app->request()->data;
        $idProduit = filter_var($this->stringInput($data->id_produit ?? null), FILTER_VALIDATE_INT);
        $quantite = filter_var($this->stringInput($data->quantite ?? null), FILTER_VALIDATE_INT);
        $prixAchatBrut = $this->stringInput($data->prix_achat ?? null);
        $prixAchatValide = $prixAchatBrut === '' ? null : filter_var($prixAchatBrut, FILTER_VALIDATE_INT);
        $retour = $this->safeRetour($this->stringInput($data->retour ?? null));

        if ($idProduit === false || $idProduit < 1) {
            $this->flash('error', 'Produit introuvable.');
            $this->app->redirect($this->stockRedirect($retour));
            return;
        }

        $produit = $this->produits->getById($idProduit);
        if ($produit === null) {
            $this->flash('error', 'Produit introuvable.');
            $this->app->redirect($this->stockRedirect($retour));
            return;
        }

        if ($quantite === false || $quantite < 1) {
            $this->flash('error', 'La quantité doit être supérieure à zéro.');
            $this->app->redirect($this->stockRedirect($retour));
            return;
        }

        if ($prixAchatBrut !== '' && ($prixAchatValide === false || $prixAchatValide < 0)) {
            $this->flash('error', 'Le prix d’achat doit être un entier positif ou nul.');
            $this->app->redirect($this->stockRedirect($retour));
            return;
        }

        $prixAchat = $prixAchatValide === null ? null : (int) $prixAchatValide;
        $this->mouvements->addEntree($idProduit, $quantite, $prixAchat);

        $stock = $this->produits->getStock($idProduit);
        $this->flash('success', sprintf(
            '+%d unité%s ajoutée%s à « %s ». Stock actuel : %d.',
            $quantite,
            $quantite > 1 ? 's' : '',
            $quantite > 1 ? 's' : '',
            (string) $produit['nom'],
            $stock
        ));
        $this->app->redirect($this->stockRedirect($retour));
    }

    public function stockMouvements(): void
    {
        $filtres = $this->mouvementFilters();
        $pagination = new Paginator(
            $this->mouvements->countWithDetails($filtres),
            $this->currentPage(),
            15
        );
        $mouvements = $this->mouvements->searchWithDetails(
            $filtres,
            $pagination->perPage(),
            $pagination->offset()
        );

        $this->app->render('backoffice/stock_mouvements', [
            'user' => $this->currentUser(),
            'active_nav' => 'stock',
            'breadcrumbs' => [
                ['label' => 'Réapprovisionnement', 'url' => 'gestion/stock'],
                ['label' => 'Mouvements'],
            ],
            'mouvements' => $mouvements,
            'total' => $pagination->total(),
            'pagination' => $pagination,
            'pagination_path' => 'gestion/stock/mouvements',
            'filtres' => $filtres,
            'filtres_query' => $this->queryString($filtres),
            'categories' => $this->categories->getAll(),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function commandes(): void
    {
        $commandesModel = $this->commandesModel();
        $filtres = $this->commandeFilters();
        $pagination = new Paginator(
            $commandesModel->countForGestion($filtres),
            $this->currentPage(),
            10
        );
        $commandes = $commandesModel->searchForGestion(
            $filtres,
            $pagination->perPage(),
            $pagination->offset()
        );

        $this->app->render('backoffice/commandes', [
            'user' => $this->currentUser(),
            'active_nav' => 'commandes',
            'breadcrumbs' => [['label' => 'Commandes']],
            'commandes' => $commandes,
            'total' => $pagination->total(),
            'totaux' => $commandesModel->totauxForGestion($filtres),
            'pagination' => $pagination,
            'pagination_path' => 'gestion/commandes',
            'filtres' => $filtres,
            'filtres_query' => $this->queryString($filtres),
            'retour' => $this->queryString(array_merge($filtres, ['page' => $pagination->page()])),
            'statuts' => CommandeModel::STATUTS,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function commandeConfirmer(string $id): void
    {
        $this->changerStatutCommande((int) $id, 'en cours', 'La commande a été confirmée et est maintenant en cours.');
    }

    public function commandeLivrer(string $id): void
    {
        $this->changerStatutCommande((int) $id, 'livré', 'La commande a été marquée comme livrée.');
    }

    public function commandeAnnuler(string $id): void
    {
        $this->changerStatutCommande((int) $id, 'annulé', 'La commande a été annulée. Le stock a été rétabli.');
    }

    private function changerStatutCommande(int $id, string $statut, string $successMessage): void
    {
        if (!$this->csrfIsValid()) {
            $this->rejectCsrf('/gestion/commandes');
            return;
        }

        $retour = $this->safeRetour((string) ($this->app->request()->data->retour ?? ''));
        $redirect = $this->commandesRedirect($retour);

        $user = $this->currentUser();
        if (!is_array($user) || !isset($user['id'], $user['role'])) {
            $this->app->redirect('/login');
            return;
        }

        $commandesModel = $this->commandesModel();
        $commande = $commandesModel->find($id);
        if ($commande === null) {
            $this->flash('error', 'Commande introuvable.');
            $this->app->redirect($redirect);
            return;
        }

        $ok = $commandesModel->changerStatut($id, $statut, (string) $user['role'], (int) $user['id']);
        if (!$ok) {
            $this->flash('error', 'Ce changement de statut n’est pas autorisé pour cette commande.');
            $this->app->redirect($redirect);
            return;
        }

        $this->flash('success', $successMessage . ' (#' . $id . ')');
        $this->app->redirect($redirect);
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

        $form = $this->normalizeFormNumbers($form);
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

        $form = $this->normalizeFormNumbers($form);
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

        $this->produits->delete($produitId);
        $user = $this->currentUser();
        $this->audit?->record('product.soft_deleted', isset($user['id']) ? (int) $user['id'] : null, null, 'product', $produitId);
        $this->flash('success', 'Le produit a été supprimé de la liste. Son historique est conservé.');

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
        $filtres = $this->utilisateurFilters();
        $pagination = new Paginator(
            $this->utilisateurs->countSearch($filtres),
            $this->currentPage(),
            10
        );
        $utilisateurs = $this->utilisateurs->search(
            $filtres,
            $pagination->perPage(),
            $pagination->offset()
        );

        $this->app->render('backoffice/utilisateurs', [
            'user' => $this->currentUser(),
            'active_nav' => 'utilisateurs',
            'breadcrumbs' => [['label' => 'Utilisateurs']],
            'utilisateurs' => $utilisateurs,
            'total' => $pagination->total(),
            'pagination' => $pagination,
            'pagination_path' => 'gestion/utilisateurs',
            'filtres' => $filtres,
            'filtres_query' => $this->queryString($filtres),
            'roles' => UtilisateurModel::ROLES,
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

        $role = $this->stringInput($this->app->request()->data->role ?? null);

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

        $oldRole = (string) $utilisateur['role'];
        $this->utilisateurs->updateRole((int) $utilisateur['id'], $role);
        if ($oldRole !== $role) $this->audit?->record('user.role_changed', (int) $user['id'], (int) $utilisateur['id'], 'user', (int) $utilisateur['id'], $oldRole, $role);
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
        $prix = $this->stringInput($d->prix ?? null);
        $actif = $d->actif ?? '0';

        return [
            'nom' => trim($this->stringInput($d->nom ?? null)),
            'description' => trim($this->stringInput($d->description ?? null)),
            'id_categorie' => $this->stringInput($d->id_categorie ?? null),
            'prix' => $prix === '' ? null : $prix,
            'stock_alerte' => $this->stringInput($d->stock_alerte ?? null),
            'actif' => $this->stringInput($actif),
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
        } elseif (strlen((string) $form['nom']) > 150) {
            $errors[] = 'Le nom du produit ne peut pas dépasser 150 caractères.';
        }

        $idCategorie = filter_var($form['id_categorie'], FILTER_VALIDATE_INT);
        if ($idCategorie === false || $idCategorie < 1) {
            $errors[] = 'Choisissez une catégorie.';
        } elseif ($this->categories->getById($idCategorie) === null) {
            $errors[] = 'La catégorie sélectionnée n’existe pas.';
        }

        $stockAlerte = filter_var($form['stock_alerte'], FILTER_VALIDATE_INT);
        if ($stockAlerte === false || $stockAlerte < 0) {
            $errors[] = 'Le seuil d’alerte doit être un entier positif ou nul.';
        }

        $prix = $form['prix'] === null ? null : filter_var($form['prix'], FILTER_VALIDATE_INT);
        if ($isCreate && ($prix === null || $prix === false)) {
            $errors[] = 'Le prix initial est obligatoire.';
        }

        if ($form['prix'] !== null && ($prix === false || $prix < 1)) {
            $errors[] = 'Le prix doit être supérieur à zéro.';
        }

        if (!in_array((string) $form['actif'], ['0', '1'], true)) {
            $errors[] = 'Le statut actif du produit est invalide.';
        }

        return $errors;
    }

    /** Convert request values without PHP's permissive array-to-string cast.
     * @param mixed $value
     */
    private function stringInput($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** @param array<string, mixed> $form
     *  @return array<string, mixed>
     */
    private function normalizeFormNumbers(array $form): array
    {
        $form['id_categorie'] = (int) $form['id_categorie'];
        $form['stock_alerte'] = (int) $form['stock_alerte'];
        $form['actif'] = (int) $form['actif'];
        if ($form['prix'] !== null) {
            $form['prix'] = (int) $form['prix'];
        }

        return $form;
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
            'breadcrumbs' => [
                ['label' => 'Produits', 'url' => 'gestion/produits'],
                ['label' => $mode === 'create' ? 'Nouveau produit' : 'Modifier le produit'],
            ],
            'mode' => $mode,
            'produit_id' => $produitId,
            'form' => $form,
            'categories' => $this->categories->getAll(),
            'errors' => $errors,
        ]);
    }

    /**
     * @return array{recherche: string, categorie: int, statut: string}
     */
    private function produitFilters(): array
    {
        $query = $this->app->request()->query;

        $statut = (string) ($query->statut ?? '');
        if (!in_array($statut, ['actif', 'inactif'], true)) {
            $statut = '';
        }

        return [
            'recherche' => trim((string) ($query->recherche ?? '')),
            'categorie' => max(0, (int) ($query->categorie ?? 0)),
            'statut' => $statut,
        ];
    }

    /**
     * @return array{recherche: string, categorie: int, stock_faible: int}
     */
    private function stockFilters(): array
    {
        $query = $this->app->request()->query;

        return [
            'recherche' => trim((string) ($query->recherche ?? '')),
            'categorie' => max(0, (int) ($query->categorie ?? 0)),
            'stock_faible' => ((string) ($query->stock_faible ?? '')) === '1' ? 1 : 0,
        ];
    }

    /**
     * @return array{recherche: string, categorie: int, type: string, date_debut: string, date_fin: string}
     */
    private function mouvementFilters(): array
    {
        $query = $this->app->request()->query;

        $type = (string) ($query->type ?? '');
        if (!in_array($type, MouvementStock::TYPES, true)) {
            $type = '';
        }

        return [
            'recherche' => trim((string) ($query->recherche ?? '')),
            'categorie' => max(0, (int) ($query->categorie ?? 0)),
            'type' => $type,
            'date_debut' => $this->validDate((string) ($query->date_debut ?? '')),
            'date_fin' => $this->validDate((string) ($query->date_fin ?? '')),
        ];
    }

    /**
     * @return array{recherche: string, role: string}
     */
    private function utilisateurFilters(): array
    {
        $query = $this->app->request()->query;

        $role = (string) ($query->role ?? '');
        if (!in_array($role, UtilisateurModel::ROLES, true)) {
            $role = '';
        }

        return [
            'recherche' => trim((string) ($query->recherche ?? '')),
            'role' => $role,
        ];
    }

    /**
     * @return array{recherche: string, statut: string, date_debut: string, date_fin: string}
     */
    private function commandeFilters(): array
    {
        $query = $this->app->request()->query;

        $statut = (string) ($query->statut ?? '');
        if (!in_array($statut, CommandeModel::STATUTS, true)) {
            $statut = '';
        }

        return [
            'recherche' => trim((string) ($query->recherche ?? '')),
            'statut' => $statut,
            'date_debut' => $this->validDate((string) ($query->date_debut ?? '')),
            'date_fin' => $this->validDate((string) ($query->date_fin ?? '')),
        ];
    }

    /**
     * Resolve the dashboard period. Quick presets win only when no explicit
     * date range is provided; the default is the current month.
     *
     * @return array{date_debut: string, date_fin: string, periode: string}
     */
    private function dashboardFilters(): array
    {
        $query = $this->app->request()->query;
        $debut = $this->validDate((string) ($query->date_debut ?? ''));
        $fin = $this->validDate((string) ($query->date_fin ?? ''));

        if ($debut !== '' || $fin !== '') {
            if ($debut === '') {
                $debut = $fin;
            }
            if ($fin === '') {
                $fin = $debut;
            }
            if ($debut > $fin) {
                [$debut, $fin] = [$fin, $debut];
            }

            return ['date_debut' => $debut, 'date_fin' => $fin, 'periode' => 'personnalise'];
        }

        $periode = (string) ($query->periode ?? '');
        if (!in_array($periode, ['jour', '7j', '30j', 'mois', 'annee', 'tout'], true)) {
            $periode = 'mois';
        }

        $today = new DateTimeImmutable('today');

        switch ($periode) {
            case 'jour':
                $debut = $today->format('Y-m-d');
                $fin = $debut;
                break;
            case '7j':
                $debut = $today->modify('-6 days')->format('Y-m-d');
                $fin = $today->format('Y-m-d');
                break;
            case '30j':
                $debut = $today->modify('-29 days')->format('Y-m-d');
                $fin = $today->format('Y-m-d');
                break;
            case 'annee':
                $debut = $today->format('Y') . '-01-01';
                $fin = $today->format('Y') . '-12-31';
                break;
            case 'tout':
                $debut = '';
                $fin = '';
                break;
            default:
                $debut = $today->format('Y-m-01');
                $fin = $today->format('Y-m-t');
                break;
        }

        return ['date_debut' => $debut, 'date_fin' => $fin, 'periode' => $periode];
    }

    /**
     * @return array<int, array{key: string, label: string, actif: bool}>
     */
    private function dashboardPresets(string $active): array
    {
        return [
            ['key' => 'jour', 'label' => 'Aujourd’hui', 'actif' => $active === 'jour'],
            ['key' => '7j', 'label' => '7 jours', 'actif' => $active === '7j'],
            ['key' => '30j', 'label' => '30 jours', 'actif' => $active === '30j'],
            ['key' => 'mois', 'label' => 'Ce mois', 'actif' => $active === 'mois'],
            ['key' => 'annee', 'label' => 'Cette année', 'actif' => $active === 'annee'],
            ['key' => 'tout', 'label' => 'Tout', 'actif' => $active === 'tout'],
        ];
    }

    /**
     * @param array{date_debut: string, date_fin: string, periode: string} $filtres
     */
    private function dashboardPeriodLabel(array $filtres): string
    {
        $mois = [
            '', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
            'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
        ];

        if ($filtres['periode'] === 'tout') {
            return 'Toutes les périodes';
        }

        if ($filtres['periode'] === 'personnalise') {
            return 'Du ' . $this->formatDateFr($filtres['date_debut'])
                . ' au ' . $this->formatDateFr($filtres['date_fin']);
        }

        $debut = new DateTimeImmutable($filtres['date_debut']);

        switch ($filtres['periode']) {
            case 'jour':
                return 'Aujourd’hui, le ' . $this->formatDateFr($filtres['date_debut']);
            case '7j':
                return '7 derniers jours';
            case '30j':
                return '30 derniers jours';
            case 'annee':
                return 'Année ' . $debut->format('Y');
            default:
                return ucfirst($mois[(int) $debut->format('n')]) . ' ' . $debut->format('Y');
        }
    }

    private function formatDateFr(string $date): string
    {
        return (new DateTimeImmutable($date))->format('d/m/Y');
    }

    /**
     * Convert the evolution series into SVG-ready bar geometry.
     *
     * @param array<int, array{date: string, label: string, commandes: int, ca: int}> $points
     * @return array{
     *   bars: array<int, array{date: string, label: string, commandes: int, ca: int, valeur: int, x: float, largeur: float, hauteur: float, y: float}>,
     *   metric: string,
     *   metric_label: string,
     *   title: string,
     *   total: int
     * }
     */
    private function chartBars(array $points): array
    {
        $maxCa = 0;
        $maxCommandes = 0;
        foreach ($points as $point) {
            $maxCa = max($maxCa, $point['ca']);
            $maxCommandes = max($maxCommandes, $point['commandes']);
        }

        $metric = $maxCa > 0 ? 'ca' : 'commandes';
        $max = $metric === 'ca' ? $maxCa : $maxCommandes;
        $total = 0;
        $count = count($points);
        $bars = [];

        foreach ($points as $index => $point) {
            $valeur = $metric === 'ca' ? $point['ca'] : $point['commandes'];
            $total += $valeur;
            $pct = $max > 0 ? ($valeur / $max) * 100 : 0.0;
            if ($valeur > 0 && $pct < 2.0) {
                $pct = 2.0;
            }

            $bars[] = [
                'date' => $point['date'],
                'label' => $point['label'],
                'commandes' => $point['commandes'],
                'ca' => $point['ca'],
                'valeur' => $valeur,
                'x' => $count > 0 ? (($index + 0.2) / $count) * 100 : 0.0,
                'largeur' => $count > 0 ? (0.6 / $count) * 100 : 0.0,
                'hauteur' => $pct,
                'y' => 100.0 - $pct,
            ];
        }

        return [
            'bars' => $bars,
            'metric' => $metric,
            'metric_label' => $metric === 'ca' ? 'Chiffre d’affaires' : 'Commandes',
            'title' => $metric === 'ca' ? 'Évolution du chiffre d’affaires' : 'Évolution des commandes',
            'total' => $total,
        ];
    }

    private function currentPage(): int
    {
        return max(1, (int) ($this->app->request()->query->page ?? 1));
    }

    /**
     * Drop empty filter values and build a query string for pagination links.
     *
     * @param array<string, mixed> $filters
     */
    private function queryString(array $filters): string
    {
        $clean = [];
        foreach ($filters as $key => $value) {
            if ($value === '' || $value === 0 || $value === null || $value === false) {
                continue;
            }
            $clean[$key] = $value;
        }

        return http_build_query($clean);
    }

    private function validDate(string $value): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
            return '';
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]) ? $value : '';
    }

    private function safeRetour(string $value): string
    {
        if ($value === '' || strlen($value) > 500) {
            return '';
        }

        return preg_match('/^[A-Za-z0-9%&=_.\-+]*$/', $value) === 1 ? $value : '';
    }

    private function stockRedirect(string $retour): string
    {
        return $retour === '' ? '/gestion/stock' : '/gestion/stock?' . $retour;
    }

    private function commandesRedirect(string $retour): string
    {
        return $retour === '' ? '/gestion/commandes' : '/gestion/commandes?' . $retour;
    }

    private function commandesModel(): CommandeModel
    {
        if ($this->commandes === null) {
            throw new InvalidArgumentException('CommandeModel n’est pas configuré.');
        }

        return $this->commandes;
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
