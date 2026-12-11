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

    public function testDeletedListsOnlySoftDeleted(): void
    {
        $ids = array_map('intval', array_column($this->model->deleted(), 'id'));

        $this->assertSame([25], $ids);
    }

    public function testPurgeRefusesActiveCustomer(): void
    {
        $this->assertFalse($this->model->purge(2));
        $this->assertNotNull($this->model->find(2));
    }

    public function testPurgeRefusedWhenCustomerHasOrders(): void
    {
        $this->model->softDelete(1);

        $this->assertFalse($this->model->purge(1));
        $this->assertNotNull($this->model->findDeleted(1));
        $this->assertSame(2, $this->model->ordersCount(1));
    }

    public function testPurgeRemovesCustomerAndOrphanAnimals(): void
    {
        $this->assertTrue($this->model->purge(25));

        $this->assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM customers WHERE id = 25')->fetchColumn());
        $this->assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM animals WHERE id = 30')->fetchColumn());
    }

    public function testPurgeKeepsAnimalWithAnotherOwner(): void
    {
        $this->db->exec("INSERT INTO customers (id, last_name, phone, deleted_at) VALUES (90, 'Test', '0340000000', datetime('now'))");
        $this->db->exec("INSERT INTO animals (id, name, species) VALUES (90, 'Solo', 'chat'), (91, 'Partage', 'chien')");
        $this->db->exec('INSERT INTO animal_owners (animal_id, customer_id, is_primary) VALUES (90, 90, 1), (91, 90, 0), (91, 2, 0)');

        $this->assertTrue($this->model->purge(90));

        $this->assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM animals WHERE id = 90')->fetchColumn());
        $this->assertSame(1, (int) $this->db->query('SELECT COUNT(*) FROM animals WHERE id = 91')->fetchColumn());
        $this->assertSame(1, (int) $this->db->query('SELECT COUNT(*) FROM animal_owners WHERE animal_id = 91')->fetchColumn());
    }

    public function testRestoreBringsCustomerBackInSearch(): void
    {
        $this->model->restore(25);

        $this->assertNotNull($this->model->find(25));
        $this->assertGreaterThan(0, $this->model->paginate('Ramanantsoa', 'last_name', 'asc', 1)['total']);
    }

    public function testSuggestNeedsTwoCharacters(): void
    {
        $this->assertSame([], $this->model->suggest(''));
        $this->assertSame([], $this->model->suggest(' r '));
    }

    public function testSuggestMatchesOwnerNameAndListsAnimals(): void
    {
        $rows = $this->model->suggest('Rakoto');
        $this->assertNotEmpty($rows);
        $this->assertLessThanOrEqual(8, count($rows));
        foreach ($rows as $row) {
            $this->assertIsInt($row['id']);
            $this->assertStringContainsStringIgnoringCase('rakoto', $row['name'] . ' ' . $row['animals']);
        }

        $jean = array_values(array_filter($rows, static fn(array $r): bool => $r['phone'] === '0341122334'));
        $this->assertCount(1, $jean);
        $this->assertStringContainsString('Rex', $jean[0]['animals']);
    }

    public function testSuggestMatchesPhone(): void
    {
        $rows = $this->model->suggest('0341122334');
        $this->assertCount(1, $rows);
        $this->assertSame('0341122334', $rows[0]['phone']);
    }

    public function testSuggestMatchesAnimalName(): void
    {
        $rows = $this->model->suggest('Pitchou');
        $this->assertCount(1, $rows);
        $this->assertSame('0341122334', $rows[0]['phone']);
    }

    public function testSuggestTreatsWildcardsLiterally(): void
    {
        $this->assertSame([], $this->model->suggest('%%'));
        $this->assertSame([], $this->model->suggest('__'));
    }

    public function testSuggestIgnoresDeletedCustomers(): void
    {
        $id = $this->model->suggest('0341122334')[0]['id'];
        $this->model->softDelete($id);
        $this->assertSame([], $this->model->suggest('0341122334'));
    }
}