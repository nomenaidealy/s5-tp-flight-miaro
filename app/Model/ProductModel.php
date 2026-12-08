<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use App\Utils\Paginator;
use App\Utils\ListParams;

class ProductModel
{
    public const SORTS = ['name' => 'p.name', 'category' => 'c.name', 'price' => 'p.unit_price'];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** Produits non supprimés avec le nom de leur catégorie. */
    public function all(): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL
             ORDER BY c.name, p.name'
        );
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->runQuery(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id]
        );
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function categories(): array
    {
        return $this->db->fetchAll('SELECT id, name FROM categories ORDER BY name');
    }

    public function categoryExists(int $id): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM categories WHERE id = ?',
            [$id]
        ) > 0;
    }

    public function create(array $data): int
    {
        $this->db->runQuery(
            'INSERT INTO products (category_id, name, unit_price, is_active)
             VALUES (?, ?, ?, ?)',
            [
                $data['category_id'],
                $data['name'],
                $data['unit_price'],
                $data['is_active'] ?? 1,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->db->runQuery(
            'UPDATE products
             SET category_id = ?, name = ?, unit_price = ?, is_active = ?
             WHERE id = ? AND deleted_at IS NULL',
            [
                $data['category_id'],
                $data['name'],
                $data['unit_price'],
                $data['is_active'] ?? 1,
                $id,
            ]
        );
    }

    public function search(array $filters, string $orderBy, int $page, int $perPage = 20): array
    {
        $where  = ['p.deleted_at IS NULL'];
        $params = [];

        if ($filters['q'] !== '') {
            $where[]  = "p.name LIKE ? ESCAPE '\\'";
            $params[] = ListParams::like($filters['q']);
        }
        if ($filters['category'] > 0) {
            $where[]  = 'p.category_id = ?';
            $params[] = $filters['category'];
        }
        if ($filters['state'] !== '') {
            $where[]  = 'p.is_active = ?';
            $params[] = $filters['state'] === 'active' ? 1 : 0;
        }

        return Paginator::paginate(
            $this->db,
            'p.*, c.name AS category_name',
            'FROM products p JOIN categories c ON c.id = p.category_id',
            $where,
            $params,
            $orderBy . ', p.id',
            $page,
            $perPage
        );
    }
}
