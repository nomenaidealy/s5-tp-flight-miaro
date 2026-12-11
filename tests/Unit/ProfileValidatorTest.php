<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validation\ProfileValidator;
use PHPUnit\Framework\TestCase;

class ProfileValidatorTest extends TestCase
{
    private ProfileValidator $validator;
    private string $hash;

    protected function setUp(): void
    {
        $this->validator = new ProfileValidator();
        $this->hash      = password_hash('Miaro2026!', PASSWORD_DEFAULT);
    }

    private function taken(): \Closure
    {
        return static fn (string $email): bool => $email === 'veto@miaro.mg';
    }

    private function password(array $override = []): array
    {
        return $this->validator->validatePassword($override + [
            'current_password'     => 'Miaro2026!',
            'new_password'         => 'nouveau123',
            'new_password_confirm' => 'nouveau123',
        ], $this->hash);
    }

    public function testValidProfilePasses(): void
    {
        $r = $this->validator->validateProfile(['name' => ' Fanja ', 'email' => 'Fanja@Miaro.mg'], $this->taken());

        $this->assertSame([], $r['errors']);
        $this->assertSame(['name' => 'Fanja', 'email' => 'fanja@miaro.mg'], $r['data']);
    }

    public function testEmailAlreadyUsedIsRejected(): void
    {
        $r = $this->validator->validateProfile(['name' => 'Fanja', 'email' => 'veto@miaro.mg'], $this->taken());

        $this->assertArrayHasKey('email', $r['errors']);
    }

    public function testRoleIsNotPartOfTheProfile(): void
    {
        $r = $this->validator->validateProfile(['name' => 'Fanja', 'email' => 'fanja@miaro.mg', 'role' => 'admin'], $this->taken());

        $this->assertArrayNotHasKey('role', $r['data']);
    }

    public function testForgedValuesAreRejectedWithoutError(): void
    {
        $r = $this->validator->validateProfile(['name' => ['x'], 'email' => ['y']], $this->taken());

        $this->assertArrayHasKey('name', $r['errors']);
        $this->assertArrayHasKey('email', $r['errors']);
    }

    public function testValidPasswordChangePasses(): void
    {
        $this->assertSame([], $this->password()['errors']);
    }

    public function testWrongCurrentPasswordIsRejected(): void
    {
        $this->assertArrayHasKey('current_password', $this->password(['current_password' => 'faux'])['errors']);
    }

    public function testNewPasswordTooShort(): void
    {
        $r = $this->password(['new_password' => 'court', 'new_password_confirm' => 'court']);

        $this->assertArrayHasKey('new_password', $r['errors']);
    }

    public function testNewPasswordMustDiffer(): void
    {
        $r = $this->password(['new_password' => 'Miaro2026!', 'new_password_confirm' => 'Miaro2026!']);

        $this->assertArrayHasKey('new_password', $r['errors']);
    }

    public function testConfirmationMustMatch(): void
    {
        $this->assertArrayHasKey('new_password_confirm', $this->password(['new_password_confirm' => 'autre1234'])['errors']);
    }
}