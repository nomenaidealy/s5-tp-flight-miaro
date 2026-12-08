<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validation\CustomerValidator;
use PHPUnit\Framework\TestCase;

class CustomerValidatorTest extends TestCase
{
    private CustomerValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new CustomerValidator();
    }

    /** @return array<string, string> */
    private function validInput(): array
    {
        return ['last_name' => 'Rakoto', 'first_name' => 'Jean', 'phone' => '034 11 223 34'];
    }

    public function testValidInputHasNoErrors(): void
    {
        $result = $this->validator->validate($this->validInput());

        $this->assertSame([], $result['errors']);
        $this->assertSame('0341122334', $result['data']['phone']);
    }

    public function testLastNameIsRequired(): void
    {
        $result = $this->validator->validate(['last_name' => '   '] + $this->validInput());

        $this->assertArrayHasKey('last_name', $result['errors']);
    }

    public function testFirstNameIsOptional(): void
    {
        // À Madagascar, certaines personnes n'ont pas de prénom.
        $withoutField = $this->validInput();
        unset($withoutField['first_name']);

        foreach ([$withoutField, ['first_name' => ''] + $this->validInput()] as $input) {
            $result = $this->validator->validate($input);
            $this->assertSame([], $result['errors']);
            $this->assertNull($result['data']['first_name']);
        }
    }

    public function testPhoneIsRequired(): void
    {
        $input = $this->validInput();
        unset($input['phone']);

        $result = $this->validator->validate($input);

        $this->assertArrayHasKey('phone', $result['errors']);
    }

    public function testInternationalPhoneIsNormalized(): void
    {
        $result = $this->validator->validate(['phone' => '+261 34 11 223 34'] + $this->validInput());

        $this->assertSame([], $result['errors']);
        $this->assertSame('0341122334', $result['data']['phone']);
    }

    public function testPhoneMustBeMalagasy(): void
    {
        foreach (['0123456789', '+261123456789', '+33612345678', '03411223'] as $phone) {
            $result = $this->validator->validate(['phone' => $phone] + $this->validInput());
            $this->assertArrayHasKey('phone', $result['errors'], $phone);
        }
    }

    public function testInvalidEmailIsRejected(): void
    {
        $result = $this->validator->validate(['email' => 'rakoto@'] + $this->validInput());

        $this->assertArrayHasKey('email', $result['errors']);
    }

    public function testEmptyOptionalFieldsBecomeNull(): void
    {
        $result = $this->validator->validate(['email' => '', 'address' => '  '] + $this->validInput());

        $this->assertNull($result['data']['email']);
        $this->assertNull($result['data']['address']);
    }

    public function testTooLongLastNameIsRejected(): void
    {
        $result = $this->validator->validate(['last_name' => str_repeat('é', 101)] + $this->validInput());

        $this->assertArrayHasKey('last_name', $result['errors']);
    }
}