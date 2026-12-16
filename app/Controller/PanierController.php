<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CatalogueModel;
use App\Model\CommandeModel;
use App\Model\UtilisateurModel;
use App\Utils\PhpView;
use DomainException;
use flight\Engine;
use flight\net\Request;
use flight\Session;

class PanierController
{
    public function __construct(
        private Engine $app,
        private CatalogueModel $catalogue,
        private CommandeModel $commandes,
        private UtilisateurModel $utilisateurs,
        private Session $session
    ) {}

    public function index(): void
    {
        $lines = [];
        $total = 0;
        foreach ($this->panier() as $id => $quantity) {
            $product = $this->catalogue->find($id);
            $price = $product === null ? 0 : (int) ($product['prix_actuel'] ?? 0);
            $stock = $product === null ? 0 : (int) ($product['stock'] ?? 0);
            $subtotal = $price * $quantity;
            $total += $subtotal;
            $lines[] = ['id' => $id, 'quantite' => $quantity, 'produit' => $product, 'prix' => $price, 'stock' => $stock, 'sous_total' => $subtotal];
        }
        PhpView::render($this->app, 'client/panier', [
            'user' => $this->user(), 'currentPath' => '/panier', 'csrf' => $this->csrfToken(),
            'flashMessage' => flash(null, null, $this->session), 'lines' => $lines, 'total' => $total,
            'cart' => $this->panier(),
        ]);
    }

    public function ajouter(): void
    {
        $data = $this->app->request()->data;
        $ajax = strpos(Request::getHeader('Accept'), 'application/json') !== false;
        $idBrut = filter_var($data->id_produit ?? null, FILTER_VALIDATE_INT);
        $id = $idBrut === false || $idBrut < 1 ? 0 : $idBrut;
        $quantity = filter_var($data->quantite ?? null, FILTER_VALIDATE_INT);
        $product = $id > 0 ? $this->catalogue->find($id) : null;
        if ($product === null || $quantity === false || $quantity === null || $quantity < 1) {
            if ($ajax) {
                $this->app->json(['success' => false, 'message' => 'Produit indisponible ou quantité invalide.'], 422);
                return;
            }
            flash('error', 'Produit indisponible ou quantité invalide.', $this->session);
            $this->app->redirect('/panier');
            return;
        }
        $cart = $this->panier();
        $newQuantity = ($cart[$id] ?? 0) + $quantity;
        if ($newQuantity > (int) ($product['stock'] ?? 0)) {
            if ($ajax) {
                $this->app->json(['success' => false, 'message' => 'La quantité demandée dépasse le stock disponible.'], 422);
                return;
            }
            flash('error', 'La quantité demandée dépasse le stock disponible.', $this->session);
        } else {
            $cart[$id] = $newQuantity;
            $this->session->set('panier', $cart);
            if ($ajax) {
                $this->app->json([
                    'success' => true,
                    'message' => 'Produit ajouté au panier.',
                    'cartCount' => array_sum($cart),
                ]);
                return;
            }
            // flash('success', 'Produit ajouté au panier.', $this->session);
        }
        $this->app->redirect('/panier');
    }

    public function modifier(): void
    {
        $data = $this->app->request()->data;
        $idBrut = filter_var($data->id_produit ?? null, FILTER_VALIDATE_INT);
        $id = $idBrut === false || $idBrut < 1 ? 0 : $idBrut;
        $quantity = filter_var($data->quantite ?? null, FILTER_VALIDATE_INT);
        $cart = $this->panier();
        $product = $id > 0 ? $this->catalogue->find($id) : null;
        if (!isset($cart[$id]) || $product === null || $quantity === false || $quantity === null || $quantity < 1) {
            flash('error', 'Produit ou quantité invalide.', $this->session);
        } elseif ($quantity > (int) ($product['stock'] ?? 0)) {
            flash('error', 'La quantité demandée dépasse le stock disponible.', $this->session);
        } else {
            $cart[$id] = $quantity;
            $this->session->set('panier', $cart);
            flash('success', 'Panier mis à jour.', $this->session);
        }
        $this->app->redirect('/panier');
    }

