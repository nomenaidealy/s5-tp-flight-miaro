<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UserModel;
use App\Utils\Auth;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthTest extends TestCase
{
    private UserModel $users;
    private Session $session;

    protected function setUp(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        DatabaseSetup::run($db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
        $this->users = new UserModel($db);
        $this->session = new Session(['start_session' => false, 'save_path' => sys_get_temp_dir()]);
    }

    private function vet(): array
    {
        return $this->users->findByEmail('veto@miaro.mg');
    }

    public function testAuthUserAfterLogin(): void
    {
        $auth = new Auth($this->session, $this->users);
        $auth->login($this->vet());

        $this->assertTrue($auth->check());
        $this->assertTrue($auth->hasRole('manager'));
        $this->assertTrue($auth->hasRole('user', 'manager'));
        $this->assertFalse($auth->hasRole('admin'));
    }

    public function testDeactivatedUserIsLoggedOut(): void
    {
        (new Auth($this->session, $this->users))->login($this->vet());
        $this->users->setAccess((int) $this->vet()['id'], 'manager', false);

        $auth = new Auth($this->session, $this->users);

        $this->assertNull($auth->user());
        $this->assertFalse($auth->check());
    }

    public function testLogoutForgetsUser(): void
    {
        $auth = new Auth($this->session, $this->users);
        $auth->login($this->vet());
        $auth->logout();

        $this->assertFalse($auth->check());
        $this->assertFalse((new Auth($this->session, $this->users))->check());
    }

    public function testVisitorIsNotLoggedIn(): void
    {
        $auth = new Auth($this->session, $this->users);

        $this->assertNull($auth->user());
        $this->assertFalse($auth->hasRole('user'));
    }
}