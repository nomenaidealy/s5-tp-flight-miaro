<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\OrderModel;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class OrderModelTest extends TestCase
{
    private SimplePdo $db;
    private OrderModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        DatabaseSetup::run($this->db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
        $this->model = new OrderModel($this->db);
    }

    public function testAllReturnsTotalsComputedFromLines(): void
    {
        $orders = array_column($this->model->all(), null, 'id');

        $this->assertCount(20, $orders);
        $this->assertSame(55000, (int) $orders[1]['total']); // 20 000 + 35 000
        $this->assertSame('Rakoto Jean', $orders[1]['customer_name']);
    }

    public function testCreateCopiesCurrentPrices(): void
    {
        $id = $this->model->create(1, 2, '2026-12-08', [['product_id' => 1, 'quantity' => 2]]);

        $order = $this->model->find($id);
        $this->assertSame('open', $order['status']);
        $this->assertSame(40000, (int) $order['total']);
        $this->assertSame(20000, (int) $this->model->lines($id)[0]['unit_price']);
    }

    public function testUpdateKeepsPriceOfExistingLine(): void
    {
        $id = $this->model->create(1, 2, '2026-12-08', [['product_id' => 1, 'quantity' => 1]]);
        $lineId = (int) $this->model->lines($id)[0]['id'];

        $this->db->exec('UPDATE products SET unit_price = 99999 WHERE id = 1');
        $this->model->update($id, 1, '2026-12-08', [['id' => $lineId, 'product_id' => 1, 'quantity' => 3]]);

        $this->assertSame(60000, (int) $this->model->find($id)['total']); // 3 × 20 000, pas 99 999
    }

    public function testChangingProductOfLineCopiesNewPrice(): void
    {
        $id = $this->model->create(1, 2, '2026-12-08', [['product_id' => 1, 'quantity' => 1]]);
        $lineId = (int) $this->model->lines($id)[0]['id'];

        $this->model->update($id, 1, '2026-12-08', [['id' => $lineId, 'product_id' => 5, 'quantity' => 1]]);

        $this->assertSame(35000, (int) $this->model->lines($id)[0]['unit_price']);
    }

    public function testUpdateAddsAndRemovesLines(): void
    {
        $id = $this->model->create(1, 2, '2026-12-08', [['product_id' => 1, 'quantity' => 1]]);

        $this->model->update($id, 1, '2026-12-08', [['id' => null, 'product_id' => 4, 'quantity' => 1]]);

        $lines = $this->model->lines($id);
        $this->assertCount(1, $lines);
        $this->assertSame(4, (int) $lines[0]['product_id']);
    }

    public function testUpdateIgnoresLineOfAnotherOrder(): void
    {
        $foreignLineId = (int) $this->model->lines(1)[0]['id'];
        $totalBefore = (int) $this->model->find(1)['total'];

        $this->model->update(20, 24, '2026-12-08', [['id' => $foreignLineId, 'product_id' => 1, 'quantity' => 9]]);

        $this->assertSame($totalBefore, (int) $this->model->find(1)['total']);
    }

    public function testTransitions(): void
    {
        $this->assertTrue($this->model->canChange('open', 'done'));
        $this->assertTrue($this->model->canChange('done', 'paid'));
        $this->assertFalse($this->model->canChange('paid', 'open'));
        $this->assertFalse($this->model->canChange('cancelled', 'done'));
        $this->assertFalse($this->model->canChange('inconnu', 'done'));
    }

    public function testActiveProductsExcludesInactive(): void
    {
        $ids = array_map('intval', array_column($this->model->activeProducts(), 'id'));

        $this->assertNotContains(3, $ids);
    }
}