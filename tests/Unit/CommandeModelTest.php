<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\CommandeModel;
use flight\database\SimplePdo;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class CommandeModelTest extends TestCase
{
    public function testGestionnaireCanCancelUnfinishedOrderAndStockIsRestored(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO commande (id, id_utilisateur, date, adresse_livraison) VALUES (1, 7, '2026-12-10 10:00:00', 'Antananarivo')");
        $db->runQuery("INSERT INTO commande_statut (id_commande, id_statut_commande, id_utilisateur, date) VALUES (1, 2, 7, '2026-12-10 10:00:00')");
        $db->runQuery('INSERT INTO commande_fille (id_commande, id_produit, qte, prix) VALUES (1, 5, 2, 25000)');
        $db->runQuery("INSERT INTO mouvement_stock (id_produit, id_commande, date_mouvement, type, quantite) VALUES (5, 1, '2026-12-10 10:00:00', 'sortie', 2)");

        $model = new CommandeModel($db);

        $this->assertTrue($model->changerStatut(1, 'annulé', 'gestionnaire', 9));
        $commande = $model->find(1);
        $this->assertInstanceOf(Collection::class, $commande);
        $this->assertSame('annulé', $commande['statut']);
        $this->assertSame(2, (int) $db->fetchField(
            "SELECT quantite FROM mouvement_stock WHERE id_commande = 1 AND type = 'entree'"
        ));
        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM commande_statut WHERE id_commande = 1'));
        $transition = $db->fetchRow('SELECT id, id_ancien_statut_commande, id_statut_commande FROM commande_statut WHERE id_commande = 1 ORDER BY id DESC LIMIT 1');
        $this->assertInstanceOf(Collection::class, $transition);
        $this->assertSame(2, (int) $transition['id_ancien_statut_commande']);
        $this->assertSame(3, (int) $transition['id_statut_commande']);
        $db->runQuery('UPDATE commande_statut SET id_ancien_statut_commande = NULL WHERE id = ?', [(int) $transition['id']]);
        $history = $model->historiqueStatuts(1);
        $this->assertSame('en cours', $history[1]['ancien_statut']);
        $this->assertSame('annulé', $history[1]['nouveau_statut']);
    }

    public function testDeliveredOrderCannotBeCancelledByGestionnaire(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO commande (id, id_utilisateur, date, adresse_livraison) VALUES (1, 7, '2026-12-10 10:00:00', 'Antananarivo')");
        $db->runQuery("INSERT INTO commande_statut (id_commande, id_statut_commande, id_utilisateur, date) VALUES (1, 4, 7, '2026-12-10 10:00:00')");

        $model = new CommandeModel($db);

        $this->assertFalse($model->changerStatut(1, 'annulé', 'gestionnaire', 9));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM commande_statut WHERE id_commande = 1'));
    }

    public function testClientCannotChangeAnotherUsersOrder(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO commande (id, id_utilisateur, date, adresse_livraison) VALUES (1, 7, '2026-12-10 10:00:00', 'Antananarivo')");
        $db->runQuery("INSERT INTO commande_statut (id_commande, id_statut_commande, id_utilisateur, date) VALUES (1, 1, 7, '2026-12-10 10:00:00')");

        $this->assertFalse((new CommandeModel($db))->changerStatut(1, 'annulé', 'client', 8));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM commande_statut WHERE id_commande = 1'));
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE commande (id INTEGER PRIMARY KEY, id_utilisateur INTEGER, date TEXT, adresse_livraison TEXT)');
        $db->runQuery('CREATE TABLE statut_commande (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->runQuery('CREATE TABLE commande_statut (id INTEGER PRIMARY KEY, id_commande INTEGER, id_ancien_statut_commande INTEGER, id_statut_commande INTEGER, id_utilisateur INTEGER, date TEXT)');
        $db->runQuery('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->runQuery("INSERT INTO utilisateur (id, nom) VALUES (7, 'Client'), (8, 'Autre client'), (9, 'Gestionnaire')");
        $db->runQuery('CREATE TABLE commande_fille (id INTEGER PRIMARY KEY, id_commande INTEGER, id_produit INTEGER, qte INTEGER, prix INTEGER)');
        $db->runQuery('CREATE TABLE produit (id INTEGER PRIMARY KEY, nom TEXT, image_path TEXT)');
        $db->runQuery('CREATE TABLE mouvement_stock (id INTEGER PRIMARY KEY, id_produit INTEGER, id_commande INTEGER, date_mouvement TEXT, type TEXT, quantite INTEGER, prix_achat INTEGER)');
        $db->runQuery("INSERT INTO statut_commande (id, nom) VALUES (1, 'commandé'), (2, 'en cours'), (3, 'annulé'), (4, 'livré')");
        $db->runQuery("INSERT INTO produit (id, nom) VALUES (5, 'Sérum test')");

        return $db;
    }
}
