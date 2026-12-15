<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;
use flight\database\SimplePdo;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class UtilisateurModelTest extends TestCase
{
    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery(
            "CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                numero TEXT,
                role TEXT NOT NULL DEFAULT 'client',
                email_verified_at TEXT
            )"
        );
        $db->runQuery(
            "INSERT INTO utilisateur (id, nom, email, mot_de_passe, numero, role) VALUES
             (1, 'Admine', 'admin@aesthetica.mg', 'hash', '0340000001', 'admin'),
             (2, 'Miora Rabe', 'miora@example.com', 'hash', NULL, 'client')"
        );

        return $db;
    }

    public function testUpdateRoleChangesUserRole(): void
    {
        $model = new UtilisateurModel($this->createDatabase());

        $this->assertTrue($model->updateRole(2, 'gestionnaire'));

        $utilisateur = $model->getById(2);
        $this->assertInstanceOf(Collection::class, $utilisateur);
        $this->assertSame('gestionnaire', $utilisateur['role']);
    }

    public function testUpdateRoleRejectsUnknownRole(): void
    {
        $db = $this->createDatabase();
        $model = new UtilisateurModel($db);

        $this->assertFalse($model->updateRole(2, 'superadmin'));

        $utilisateur = $model->getById(2);
        $this->assertInstanceOf(Collection::class, $utilisateur);
        $this->assertSame('client', $utilisateur['role']);
    }

    public function testSearchFiltersByKeywordAndRole(): void
    {
        $model = new UtilisateurModel($this->createDatabase());

        $byName = $model->search(['recherche' => 'Miora']);
        $this->assertCount(1, $byName);
        $this->assertSame('Miora Rabe', $byName[0]['nom']);

        $byEmail = $model->search(['recherche' => 'admin@aesthetica.mg']);
        $this->assertCount(1, $byEmail);

        $byRole = $model->search(['role' => 'client']);
        $this->assertCount(1, $byRole);
        $this->assertSame('client', $byRole[0]['role']);

        $this->assertSame(1, $model->countSearch(['role' => 'admin']));
        $this->assertSame(0, $model->countSearch(['recherche' => 'introuvable']));
    }

    public function testSearchPaginates(): void
    {
        $model = new UtilisateurModel($this->createDatabase());

        $page = $model->search([], 1, 1);
        $this->assertCount(1, $page);
        $this->assertSame('Miora Rabe', $page[0]['nom']);
        $this->assertSame(2, $model->countSearch());
    }

    public function testNewAccountsAreCreatedWithVerifiedEmail(): void
    {
        $model = new UtilisateurModel($this->createDatabase());
        $model->create('Camille Laurent', 'camille@example.test', 'password-hash');

        $user = $model->getByEmail('camille@example.test');
        $this->assertInstanceOf(Collection::class, $user);
        $this->assertNotEmpty($user['email_verified_at']);
    }
}
