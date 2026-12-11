<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\DatabaseSetup;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

class SchemaTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        DatabaseSetup::run($this->pdo, DatabaseSetup::SCHEMA);

        $this->pdo->exec("
            INSERT INTO users (id, name, email, password_hash, role, is_active)
                VALUES (1, 'Dr Rasoa', 'veto@miaro.mg', 'hash', 'manager', 1);
            INSERT INTO customers (id, last_name, phone)
                VALUES (1, 'Rakoto', '0340000001'), (2, 'Rabe', '0330000002');
            INSERT INTO animals (id, name, species) VALUES (1, 'Rex', 'chien');
            INSERT INTO categories (id, name) VALUES (1, 'Vaccins');
            INSERT INTO products (id, category_id, name, unit_price)
                VALUES (1, 1, 'Vaccin antirabique', 25000);
            INSERT INTO orders (id, customer_id, created_by, visit_date)
                VALUES (1, 1, 1, '2026-12-01'), (2, 2, 1, '2026-12-02');
            INSERT INTO animal_owners (animal_id, customer_id, is_primary) VALUES (1, 1, 1);
            INSERT INTO consultations (id, order_id, animal_id, reason) VALUES (1, 1, 1, 'Vaccin');
        ");
    }

    public function testForeignKeysAreEnabled(): void
    {
        $this->assertSame(1, (int) $this->pdo->query('PRAGMA foreign_keys')->fetchColumn());
    }

    public function testAllTablesExist(): void
    {
        $tables = $this->pdo
            ->query("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")
            ->fetchAll(PDO::FETCH_COLUMN);

        $this->assertSame([
            'animal_owners',
            'animals',
            'audit_log',
            'categories',
            'consultations',
            'customers',
            'email_verifications',
            'order_lines',
            'order_status_history',
            'orders',
            'password_reset_requests',
            'password_resets',
            'products',
            'users',
        ], $tables);
    }

    public function testAnimalOwnerMustReferenceExistingCustomer(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec('INSERT INTO animal_owners (animal_id, customer_id) VALUES (1, 999)');
    }

    public function testOnlyOneCurrentPrimaryContactPerAnimal(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec('INSERT INTO animal_owners (animal_id, customer_id, is_primary) VALUES (1, 2, 1)');
    }

    public function testFormerPrimaryContactAllowsNewOne(): void
    {
        $this->pdo->exec("UPDATE animal_owners SET until = '2026-12-05' WHERE customer_id = 1");
        $this->pdo->exec('INSERT INTO animal_owners (animal_id, customer_id, is_primary) VALUES (1, 2, 1)');

        $this->assertSame(2, (int) $this->pdo->query('SELECT COUNT(*) FROM animal_owners')->fetchColumn());
    }

    public function testOrderLineCannotUseConsultationOfAnotherOrder(): void
    {
        $this->expectException(PDOException::class);
        // La consultation 1 appartient à la facture 1, pas à la facture 2.
        $this->pdo->exec('INSERT INTO order_lines (order_id, consultation_id, product_id, quantity, unit_price)
                          VALUES (2, 1, 1, 1, 25000)');
    }

    public function testOrderLineWithoutConsultationIsAllowed(): void
    {
        $this->pdo->exec('INSERT INTO order_lines (order_id, consultation_id, product_id, quantity, unit_price)
                          VALUES (2, NULL, 1, 1, 25000)');

        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM order_lines')->fetchColumn());
    }

    public function testQuantityMustBePositive(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (1, 1, 0, 25000)');
    }

    public function testAnimalExaminedOncePerOrder(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec("INSERT INTO consultations (order_id, animal_id, reason) VALUES (1, 1, 'Contrôle')");
    }

    public function testRoleMustBeKnown(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec("INSERT INTO users (name, email, password_hash, role)
                          VALUES ('X', 'x@miaro.mg', 'hash', 'superadmin')");
    }

    public function testOrderStatusMustBeKnown(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec("INSERT INTO orders (customer_id, created_by, visit_date, status)
                          VALUES (1, 1, '2026-12-03', 'lost')");
    }

    public function testActiveAccountMustHaveRole(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec("INSERT INTO users (name, email, password_hash, is_active)
                          VALUES ('Y', 'y@miaro.mg', 'hash', 1)");
    }

    public function testProductPriceCannotBeNegative(): void
    {
        $this->expectException(\PDOException::class);
        $this->pdo->exec("INSERT INTO products (category_id, name, unit_price) VALUES (1, 'Test', -1)");
    }
}
