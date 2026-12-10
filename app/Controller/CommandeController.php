<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CommandeModel;
use App\Utils\PhpView;
use flight\Engine;
use flight\Session;

class CommandeController
{
    public function __construct(private Engine $app, private CommandeModel $commandes, private Session $session) {}

    public function index(): void
    {
        $user = $this->client();
        if ($user === null) return;
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $result = $this->commandes->pourUtilisateur((int) $user['id'], $page);
        $pagination = paginate($result['total'], $page, 10);
        $cart = $this->session->get('panier', []);
        PhpView::render($this->app, 'client/commandes', [
            'user' => $user, 'currentPath' => '/mes-commandes', 'csrf' => $this->csrfToken(), 'flashMessage' => flash(null, null, $this->session),
            'items' => $result['items'], 'total' => $result['total'],
            'page' => $pagination['page'], 'pages' => $pagination['pages'],
            'cart' => is_array($cart) ? $cart : [],
        ]);
    }

    public function detail(string $id): void
    {
        $user = $this->client();
        if ($user === null) return;
        $commande = $this->commandes->find((int) $id, (int) $user['id']);
        if ($commande === null) { $this->app->halt(404, 'Commande introuvable.'); return; }
        $cart = $this->session->get('panier', []);
        PhpView::render($this->app, 'client/commande_detail', [
            'user' => $user, 'currentPath' => '/mes-commandes', 'flashMessage' => flash(null, null, $this->session),
            'commande' => $commande, 'lines' => $this->commandes->lignes((int) $id),
            'history' => $this->commandes->historiqueStatuts((int) $id), 'csrf' => $this->csrfToken(),
            'cart' => is_array($cart) ? $cart : [],
        ]);
    }

    public function annuler(string $id): void
    {
        $user = $this->client();
        if ($user === null) return;
        $commandeId = (int) $id;
        $commande = $this->commandes->find($commandeId, (int) $user['id']);
        if ($commande === null) { $this->app->halt(404, 'Commande introuvable.'); return; }
        if (!$this->commandes->changerStatut($commandeId, 'annulé', 'client', (int) $user['id'])) {
            flash('error', 'Cette commande ne peut plus être annulée.', $this->session);
        } else {
            flash('success', 'Commande annulée et stock restauré.', $this->session);
        }
        $this->app->redirect('/mes-commandes/' . $commandeId);
    }

    /** @return array<string, mixed>|null */
    private function client(): ?array
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect('/login');
            return null;
        }
        if (($user['role'] ?? '') !== 'client') {
            $this->app->halt(403, 'Réservé aux clients.');
            return null;
        }
        return $user;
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
