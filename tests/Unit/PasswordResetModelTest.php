<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\PasswordResetModel;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class PasswordResetModelTest extends TestCase
{
    private SimplePdo $db;
    private PasswordResetModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        DatabaseSetup::run($this->db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
        $this->model = new PasswordResetModel($this->db);
    }

    public function testTokenIsStoredHashed(): void
    {
        $token  = $this->model->create(2);
        $stored = $this->db->fetchField('SELECT token_hash FROM password_resets');
        $this->assertNotSame($token, $stored);
        $this->assertSame(hash('sha256', $token), $stored);
    }

    public function testValidTokenIsFound(): void
    {
        $token = $this->model->create(2);
        $this->assertNotNull($this->model->findValid($token));
        $this->assertNull($this->model->findValid('inconnu'));
    }

    public function testExpiredTokenIsRefused(): void
    {
        $token = $this->model->create(2);
        $this->db->runQuery("UPDATE password_resets SET expires_at = '2000-01-01 00:00:00'");
        $this->assertNull($this->model->findValid($token));
    }

    public function testUsedTokenIsRefused(): void
    {
        $token = $this->model->create(2);
        $this->model->consume((int) $this->model->findValid($token)['id']);
        $this->assertNull($this->model->findValid($token));
    }

    public function testNewRequestInvalidatesOldToken(): void
    {
        $old = $this->model->create(2);
        $new = $this->model->create(2);
        $this->assertNull($this->model->findValid($old));
        $this->assertNotNull($this->model->findValid($new));
    }

    public function testRateLimitPerEmail(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->assertFalse($this->model->tooManyRequests('a@b.mg', "1.1.1.$i"));
            $this->model->logRequest('a@b.mg', "1.1.1.$i");
        }
        $this->assertTrue($this->model->tooManyRequests('a@b.mg', '9.9.9.9'));
    }
}