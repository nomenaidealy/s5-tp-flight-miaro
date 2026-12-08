<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UserModel;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use PDOException;
use PHPUnit\Framework\TestCase;

class UserModelTest extends TestCase
{
    private UserModel $users;

    protected function setUp(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        DatabaseSetup::run($db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
        $this->users = new UserModel($db);
    }

    public function testFindByEmailIsCaseInsensitive(): void
    {
        $user = $this->users->findByEmail('  VETO@Miaro.mg ');

        $this->assertNotNull($user);
        $this->assertSame('manager', $user['role']);
    }

    public function testCreatedUserIsInactiveWithoutRole(): void
    {
        $id = $this->users->create('Rabe Hery', 'Hery@Mail.mg', password_hash('secret123', PASSWORD_DEFAULT));
        $user = $this->users->find($id);

        $this->assertSame('hery@mail.mg', $user['email']);
        $this->assertSame(0, (int) $user['is_active']);
        $this->assertNull($user['role']);
    }

    public function testCreateRejectsDuplicateEmail(): void
    {
        $this->expectException(PDOException::class);
        $this->users->create('Doublon', 'Accueil@Miaro.mg', 'hash');
    }

    public function testSetAccessActivatesAndSetsRole(): void
    {
        $id = (int) $this->users->findByEmail('mamy.r@gmail.com')['id'];
        $this->users->setAccess($id, 'user', true);
        $user = $this->users->find($id);

        $this->assertSame(1, (int) $user['is_active']);
        $this->assertSame('user', $user['role']);
    }
}