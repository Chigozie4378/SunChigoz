<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use Modules\Purchases\Domain\PurchaseInput;
use PHPUnit\Framework\TestCase;

final class PurchaseInputTest extends TestCase
{
    public function test_exact_decimal_amount_and_conversion(): void
    {
        self::assertSame('100.13', PurchaseInput::amount('1.000000', '100.125000'));
        self::assertSame('0.00', PurchaseInput::amount('0.000001', '0.000001'));
        self::assertSame('10.00', PurchaseInput::amount('1.000000', '9.999999'));
        self::assertSame('12.000000', PurchaseInput::baseQuantity('0.500000', '24.000000', false));
        self::assertSame('0.125000', PurchaseInput::baseQuantity('0.500000', '0.250000', true));
    }

    public function test_incompatible_base_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::baseQuantity('0.500000', '1.000000', false);
    }

    public function test_overflow_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::amount('9999999999999.999999', '9999999999999.999999');
    }

    public function test_blank_rows_are_ignored_and_identifiers_are_not_numeric_cast(): void
    {
        self::assertSame([['identifier' => '000123', 'quantity' => '2.000000', 'cost' => '5.500000']], PurchaseInput::rows([['identifier' => '', 'quantity' => '', 'cost' => ''], ['identifier' => '000123', 'quantity' => '2', 'cost' => '5.50']]));
    }

    public function test_invalid_partial_row_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::rows([['identifier' => '', 'quantity' => '1', 'cost' => '2']]);
    }
}
