<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use flight\database\SimplePdo;
use flight\util\Collection;
use Throwable;

/** Database operations for customer orders, using the project's SQLite/MySQL schema. */
class CommandeModel
{
    /** @var string[] */
    public const STATUTS = ['commandé', 'en cours', 'annulé', 'livré'];

    public function __construct(private SimplePdo $db) {}

    /** @param array<int|string, int> $panier */
    public function creer(int $idUtilisateur, array $panier): int
    {
        if ($panier === []) {
            throw new DomainException('Le panier est vide.');
        }

        $this->db->beginTransaction();
        try {
            $now = date('Y-m-d H:i:s');
            $lignes = [];
            foreach ($panier as $idProduit => $quantite) {
                $idProduit = (int) $idProduit;
                $quantite = (int) $quantite;
                if ($idProduit < 1 || $quantite < 1) {
                    throw new DomainException('Le panier contient une quantité invalide.');
                }

                $produit = $this->db->fetchRow(
                    'SELECT p.id, price.prix AS prix_actuel,
                        (SELECT COALESCE(SUM(CASE type WHEN \'sortie\' THEN -quantite ELSE quantite END), 0)
                         FROM mouvement_stock WHERE id_produit = p.id) AS stock
                     FROM produit p
                     JOIN categorie c ON c.id = p.id_categorie AND c.actif = 1
                     LEFT JOIN prix_produit price ON price.id = (
                         SELECT pp.id FROM prix_produit pp
                         WHERE pp.id_produit = p.id AND pp.date_prix_produit <= ?
                         ORDER BY pp.date_prix_produit DESC, pp.id DESC LIMIT 1
                     )
                     WHERE p.id = ? AND p.actif = 1',
                    [$now, $idProduit]
                );
                if ($produit === null || $produit['prix_actuel'] === null) {
                    throw new DomainException('Un produit du panier n’est plus disponible.');
                }
                if ($quantite > (int) $produit['stock']) {
                    throw new DomainException('Le stock disponible a changé. Vérifiez votre panier.');
                }
                $lignes[] = ['id' => $idProduit, 'quantite' => $quantite, 'prix' => (int) $produit['prix_actuel']];
            }

            $this->db->runQuery(
                'INSERT INTO commande (id_utilisateur, date, adresse_livraison) VALUES (?, ?, ?)',
                [$idUtilisateur, $now, 'À préciser']
            );
            $idCommande = (int) $this->db->lastInsertId();
            foreach ($lignes as $ligne) {
                $this->db->runQuery(
                    'INSERT INTO commande_fille (id_commande, id_produit, qte, prix) VALUES (?, ?, ?, ?)',
                    [$idCommande, $ligne['id'], $ligne['quantite'], $ligne['prix']]
                );
                $this->db->runQuery(
                    'INSERT INTO mouvement_stock (id_produit, id_commande, date_mouvement, type, quantite) VALUES (?, ?, ?, ?, ?)',
                    [$ligne['id'], $idCommande, $now, 'sortie', $ligne['quantite']]
                );
            }
            $statutId = $this->statutId('commandé');
            $this->db->runQuery(
                'INSERT INTO commande_statut (id_commande, id_statut_commande, id_utilisateur, date) VALUES (?, ?, ?, ?)',
                [$idCommande, $statutId, $idUtilisateur, $now]
            );
            $this->db->commit();
            return $idCommande;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    public function find(int $id, ?int $idUtilisateur = null): ?Collection
    {
        $sql = 'SELECT c.id, c.id_utilisateur, c.date, c.adresse_livraison,
                    s.nom AS statut, COALESCE(SUM(f.qte * f.prix), 0) AS total
                FROM commande c
                LEFT JOIN commande_statut cs ON cs.id = (
                    SELECT cs2.id FROM commande_statut cs2 WHERE cs2.id_commande = c.id
                    ORDER BY cs2.date DESC, cs2.id DESC LIMIT 1
                )
                LEFT JOIN statut_commande s ON s.id = cs.id_statut_commande
                LEFT JOIN commande_fille f ON f.id_commande = c.id
                WHERE c.id = ?';
        $params = [$id];
        if ($idUtilisateur !== null) { $sql .= ' AND c.id_utilisateur = ?'; $params[] = $idUtilisateur; }
        $sql .= ' GROUP BY c.id, c.id_utilisateur, c.date, c.adresse_livraison, s.nom';
        $row = $this->db->fetchRow($sql, $params);
        return $row;
    }

    /** @return array<int, array<string, mixed>|\flight\util\Collection> */
    public function lignes(int $idCommande): array
    {
        return $this->db->fetchAll(
            'SELECT f.id_produit, p.nom, p.image_path, f.qte, f.prix,
                    (f.qte * f.prix) AS sous_total
             FROM commande_fille f JOIN produit p ON p.id = f.id_produit
             WHERE f.id_commande = ? ORDER BY f.id',
            [$idCommande]
        );
    }

    /** @return array<int, array<string, mixed>|\flight\util\Collection> */
    public function historiqueStatuts(int $idCommande): array
    {
        return $this->db->fetchAll(
            'SELECT s.nom AS statut, cs.date, u.nom AS auteur
             FROM commande_statut cs
             JOIN statut_commande s ON s.id = cs.id_statut_commande
             JOIN utilisateur u ON u.id = cs.id_utilisateur
             WHERE cs.id_commande = ? ORDER BY cs.date, cs.id',
            [$idCommande]
        );
    }

    /** @return array{items: array<int, array<string, mixed>|\flight\util\Collection>, total: int} */
    public function pourUtilisateur(int $idUtilisateur, int $page, int $perPage = 10): array
    {
        $total = (int) $this->db->fetchField('SELECT COUNT(*) FROM commande WHERE id_utilisateur = ?', [$idUtilisateur]);
        $pagination = paginate($total, $page, $perPage);
        $items = $this->db->fetchAll(
            'SELECT c.id, c.date,
                    (SELECT s.nom FROM commande_statut cs JOIN statut_commande s ON s.id = cs.id_statut_commande
                     WHERE cs.id_commande = c.id ORDER BY cs.date DESC, cs.id DESC LIMIT 1) AS statut,
                    (SELECT COALESCE(SUM(f.qte * f.prix), 0) FROM commande_fille f WHERE f.id_commande = c.id) AS total
             FROM commande c WHERE c.id_utilisateur = ? ORDER BY c.date DESC, c.id DESC LIMIT ? OFFSET ?',
            [$idUtilisateur, $pagination['per_page'], $pagination['offset']]
        );
        return ['items' => $items, 'total' => $total];
    }

    /**
     * @param array{recherche?: string, statut?: string, date_debut?: string, date_fin?: string} $filters
     * @return array<int, array<string, mixed>|\flight\util\Collection>
     */
    public function searchForGestion(array $filters = [], int $limit = 15, int $offset = 0): array
    {
        [$where, $params] = $this->buildGestionWhere($filters);

        $sql =
            'SELECT c.id, c.date, c.adresse_livraison,
                    u.nom AS client_nom, u.email AS client_email,
                    (SELECT s.nom FROM commande_statut cs JOIN statut_commande s ON s.id = cs.id_statut_commande
                     WHERE cs.id_commande = c.id ORDER BY cs.date DESC, cs.id DESC LIMIT 1) AS statut,
                    (SELECT COALESCE(SUM(f.qte * f.prix), 0) FROM commande_fille f WHERE f.id_commande = c.id) AS total,
                    (SELECT COALESCE(SUM(f.qte), 0) FROM commande_fille f WHERE f.id_commande = c.id) AS nb_articles
             FROM commande c
             JOIN utilisateur u ON u.id = c.id_utilisateur'
            . $where
            . ' ORDER BY c.date DESC, c.id DESC LIMIT ? OFFSET ?';

        $params[] = max(0, $limit);
        $params[] = max(0, $offset);

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * @param array{recherche?: string, statut?: string, date_debut?: string, date_fin?: string} $filters
     */
    public function countForGestion(array $filters = []): int
    {
        [$where, $params] = $this->buildGestionWhere($filters);

        $sql =
            'SELECT COUNT(*)
             FROM commande c
             JOIN utilisateur u ON u.id = c.id_utilisateur'
            . $where;

        return (int) $this->db->fetchField($sql, $params);
    }

    /**
     * @param array{recherche?: string, statut?: string, date_debut?: string, date_fin?: string} $filters
     * @return array{0: string, 1: list<mixed>}
     */
    private function buildGestionWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        $recherche = trim((string) ($filters['recherche'] ?? ''));
        if ($recherche !== '') {
            if (ctype_digit($recherche)) {
                $conditions[] = '(c.id = ? OR u.nom LIKE ? OR u.email LIKE ?)';
                $params[] = (int) $recherche;
                $like = '%' . $recherche . '%';
                $params[] = $like;
                $params[] = $like;
            } else {
                $conditions[] = '(u.nom LIKE ? OR u.email LIKE ?)';
                $like = '%' . $recherche . '%';
                $params[] = $like;
                $params[] = $like;
            }
        }

        $statut = (string) ($filters['statut'] ?? '');
        if (in_array($statut, self::STATUTS, true)) {
            $conditions[] = '(SELECT s.nom FROM commande_statut cs JOIN statut_commande s ON s.id = cs.id_statut_commande
                     WHERE cs.id_commande = c.id ORDER BY cs.date DESC, cs.id DESC LIMIT 1) = ?';
            $params[] = $statut;
        }

        $dateDebut = trim((string) ($filters['date_debut'] ?? ''));
        if ($this->isValidDate($dateDebut)) {
            $conditions[] = 'c.date >= ?';
            $params[] = $dateDebut . ' 00:00:00';
        }

        $dateFin = trim((string) ($filters['date_fin'] ?? ''));
        if ($this->isValidDate($dateFin)) {
            $conditions[] = 'c.date <= ?';
            $params[] = $dateFin . ' 23:59:59';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }

    private function isValidDate(string $value): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    public function changerStatut(int $id, string $statut, string $role, int $idUtilisateur): bool
    {
        $this->db->beginTransaction();
        try {
            $commande = $this->find($id);
            if ($commande === null) { $this->db->rollBack(); return false; }
            if ($role === 'client' && (int) $commande['id_utilisateur'] !== $idUtilisateur) {
                $this->db->rollBack();
                return false;
            }
            $transitions = [
                'commandé' => [
                    'en cours' => ['gestionnaire', 'admin'],
                    'annulé' => ['client', 'gestionnaire', 'admin'],
                ],
                'en cours' => [
                    'livré' => ['gestionnaire', 'admin'],
                    'annulé' => ['gestionnaire', 'admin'],
                ],
            ];
            if (!isset($transitions[$commande['statut']][$statut]) || !in_array($role, $transitions[$commande['statut']][$statut], true)) {
                $this->db->rollBack();
                return false;
            }
            $now = date('Y-m-d H:i:s');
            $this->db->runQuery(
                'INSERT INTO commande_statut (id_commande, id_statut_commande, id_utilisateur, date) VALUES (?, ?, ?, ?)',
                [$id, $this->statutId($statut), $idUtilisateur, $now]
            );
            if ($statut === 'annulé') {
                foreach ($this->lignes($id) as $ligne) {
                    $this->db->runQuery(
                        'INSERT INTO mouvement_stock (id_produit, id_commande, date_mouvement, type, quantite) VALUES (?, ?, ?, ?, ?)',
                        [$ligne['id_produit'], $id, $now, 'entree', $ligne['qte']]
                    );
                }
            }
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    private function statutId(string $statut): int
    {
        $id = $this->db->fetchField('SELECT id FROM statut_commande WHERE nom = ?', [$statut]);
        if ($id === false || $id === null) throw new DomainException('Le statut de commande requis manque en base.');
        return (int) $id;
    }
}
