<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Produit;
use flight\database\SimplePdo;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ProduitTest extends TestCase
{
    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');

        $db->runQuery('CREATE TABLE categorie (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $db->runQuery(
            'CREATE TABLE produit (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                description TEXT,
                id_categorie INTEGER NOT NULL,
                image_path TEXT,
                actif INTEGER NOT NULL DEFAULT 1,
                deleted_at TEXT,
                deleted_actif INTEGER,
                stock_alerte INTEGER NOT NULL DEFAULT 5
            )'
        );
        $db->runQuery(
            'CREATE TABLE prix_produit (
                id INTEGER PRIMARY KEY,
                id_produit INTEGER NOT NULL,
                prix INTEGER NOT NULL,
                date_prix_produit TEXT NOT NULL
            )'
        );
        $db->runQuery(
            'CREATE TABLE commande_fille (
                id_commande INTEGER NOT NULL,
                id_produit INTEGER NOT NULL,
                qte INTEGER NOT NULL,
                prix INTEGER NOT NULL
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
            "INSERT INTO produit (id, nom, description, id_categorie, actif, stock_alerte)
             VALUES (1, 'Crème hydratante', 'Crème légère', 1, 1, 5)"
        );
        $db->runQuery(
            "INSERT INTO produit (id, nom, description, id_categorie, actif, stock_alerte)
             VALUES (2, 'Produit retiré', NULL, 1, 0, 0)"
        );
        $db->runQuery(
            "INSERT INTO prix_produit (id_produit, prix, date_prix_produit) VALUES
             (1, 25000, '2026-09-01'),
             (1, 28000, '2026-11-01')"
        );
        $db->runQuery(
            "INSERT INTO mouvement_stock (id_produit, date_mouvement, type, quantite) VALUES
             (1, '2026-09-01 08:00:00', 'entree', 10),
             (1, '2026-10-01 08:00:00', 'sortie', 3)"
        );

        return $db;
    }

    public function testGetAllWithDetailsReturnsCategoryCurrentPriceAndStock(): void
    {
        $produits = (new Produit($this->createDatabase()))->getAllWithDetails();

        $this->assertCount(2, $produits);

        $premier = $produits[0];
        $this->assertInstanceOf(Collection::class, $premier);
        $this->assertSame('Crème hydratante', $premier['nom']);
        $this->assertSame('Soins du visage', $premier['categorie']);
        $this->assertSame(28000, $premier['prix']);
        $this->assertSame(7, $premier['stock']);
    }

    public function testGetAllWithDetailsHandlesProductsWithoutPriceOrStock(): void
    {
        $produits = (new Produit($this->createDatabase()))->getAllWithDetails();

        $second = $produits[1];
        $this->assertInstanceOf(Collection::class, $second);
        $this->assertNull($second['prix']);
        $this->assertSame(0, $second['stock']);
        $this->assertSame(0, $second['actif']);
    }

    public function testGetPrixActuelReturnsLatestPriceOrNull(): void
    {
        $produit = new Produit($this->createDatabase());

        $this->assertSame(28000, $produit->getPrixActuel(1));
        $this->assertNull($produit->getPrixActuel(2));
    }

    public function testTrashRestorePreservesThePreviousActiveState(): void
    {
        $db = $this->createDatabase();
        $produits = new Produit($db);
        $produits->delete(1);
        $produits->delete(2);

        $this->assertSame(2, $produits->countDeleted());
        $trashed = $produits->searchDeleted(10, 0);
        $this->assertCount(2, $trashed);
        $dependencies = [];
        foreach ($trashed as $trashedProduct) {
            $dependencies[(int) $trashedProduct['id']] = (int) $trashedProduct['has_dependencies'];
        }
        $this->assertSame(1, $dependencies[1]);
        $this->assertSame(0, $dependencies[2]);
        $deleted = $produits->getDeletedById(1);
        $this->assertInstanceOf(Collection::class, $deleted);
        $this->assertSame(1, (int) $deleted['deleted_actif']);
        $this->assertTrue($produits->restore(1));
        $this->assertTrue($produits->restore(2));
        $this->assertSame(1, (int) $db->fetchField('SELECT actif FROM produit WHERE id = 1'));
        $this->assertSame(0, (int) $db->fetchField('SELECT actif FROM produit WHERE id = 2'));
        $this->assertSame(0, $produits->countDeleted());
    }

    public function testPermanentDeletionRequiresTrashAndNoHistoryReferences(): void
    {
        $db = $this->createDatabase();
        $produits = new Produit($db);
        $produits->delete(1);
        $produits->delete(2);
        $db->runQuery("INSERT INTO prix_produit (id_produit, prix, date_prix_produit) VALUES (2, 12000, '2026-12-01')");

        $this->assertFalse($produits->permanentlyDelete(1));
        $this->assertNotNull($produits->getDeletedById(1));
        $this->assertTrue($produits->permanentlyDelete(2));
        $this->assertNull($produits->getDeletedById(2));
        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM prix_produit WHERE id_produit = 2'));
        $this->assertFalse($produits->permanentlyDelete(2));
    }

    public function testCreateInsertsProductAndInitialPrice(): void
    {
        $db = $this->createDatabase();
        $produit = new Produit($db);

        $id = $produit->create([
            'nom' => 'Sérum vitamine C',
            'description' => 'Sérum éclat',
            'id_categorie' => 1,
            'image_path' => 'uploads/produits/serum.jpg',
            'actif' => 1,
            'stock_alerte' => 4,
        ], 45000);

        $this->assertSame(3, $id);

        $row = $produit->getById($id);
        $this->assertInstanceOf(Collection::class, $row);
        $this->assertSame('Sérum vitamine C', $row['nom']);
        $this->assertSame('uploads/produits/serum.jpg', $row['image_path']);
        $this->assertSame(4, $row['stock_alerte']);
        $this->assertSame(45000, $produit->getPrixActuel($id));

        $prix = $db->fetchRow('SELECT COUNT(*) AS total FROM prix_produit WHERE id_produit = ?', [$id]);
        $this->assertInstanceOf(Collection::class, $prix);
        $this->assertSame(1, (int) $prix['total']);
    }

    public function testUpdateChangesFieldsAndAppendsNewPrice(): void
    {
        $db = $this->createDatabase();
        $produit = new Produit($db);

        $produit->update(1, [
            'nom' => 'Crème hydratante enrichie',
            'description' => null,
            'id_categorie' => 2,
            'image_path' => 'uploads/produits/creme.jpg',
            'actif' => 1,
            'stock_alerte' => 8,
        ], 30000);

        $row = $produit->getById(1);
        $this->assertInstanceOf(Collection::class, $row);
        $this->assertSame('Crème hydratante enrichie', $row['nom']);
        $this->assertNull($row['description']);
        $this->assertSame(2, $row['id_categorie']);
        $this->assertSame(8, $row['stock_alerte']);
        $this->assertSame(30000, $produit->getPrixActuel(1));

        $prix = $db->fetchRow('SELECT COUNT(*) AS total FROM prix_produit WHERE id_produit = 1');
        $this->assertInstanceOf(Collection::class, $prix);
        $this->assertSame(3, (int) $prix['total']);
    }

    public function testUpdateDoesNotDuplicateUnchangedPrice(): void
    {
        $db = $this->createDatabase();
        $produit = new Produit($db);

        $produit->update(1, [
            'nom' => 'Crème hydratante',
            'description' => 'Crème légère',
            'id_categorie' => 1,
            'image_path' => null,
            'actif' => 1,
            'stock_alerte' => 5,
        ], 28000);

        $prix = $db->fetchRow('SELECT COUNT(*) AS total FROM prix_produit WHERE id_produit = 1');
        $this->assertInstanceOf(Collection::class, $prix);
        $this->assertSame(2, (int) $prix['total']);
        $this->assertSame(28000, $produit->getPrixActuel(1));
    }

    public function testUpdateWithNullPriceKeepsCurrentPrice(): void
    {
        $produit = new Produit($this->createDatabase());

        $produit->update(1, [
            'nom' => 'Crème hydratante',
            'description' => 'Crème légère',
            'id_categorie' => 1,
            'image_path' => null,
            'actif' => 1,
            'stock_alerte' => 5,
        ], null);

        $this->assertSame(28000, $produit->getPrixActuel(1));
    }

    public function testSetActifTogglesProduct(): void
    {
        $produit = new Produit($this->createDatabase());

        $produit->setActif(1, false);
        $row = $produit->getById(1);

        $this->assertInstanceOf(Collection::class, $row);
        $this->assertSame(0, $row['actif']);
    }

    public function testHasDependenciesDetectsStockOrOrderReferences(): void
    {
        $db = $this->createDatabase();
        $produit = new Produit($db);

        $this->assertTrue($produit->hasDependencies(1));
        $this->assertFalse($produit->hasDependencies(2));

        $db->runQuery('INSERT INTO commande_fille (id_commande, id_produit, qte, prix) VALUES (1, 2, 1, 28000)');
        $this->assertTrue($produit->hasDependencies(2));
    }

    public function testDeleteMarksProductDeletedAndPreservesPrices(): void
    {
        $db = $this->createDatabase();
        $produit = new Produit($db);

        $produit->delete(1);

        $this->assertNull($produit->getById(1));

        $prix = $db->fetchRow('SELECT COUNT(*) AS total FROM prix_produit WHERE id_produit = 1');
        $this->assertInstanceOf(Collection::class, $prix);
        $this->assertSame(2, (int) $prix['total']);
        $deletedAt = $db->fetchField('SELECT deleted_at FROM produit WHERE id = 1');
        $this->assertNotEmpty($deletedAt);
        $this->assertSame(0, (int) $db->fetchField('SELECT actif FROM produit WHERE id = 1'));
    }

    public function testGetStockSumsEntriesAndExits(): void
    {
        $produit = new Produit($this->createDatabase());

        $this->assertSame(7, $produit->getStock(1));
        $this->assertSame(0, $produit->getStock(2));
    }

    public function testSearchWithDetailsFiltersByKeywordCategoryAndStatus(): void
    {
        $produit = new Produit($this->createDatabase());

        $this->assertCount(1, $produit->searchWithDetails(['recherche' => 'hydratante']));
        $this->assertCount(2, $produit->searchWithDetails(['recherche' => 'soins']));
        $this->assertCount(2, $produit->searchWithDetails(['categorie' => 1]));
        $this->assertCount(1, $produit->searchWithDetails(['statut' => 'inactif']));
        $this->assertCount(0, $produit->searchWithDetails(['recherche' => 'introuvable']));
    }

    public function testDeletedProductsAreExcludedFromBackofficeSearch(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO produit (id, nom, id_categorie, actif, deleted_at) VALUES (3, 'Archivé', 1, 0, '2026-12-11 10:00:00')");
        $produit = new Produit($db);

        $this->assertSame(2, $produit->countWithDetails());
        $this->assertCount(2, $produit->searchWithDetails());
        $this->assertNull($produit->getById(3));
    }

    public function testSearchWithDetailsFiltersLowStockAndPaginates(): void
    {
        $produit = new Produit($this->createDatabase());

        // Product 2 has stock 0 and threshold 0; product 1 has 7 > 5.
        $lowStock = $produit->searchWithDetails(['stock_faible' => 1]);
        $this->assertCount(1, $lowStock);
        $this->assertSame('Produit retiré', $lowStock[0]['nom']);
        $this->assertSame(1, $produit->countWithDetails(['stock_faible' => 1]));

        $page = $produit->searchWithDetails([], 1, 1);
        $this->assertCount(1, $page);
        $this->assertSame('Produit retiré', $page[0]['nom']);
        $this->assertSame(2, $produit->countWithDetails());
    }
}
