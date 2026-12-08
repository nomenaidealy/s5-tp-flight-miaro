<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validation\OrderValidator;
use PHPUnit\Framework\TestCase;

class OrderValidatorTest extends TestCase
{
    private OrderValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new OrderValidator();
    }

    private function check(array $input, array $allowedLineIds = []): array
    {
        return $this->validator->validate(
            $input,
            fn (int $id): bool => $id === 1,                 // seul le propriétaire 1 existe
            fn (int $id): bool => in_array($id, [1, 2], true), // produits actifs : 1 et 2
            $allowedLineIds
        );
    }

    private function input(array $override = []): array
    {
        return array_merge([
            'customer_id' => '1',
            'visit_date'  => date('Y-m-d'),
            'lines'       => [
                ['id' => '', 'product_id' => '1', 'quantity' => '2'],
            ],
        ], $override);
    }

    public function testValidOrderPasses(): void
    {
        $r = $this->check($this->input());
        $this->assertSame([], $r['errors']);
        $this->assertSame(1, $r['data']['customer_id']);
        $this->assertSame(date('Y-m-d'), $r['data']['visit_date']);
        $this->assertSame(
            [['id' => null, 'product_id' => 1, 'quantity' => 2]],
            $r['data']['lines']
        );
    }

    public function testFutureDateIsRejected(): void
    {
        $r = $this->check($this->input(['visit_date' => date('Y-m-d', strtotime('+1 day'))]));
        $this->assertSame('La date ne peut pas être dans le futur.', $r['errors']['visit_date']);
    }

    public function testImpossibleDateIsRejected(): void
    {
        $r = $this->check($this->input(['visit_date' => '2026-02-30']));
        $this->assertSame('Date invalide.', $r['errors']['visit_date']);
    }

    public function testAtLeastOneLine(): void
    {
        $r = $this->check($this->input(['lines' => []]));
        $this->assertArrayHasKey('lines', $r['errors']);
    }

    public function testEmptyRowsAreIgnored(): void
    {
        $r = $this->check($this->input(['lines' => [
            ['id' => '', 'product_id' => '', 'quantity' => ''],
            ['id' => '', 'product_id' => '2', 'quantity' => '1'],
        ]]));
        $this->assertSame([], $r['errors']);
        $this->assertCount(1, $r['data']['lines']);
        $this->assertSame(2, $r['data']['lines'][0]['product_id']);
    }

    public function testQuantityRejectsZeroNegativeDecimalText(): void
    {
        foreach (['0', '-1', '1.5', 'abc', '1000'] as $bad) {
            $r = $this->check($this->input(['lines' => [
                ['id' => '', 'product_id' => '1', 'quantity' => $bad],
            ]]));
            $this->assertSame(
                'Quantité entre 1 et 999.',
                $r['errors']['lines.0.quantity'] ?? null,
                "La quantité « $bad » doit être refusée."
            );
        }
    }

    public function testInactiveProductIsRejected(): void
    {
        $r = $this->check($this->input(['lines' => [
            ['id' => '', 'product_id' => '3', 'quantity' => '1'],
        ]]));
        $this->assertSame('Choisissez un acte du catalogue.', $r['errors']['lines.0.product_id']);
    }

    public function testForeignLineIdIsRejected(): void
    {
        $lines = [['id' => '99', 'product_id' => '1', 'quantity' => '1']];

        $r = $this->check($this->input(['lines' => $lines]), [10, 11]);
        $this->assertSame('Ligne invalide.', $r['errors']['lines.0.id']);

        $r = $this->check($this->input(['lines' => $lines]), [99]);
        $this->assertArrayNotHasKey('lines.0.id', $r['errors']);
    }

    public function testLinesInputThatIsNotArrayIsRejected(): void
    {
        $r = $this->check($this->input(['lines' => 'abc']));
        $this->assertArrayHasKey('lines', $r['errors']);
        $this->assertSame([], $r['data']['lines']);
    }
}