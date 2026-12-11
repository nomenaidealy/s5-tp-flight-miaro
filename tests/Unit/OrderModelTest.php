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

    /** Filtres vides : à compléter selon le test. */
    private function filters(array $override = []): array
    {
        return $override + ['q' => '', 'status' => '', 'from' => '', 'to' => ''];
    }

    public function testSearchFiltersByStatus(): void
    {
        $r = $this->model->search($this->filters(['status' => 'done']), 'visit_date DESC', 1);

        $this->assertSame(3, $r['total']);
    }

    public function testSearchByCustomerName(): void
    {
        $r = $this->model->search($this->filters(['q' => 'Rakoto']), 'visit_date DESC', 1);

        $this->assertGreaterThan(0, $r['total']);
        foreach ($r['items'] as $order) {
            $this->assertStringContainsString('Rakoto', $order['customer_name']);
        }
    }

    public function testSearchDateRangeSwapsInvertedDates(): void
    {
        $from = date('Y-m-d', strtotime('-10 days'));
        $to   = date('Y-m-d');

        $normal   = $this->model->search($this->filters(['from' => $from, 'to' => $to]), 'id ASC', 1)['total'];
        $inverted = $this->model->search($this->filters(['from' => $to, 'to' => $from]), 'id ASC', 1)['total'];

        $this->assertGreaterThan(0, $normal);
        $this->assertSame($normal, $inverted);
    }

    public function testSortByTotalIsGlobal(): void
    {
        $max = max(array_map(static fn (array $o): int => (int) $o['total'], $this->model->all()));

        $r = $this->model->search($this->filters(), 'total DESC', 1, 5);

        $this->assertSame($max, (int) $r['items'][0]['total']);
        $this->assertSame(4, $r['pages']);
    }

    public function testPercentIsSearchedLiterally(): void
    {
        $this->assertSame(0, $this->model->search($this->filters(['q' => '%']), 'id ASC', 1)['total']);
    }

    public function testPageIsClampedToLastPage(): void
    {
        $this->assertSame(4, $this->model->search($this->filters(), 'id ASC', 99, 5)['page']);
    }

    public function testTotalsMatchSearchCount(): void
    {
        $filters = $this->filters(['status' => 'paid']);

        $totals = $this->model->totals($filters);
        $search = $this->model->search($filters, 'id ASC', 1, 100);

        $this->assertSame($search['total'], $totals['count']);
    }

    public function testTotalsAmountIsSumOfLines(): void
    {
        $search = $this->model->search($this->filters(['status' => 'paid']), 'id ASC', 1, 100);
        $sum = array_sum(array_map(static fn (array $o): int => (int) $o['total'], $search['items']));

        $this->assertSame($sum, $this->model->totals($this->filters(['status' => 'paid']))['amount']);
    }

    public function testRevenueByDayFillsEmptyDays(): void
    {
        $points = $this->model->revenueByPeriod('2030-01-01', '2030-01-07', 'day');

        $this->assertCount(7, $points);
        $this->assertSame(['period' => '2030-01-01', 'amount' => 0], $points[0]);
    }

    public function testRevenueByMonth(): void
    {
        $points = $this->model->revenueByPeriod('2026-01-15', '2026-12-10', 'month');

        $this->assertCount(12, $points);
        $this->assertSame('2026-01', $points[0]['period']);
        $this->assertSame('2026-12', $points[11]['period']);
    }

    public function testChartSumEqualsPaidTotal(): void
    {
        $from = date('Y-m-d', strtotime('-60 days'));
        $to   = date('Y-m-d');

        $points = $this->model->revenueByPeriod($from, $to, 'day');
        $paid   = $this->model->totals($this->filters(['status' => 'paid', 'from' => $from, 'to' => $to]));

        $this->assertSame($paid['amount'], array_sum(array_column($points, 'amount')));
    }

    public function testCancelledOrdersAreNotRevenue(): void
    {
        $before = $this->model->totals($this->filters(['status' => 'paid']))['amount'];

        $this->db->exec("UPDATE orders SET status = 'cancelled' WHERE id = (SELECT id FROM orders WHERE status = 'paid' LIMIT 1)");

        $this->assertLessThan($before, $this->model->totals($this->filters(['status' => 'paid']))['amount']);
    }

    public function testRevenueByCategorySumEqualsPaidTotal(): void
    {
        $rows = $this->model->revenueByCategory('2025-01-01', '2026-12-31');
        $paid = $this->model->totals($this->filters(['status' => 'paid', 'from' => '2025-01-01', 'to' => '2026-12-31']));

        $this->assertCount(4, $rows);
        $this->assertSame($paid['amount'], array_sum(array_column($rows, 'amount')));
        $this->assertGreaterThanOrEqual($rows[1]['amount'], $rows[0]['amount']); // triées par montant décroissant
    }

    public function testRevenueByCategoryKeepsEmptyCategories(): void
    {
        $rows = $this->model->revenueByCategory('2030-01-01', '2030-01-31');

        $this->assertCount(4, $rows);
        $this->assertSame([0, 0, 0, 0], array_column($rows, 'amount'));
    }
}