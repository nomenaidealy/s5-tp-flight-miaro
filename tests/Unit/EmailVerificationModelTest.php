<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\EmailVerificationModel;
use App\Utils\DatabaseSetup;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class EmailVerificationModelTest extends TestCase
{
    private SimplePdo $db;
    private EmailVerificationModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        DatabaseSetup::run($this->db, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
        $this->model = new EmailVerificationModel($this->db);
        // Compte 4 (Mamy) : on le considère comme non vérifié
        $this->db->runQuery('UPDATE users SET email_verified_at = NULL WHERE id = 4');
    }

    private function user(int $id): array
    {
        return $this->db->runQuery('SELECT * FROM users WHERE id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
    }

    public function testTokenIsStoredHashed(): void
    {
        $token = $this->model->create(4, 'mamy.r@gmail.com');
        $this->assertSame(hash('sha256', $token), $this->db->fetchField('SELECT token_hash FROM email_verifications'));
    }

    public function testConfirmSetsVerifiedAt(): void
    {
        $token = $this->model->create(4, 'mamy.r@gmail.com');
        $this->assertTrue($this->model->confirm($this->model->findValid($token)));
        $this->assertNotNull($this->user(4)['email_verified_at']);
    }

    public function testEmailChangesOnlyAfterConfirmation(): void
    {
        $token = $this->model->create(2, 'Fanja.Nouvelle@miaro.mg');
        $this->assertSame('accueil@miaro.mg', $this->user(2)['email']);
        $this->assertSame('fanja.nouvelle@miaro.mg', $this->model->pendingEmail(2));

        $this->model->confirm($this->model->findValid($token));
        $this->assertSame('fanja.nouvelle@miaro.mg', $this->user(2)['email']);
        $this->assertNull($this->model->pendingEmail(2));
    }

    public function testExpiredOrUsedTokenRefused(): void
    {
        $token = $this->model->create(4, 'mamy.r@gmail.com');
        $this->model->confirm($this->model->findValid($token));
        $this->assertNull($this->model->findValid($token)); // déjà utilisé

        $expired = $this->model->create(2, 'autre@miaro.mg');
        $this->db->runQuery("UPDATE email_verifications SET expires_at = datetime('now', '-1 minute')");
        $this->assertNull($this->model->findValid($expired));
    }

    public function testNewTokenCancelsPreviousOne(): void
    {
        $first  = $this->model->create(4, 'mamy.r@gmail.com');
        $second = $this->model->create(4, 'mamy.r@gmail.com');
        $this->assertNull($this->model->findValid($first));
        $this->assertNotNull($this->model->findValid($second));
    }

    public function testNewEmailAlreadyTakenRefused(): void
    {
        $token = $this->model->create(2, 'nouvelle@miaro.mg');
        // Entre-temps, un autre compte a pris cette adresse
        $this->db->runQuery("UPDATE users SET email = 'nouvelle@miaro.mg' WHERE id = 1");

        $this->assertFalse($this->model->confirm($this->model->findValid($token)));
        $this->assertSame('accueil@miaro.mg', $this->user(2)['email']);
        $this->assertNull($this->model->findValid($token));
    }

    public function testResendLimitedToThreePerHour(): void
    {
        for ($i = 0; $i < EmailVerificationModel::MAX_PER_HOUR; $i++) {
            $this->assertTrue($this->model->canResend(4));
            $this->model->create(4, 'mamy.r@gmail.com');
        }
        $this->assertFalse($this->model->canResend(4));
    }
}