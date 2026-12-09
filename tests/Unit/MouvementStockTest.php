<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\MouvementStock;
use flight\database\SimplePdo;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class MouvementStockTest extends TestCase
{
    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');

        $db->runQuery('CREATE TABLE categorie (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $db->runQuery(
            'CREATE TABLE produit (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                id_categorie INTEGER NOT NULL,
                image_path TEXT
            )'
        );
        $db->runQuery(
            'CREATE TABLE mouvement_stock (
                id INTEGER PRIMARY KEY,
                id_produit INTEGER NOT NULL,
                id_commande INTEGER,
                date_mouvement TEXT NOT NULL,
                type TEXT NOT NULL,
                quantite INTEGER NOT NULL,
                prix_achat INTEGER
            )'
        );

        $db->runQuery("INSERT INTO categorie (id, nom) VALUES (1, 'Soins du visage'), (2, 'Maquillage')");
        $db->runQuery(
            "INSERT INTO produit (id, nom, id_categorie) VALUES
             (1, 'Crème hydratante', 1),
             (2, 'Mascara volume', 2)"
        );
        $db->runQuery(
            "INSERT INTO mouvement_stock (id_produit, id_commande, date_mouvement, type, quantite, prix_achat) VALUES
             (1, NULL, '2026-11-01 09:00:00', 'entree', 10, 12000),
             (1, 5,    '2026-11-05 10:30:00', 'sortie', 3, NULL),
             (2, NULL, '2026-12-01 14:00:00', 'entree', 8, 9000)"
        );

        return $db;
    }

    public function testAddEntreeRecordsMovement(): void
    {
        $db = $this->createDatabase();
        $model = new MouvementStock($db);

        $id = $model->addEntree(1, 4, 11000, '2026-12-09 08:00:00');

        $this->assertSame(4, $id);

        $row = $db->fetchRow('SELECT * FROM mouvement_stock WHERE id = ?', [$id]);
        $this->assertInstanceOf(Collection::class, $row);
        $this->assertSame(1, (int) $row['id_produit']);
        $this->assertSame('entree', $row['type']);
        $this->assertSame(4, (int) $row['quantite']);
        $this->assertSame(11000, (int) $row['prix_achat']);
        $this->assertNull($row['id_commande']);
    }

    public function testSearchWithDetailsJoinsProductAndOrdersNewestFirst(): void
    {
        $model = new MouvementStock($this->createDatabase());

        $mouvements = $model->searchWithDetails();

        $this->assertCount(3, $mouvements);
        $this->assertSame('Mascara volume', $mouvements[0]['produit']);
        $this->assertSame('Maquillage', $mouvements[0]['categorie']);
        $this->assertSame('Crème hydratante', $mouvements[1]['produit']);
    }

    public function testSearchFiltersByTypeCategoryKeywordAndDates(): void
    {
        $model = new MouvementStock($this->createDatabase());

        $this->assertCount(2, $model->searchWithDetails(['type' => 'entree']));
        $this->assertCount(2, $model->searchWithDetails(['categorie' => 1]));
        $this->assertCount(1, $model->searchWithDetails(['recherche' => 'mascara']));
        $this->assertCount(1, $model->searchWithDetails(['date_debut' => '2026-12-01']));
        $this->assertCount(2, $model->searchWithDetails(['date_fin' => '2026-11-30']));
        $this->assertCount(
            1,
            $model->searchWithDetails([
                'type' => 'entree',
                'date_debut' => '2026-11-01',
                'date_fin' => '2026-11-30',
            ])
        );
    }

    public function testCountWithDetailsAndPagination(): void
    {
        $model = new MouvementStock($this->createDatabase());

        $dateDebut = ['date_debut' => '2026-11-02'];
        $this->assertSame(3, $model->countWithDetails());
        $this->assertSame(2, $model->countWithDetails($dateDebut));

        $page = $model->searchWithDetails([], 2, 2);
        $this->assertCount(1, $page);
        $this->assertSame('Crème hydratante', $page[0]['produit']);
        $this->assertSame('entree', $page[0]['type']);
    }
}
