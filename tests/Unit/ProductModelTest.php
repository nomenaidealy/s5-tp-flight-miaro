<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ProductModel;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class ProductModelTest extends TestCase
{
    private SimplePdo $db;
    private ProductModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        DatabaseSetup::run($this->db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
        $this->model = new ProductModel($this->db);
    }

    public function testAllReturnsProductsWithCategoryName(): void
    {
        $products = $this->model->all();
        $this->assertCount(13, $products);
        foreach ($products as $p) {
            $this->assertNotEmpty($p['category_name']);
        }
    }

    public function testAllIgnoresDeletedProducts(): void
    {
        $this->db->runQuery("UPDATE products SET deleted_at = datetime('now') WHERE id = 1");
        $this->assertCount(12, $this->model->all());
    }

    public function testFindReturnsNullForUnknownOrDeleted(): void
    {
        $this->assertNull($this->model->find(999));
        $this->db->runQuery("UPDATE products SET deleted_at = datetime('now') WHERE id = 1");
        $this->assertNull($this->model->find(1));
    }

    public function testCreateThenFind(): void
    {
        $categoryId = (int) $this->model->categories()[0]['id'];
        $id = $this->model->create([
            'category_id' => $categoryId,
            'name'        => 'Contrôle offert',
            'unit_price'  => 0,
            'is_active'   => 1,
        ]);
        $p = $this->model->find($id);
        $this->assertSame('Contrôle offert', $p['name']);
        $this->assertSame(0, (int) $p['unit_price']);
        $this->assertNotEmpty($p['category_name']);
    }

    public function testUpdateChangesPriceAndCategory(): void
    {
        $categories = $this->model->categories();
        $newCategory = (int) $categories[count($categories) - 1]['id'];

        $this->model->update(1, [
            'category_id' => $newCategory,
            'name'        => 'Produit modifié',
            'unit_price'  => 12345,
            'is_active'   => 0,
        ]);

        $p = $this->model->find(1);
        $this->assertSame(12345, (int) $p['unit_price']);
        $this->assertSame($newCategory, (int) $p['category_id']);
        $this->assertSame('Produit modifié', $p['name']);
        $this->assertSame(0, (int) $p['is_active']);
    }

    public function testSoftDeletedProductLeavesSearchAndActiveProducts(): void
{
    $this->model->softDelete(1);
    $this->assertNull($this->model->find(1));
    $ids = array_column($this->model->all(), 'id');
    $this->assertNotContains(1, array_map('intval', $ids));
    $this->assertContains(1, array_map('intval', array_column($this->model->deleted(), 'id')));
}

    public function testPurgeRefusedWhenUsedOnInvoice(): void
    {
        $this->model->softDelete(1);
        $this->assertGreaterThan(0, $this->model->linesCount(1));
        $this->assertFalse($this->model->purge(1));
        $this->assertNotNull($this->model->findDeleted(1));
    }

    public function testPurgeUnusedProduct(): void
    {
        $this->model->softDelete(3);
        $this->assertSame(0, $this->model->linesCount(3));
        $this->assertTrue($this->model->purge(3));
        $this->assertNull($this->model->findDeleted(3));
    }

    public function testRestoreProduct(): void
    {
        $this->model->softDelete(1);
        $this->model->restore(1);
        $this->assertNotNull($this->model->find(1));
    }
}