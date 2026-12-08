<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validation\ProductValidator;
use PHPUnit\Framework\TestCase;

class ProductValidatorTest extends TestCase
{
    private ProductValidator $validator;
    private \Closure $categoryExists;

    protected function setUp(): void
    {
        $this->validator = new ProductValidator();
        $this->categoryExists = static fn (int $id): bool => $id >= 1 && $id <= 4;
    }

    private function validInput(): array
    {
        return ['name' => 'Vaccin antirabique', 'category_id' => '2', 'unit_price' => '25000', 'is_active' => '1'];
    }

    public function testValidProductPasses(): void
    {
        $r = $this->validator->validate($this->validInput(), $this->categoryExists);

        $this->assertSame([], $r['errors']);
        $this->assertSame(2, $r['data']['category_id']);
        $this->assertSame(25000, $r['data']['unit_price']);
        $this->assertSame(1, $r['data']['is_active']);
    }

    public function testNameIsRequired(): void
    {
        $r = $this->validator->validate(['name' => '   '] + $this->validInput(), $this->categoryExists);

        $this->assertArrayHasKey('name', $r['errors']);
    }

    public function testPriceRejectsDecimalNegativeAndText(): void
    {
        foreach (['12,5', '12.5', '-1', 'abc', '', '10000001'] as $price) {
            $r = $this->validator->validate(['unit_price' => $price] + $this->validInput(), $this->categoryExists);

            $this->assertArrayHasKey('unit_price', $r['errors'], "Le prix « $price » aurait dû être refusé.");
        }
    }

    public static function invalidPrices(): array
    {
        return [['12,5'], ['12.5'], ['-1'], ['abc'], [''], ['10000001']];
    }

    public function testPriceZeroIsAllowed(): void
    {
        $r = $this->validator->validate(['unit_price' => '0'] + $this->validInput(), $this->categoryExists);

        $this->assertSame([], $r['errors']);
        $this->assertSame(0, $r['data']['unit_price']);
    }

    public function testUnknownCategoryIsRejected(): void
    {
        $r = $this->validator->validate(['category_id' => '99'] + $this->validInput(), $this->categoryExists);

        $this->assertArrayHasKey('category_id', $r['errors']);
    }

    public function testUncheckedActiveBecomesZero(): void
    {
        $input = $this->validInput();
        unset($input['is_active']);

        $r = $this->validator->validate($input, $this->categoryExists);

        $this->assertSame(0, $r['data']['is_active']);
    }
}