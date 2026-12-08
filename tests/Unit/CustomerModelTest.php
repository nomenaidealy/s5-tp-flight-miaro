<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\CustomerModel;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class CustomerModelTest extends TestCase
{
    private SimplePdo $db;
    private CustomerModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        DatabaseSetup::run($this->db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
        $this->model = new CustomerModel($this->db);
    }

    public function testPaginateReturnsTenPerPage(): void
    {
        $r = $this->model->paginate('', 'last_name', 'asc', 1);
        $this->assertCount(10, $r['items']);
        $this->assertSame(24, $r['total']);
        $this->assertSame(3, $r['pages']);
    }

    public function testPaginateClampsPage(): void
    {
        $this->assertSame(3, $this->model->paginate('', 'last_name', 'asc', 999)['page']);
        $this->assertSame(1, $this->model->paginate('', 'last_name', 'asc', -1)['page']);
    }

    public function testSearchFiltersByNameOrPhone(): void
    {
        $r = $this->model->paginate('Rakoto', 'last_name', 'asc', 1);
        $this->assertNotEmpty($r['items']);
        foreach ($r['items'] as $item) {
            $this->assertStringContainsString('Rakoto', $item['last_name']);
        }

        $r = $this->model->paginate('0341122334', 'last_name', 'asc', 1);
        $this->assertCount(1, $r['items']);
    }

    public function testUnknownSortFallsBackToName(): void
    {
        $r = $this->model->paginate('', 'x;DROP TABLE customers', 'asc', 1);
        $names = array_column($r['items'], 'last_name');
        $sorted = $names;
        sort($sorted, SORT_STRING | SORT_FLAG_CASE);
        $this->assertSame($sorted, $names);
        // la table existe toujours
        $this->assertSame(24, $this->model->paginate('', 'last_name', 'asc', 1)['total']);
    }

    public function testFindIgnoresDeletedCustomer(): void
    {
        $this->assertNull($this->model->find(25));
    }

    public function testCreateThenFind(): void
    {
        $id = $this->model->create([
            'last_name' => 'Randria', 'first_name' => 'Soa',
            'phone' => '0321234567', 'email' => null, 'address' => 'Antsirabe',
        ]);
        $c = $this->model->find($id);
        $this->assertSame('Randria', $c['last_name']);
        $this->assertSame('Soa', $c['first_name']);
        $this->assertSame('0321234567', $c['phone']);
        $this->assertNull($c['email']);
        $this->assertSame('Antsirabe', $c['address']);
    }

    public function testSoftDeleteHidesCustomerAndOrphanAnimals(): void
    {
        $this->model->softDelete(6);
        $this->assertNull($this->model->find(6));
        $deletedAt = $this->db->fetchField('SELECT deleted_at FROM animals WHERE id = 6');
        $this->assertNotNull($deletedAt);
    }

    public function testSoftDeleteKeepsCoOwnedAnimal(): void
    {
        $this->model->softDelete(2);
        $deletedAt = $this->db->fetchField('SELECT deleted_at FROM animals WHERE id = 1');
        $this->assertNull($deletedAt);
    }
}