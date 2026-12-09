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

        $db->runQuery("INSERT INTO categorie (id, nom) VALUES (1, 'Soins du visage')");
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
}