    public function retirer(): void
    {
        $id = filter_var($this->app->request()->data->id_produit ?? null, FILTER_VALIDATE_INT);
        $cart = $this->panier();
        if ($id === false || $id < 1 || !isset($cart[$id])) {
            flash('error', 'Produit ou quantité invalide.', $this->session);
            $this->app->redirect('/panier');
            return;
        }

        unset($cart[$id]);
        $this->session->set('panier', $cart);
        flash('success', 'Produit retiré du panier.', $this->session);
        $this->app->redirect('/panier');
    }

    public function vider(): void
    {
        $this->session->set('panier', []);
        flash('success', 'Panier vidé.', $this->session);
        $this->app->redirect('/panier');
    }

    public function validerForm(): void
    {
        $user = $this->user();
        if ($user === null) {
            $this->session->set('return_after_login', '/panier/valider');
            flash('info', 'Connectez-vous pour terminer votre commande.', $this->session);
            $this->app->redirect('/login');
            return;
        }
        if (($user['role'] ?? '') !== 'client') { $this->app->halt(403, 'Réservé aux clients.'); return; }
        $lines = $this->lignesPanier();
        if ($lines === [] || count($lines) !== count($this->panier())) {
            flash('error', 'Votre panier est vide.', $this->session);
            $this->app->redirect('/panier');
            return;
        }
        $total = array_sum(array_map(static function (array $line): int { return $line['sous_total']; }, $lines));
        PhpView::render($this->app, 'client/paiement', [
            'user' => $user, 'currentPath' => '/panier', 'csrf' => $this->csrfToken(),
            'flashMessage' => flash(null, null, $this->session), 'lines' => $lines, 'total' => $total,
            'cart' => $this->panier(),
        ]);
    }

    public function valider(): void
    {
        $user = $this->user();
        if ($user === null || ($user['role'] ?? '') !== 'client') { $this->app->halt(403, 'Connexion client requise.'); return; }
        $paymentMethod = $this->app->request()->data->mode_paiement ?? null;
        $paymentMethod = is_string($paymentMethod) ? $paymentMethod : '';
        if (!in_array($paymentMethod, ['mobile_money', 'carte', 'livraison'], true)) {
            flash('error', 'Choisissez un mode de paiement.', $this->session);
            $this->app->redirect('/panier/valider');
            return;
        }
        $adresse = $this->app->request()->data->adresse_livraison ?? null;

        // meme regle de validation que l api
        $erreurs = CommandeModel::valider([
            'id_utilisateur' => $user['id'],
            'adresse_livraison' => $adresse,
        ]);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            flash('error', "$champ : {$erreurs[$champ]}", $this->session);
            $this->app->redirect('/panier/valider');
            return;
        }

        try {
            $idCommande = $this->commandes->creer((int) $user['id'], $this->panier(), trim($adresse));
        } catch (DomainException $exception) {
            flash('error', $exception->getMessage(), $this->session);
            $this->app->redirect('/panier');
            return;
        }
        $this->session->set('panier', []);
        flash('success', 'Commande créée. Paiement de démonstration accepté.', $this->session);
        $this->app->redirect('/mes-commandes/' . $idCommande);
    }

    /** @return array<int, array<string, mixed>> */
    private function lignesPanier(): array
    {
        $lines = [];
        foreach ($this->panier() as $id => $quantity) {
            $product = $this->catalogue->find($id);
            if ($product === null) continue;
            $price = (int) ($product['prix_actuel'] ?? 0);
            $lines[] = ['produit' => $product, 'quantite' => $quantity, 'prix' => $price, 'sous_total' => $price * $quantity, 'stock' => (int) ($product['stock'] ?? 0)];
        }
        return $lines;
    }

    /** @return array<int, int> */
    private function panier(): array
    {
        $raw = $this->session->get('panier', []);
        if (!is_array($raw)) return [];
        $cart = [];
        foreach ($raw as $id => $quantity) {
            if ((int) $id > 0 && (int) $quantity > 0) $cart[(int) $id] = (int) $quantity;
        }
        return $cart;
    }

    /** @return array<string, mixed>|null */
    private function user(): ?array
    {
        $user = $this->session->get('user');
        if (!is_array($user) || !isset($user['id'])) return null;
        $fresh = $this->utilisateurs->getById((int) $user['id']);
        if ($fresh === null) { $this->session->clear(); return null; }
        $freshUser = ['id' => $fresh['id'], 'nom' => $fresh['nom'], 'role' => $fresh['role']];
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
