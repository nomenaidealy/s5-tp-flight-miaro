<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AuditLogModel;
use App\Model\UserModel;
use App\Utils\AuditLog;
use App\Utils\Auth;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuditLogTest extends TestCase
{
    private SimplePdo $db;
    private Auth $auth;
    private AuditLog $audit;
    private AuditLogModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        DatabaseSetup::run($this->db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);

        $users       = new UserModel($this->db);
        $this->auth  = new Auth(new Session(['start_session' => false, 'save_path' => sys_get_temp_dir()]), $users);
        $this->model = new AuditLogModel($this->db);
        $this->audit = new AuditLog($this->model, $this->auth);
    }

    private function filters(array $override = []): array
    {
        return $override + ['action' => '', 'user' => 0, 'from' => '', 'to' => ''];
    }

    public function testRecordStoresCurrentUserAndIp(): void
    {
        $_SERVER['REMOTE_ADDR'] = '10.0.0.7';
        $this->auth->login((new UserModel($this->db))->find(1));

        $this->audit->record('customer.delete', 'customer', 5);

        $row = $this->db->query('SELECT * FROM audit_log')->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame(1, (int) $row['user_id']);
        $this->assertSame('customer.delete', $row['action']);
        $this->assertSame(5, (int) $row['target_id']);
        $this->assertSame('10.0.0.7', $row['ip']);
    }

    public function testVisitorIsRecordedWithoutUser(): void
    {
        $this->audit->record('login.failed', 'user', null, 'Adresse saisie : x@y.mg');

        $row = $this->db->query('SELECT user_id FROM audit_log')->fetch(\PDO::FETCH_ASSOC);
        $this->assertNull($row['user_id']);
    }

    public function testSearchFiltersByActionAndUser(): void
    {
        $this->audit->record('login.failed', 'user', 2, null, null);
        $this->audit->record('login.success', 'user', 2, null, 2);
        $this->audit->record('product.delete', 'product', 3, null, 1);

        $this->assertSame(1, $this->model->search($this->filters(['action' => 'login.failed']), 1)['total']);
        $this->assertSame(1, $this->model->search($this->filters(['user' => 1]), 1)['total']);
        $this->assertSame(3, $this->model->search($this->filters(), 1)['total']);
    }

    public function testSearchByDateUsesLocalDays(): void
    {
        $this->audit->record('login.success', 'user', 1, null, 1);
        $today = date('Y-m-d');

        $this->assertSame(1, $this->model->search($this->filters(['from' => $today, 'to' => $today]), 1)['total']);
        $this->assertSame(0, $this->model->search($this->filters(['from' => '2030-01-01']), 1)['total']);
    }

    public function testDetailsAreTruncated(): void
    {
        $this->audit->record('user.access', 'user', 4, str_repeat('x', 500), 3);

        $details = $this->db->query('SELECT details FROM audit_log')->fetchColumn();
        $this->assertSame(255, mb_strlen($details));
    }
}
