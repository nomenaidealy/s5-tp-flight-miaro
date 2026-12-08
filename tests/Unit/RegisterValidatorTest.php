<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validation\RegisterValidator;
use PHPUnit\Framework\TestCase;

class RegisterValidatorTest extends TestCase
{
    private RegisterValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new RegisterValidator();
    }

    private function input(array $override = []): array
    {
        return array_merge([
            'name'             => 'Rakoto Jean',
            'email'            => 'Rakoto@Mail.mg',
            'password'         => 'Miaro2026!',
            'password_confirm' => 'Miaro2026!',
        ], $override);
    }

    public function testValidInputHasNoErrors(): void
    {
        $r = $this->validator->validate($this->input());
        $this->assertSame([], $r['errors']);
        $this->assertSame('rakoto@mail.mg', $r['data']['email']);
    }

    public function testNameIsRequired(): void
    {
        $r = $this->validator->validate($this->input(['name' => '  ']));
        $this->assertArrayHasKey('name', $r['errors']);
    }

    public function testInvalidEmailIsRejected(): void
    {
        $r = $this->validator->validate($this->input(['email' => 'rakoto@']));
        $this->assertArrayHasKey('email', $r['errors']);
    }

    public function testShortPasswordIsRejected(): void
    {
        $r = $this->validator->validate($this->input([
            'password' => '1234567', 'password_confirm' => '1234567',
        ]));
        $this->assertArrayHasKey('password', $r['errors']);
    }

    public function testPasswordsMustMatch(): void
    {
        $r = $this->validator->validate($this->input(['password_confirm' => 'Autre2026!']));
        $this->assertArrayHasKey('password_confirm', $r['errors']);
    }

    public function testPasswordIsNotInData(): void
    {
        $r = $this->validator->validate($this->input());
        $this->assertArrayNotHasKey('password', $r['data']);
        $this->assertArrayNotHasKey('password_confirm', $r['data']);
    }
}