<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AuditLogModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class AuditLogModelTest extends TestCase
{
    public function testRecordsStructuredActionsAndFiltersByActionUserAndDate(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->runQuery("INSERT INTO utilisateur VALUES (1, 'Admin'), (2, 'Client')");
        $db->runQuery('CREATE TABLE audit_log (id INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT, actor_user_id INTEGER, target_user_id INTEGER, target_type TEXT, target_id INTEGER, old_role TEXT, new_role TEXT, occurred_at TEXT)');
        $model = new AuditLogModel($db);
        $model->record('user.role_changed', 1, 2, 'user', 2, 'client', 'gestionnaire');
        $this->assertSame(1, $model->count(['action' => 'user.role_changed', 'user_id' => '2', 'date_from' => date('Y-m-d')]));
        $entry = $model->search(['user_id' => '1'], 20, 0)[0];
        $this->assertSame('client', $entry['old_role']);
        $this->assertArrayNotHasKey('password', $entry);
        $this->assertArrayNotHasKey('token', $entry);
    }

    public function testTrashActionsCanBeRecorded(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->runQuery("INSERT INTO utilisateur VALUES (1, 'Admin')");
        $db->runQuery('CREATE TABLE audit_log (id INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT, actor_user_id INTEGER, target_user_id INTEGER, target_type TEXT, target_id INTEGER, old_role TEXT, new_role TEXT, occurred_at TEXT)');
        $model = new AuditLogModel($db);
        $model->record('product.restored', 1, null, 'product', 20);
        $model->record('product.permanently_deleted', 1, null, 'product', 21);

        $this->assertSame(1, $model->count(['action' => 'product.restored']));
        $this->assertSame(1, $model->count(['action' => 'product.permanently_deleted']));
    }
}
