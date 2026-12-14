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

    public function test_large_grid_and_exact_receipt_subtotal(): void
    {
        $rows = array_fill(0, 250, ['identifier' => 'SKU', 'quantity' => '1', 'cost' => '0.01']);
        PurchaseInput::checkRowCount($rows, '250');
        self::assertCount(250, PurchaseInput::rows($rows));
        self::assertSame('2.50', PurchaseInput::total(array_fill(0, 250, '0.01')));
        self::assertSame('100000000000000.00', PurchaseInput::total(['99999999999999.99', '0.01']));
        self::assertSame('0.00', PurchaseInput::total([]));
    }

    public function test_subtotal_overflow_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::total(['99999999999999999.99', '0.01']);
    }

    public function test_truncated_form_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::checkRowCount([['identifier' => 'SKU', 'quantity' => '1']], '1');
    }

    public function test_invoice_adjustments_are_exact(): void
    {
        self::assertSame('105.25', PurchaseInput::grandTotal('100.13', '5.01', '10.13'));
        self::assertSame('0.00', PurchaseInput::grandTotal('100.00', '100.00', '0.00'));
        self::assertSame('99999999999999999.99', PurchaseInput::grandTotal('99999999999999999.99', '0.01', '0.01'));
        self::assertSame('0.00', PurchaseInput::money(null));
        self::assertSame('1.20', PurchaseInput::money('1.2'));
    }

    public function test_discount_over_subtotal_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::grandTotal('10.00', '10.01', '1.00');
    }

    public function test_grand_total_overflow_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::grandTotal('99999999999999999.99', '0.00', '0.01');
    }

    public function test_valid_invoice_dates(): void
    {
        self::assertSame('2028-02-29', PurchaseInput::date('2028-02-29'));
        self::assertNull(PurchaseInput::date('', true));
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::date('2026-02-29');
    }

    public function test_identity_hints_are_bounded_and_keep_legacy_sku_rows(): void
    {
        $rows = [['identifier' => 'Solar Panel', 'quantity' => '2', 'cost' => '5'], ['identifier' => 'SKU-1', 'quantity' => '1', 'cost' => '2']];
        $hints = json_encode([['model' => '550W', 'brand' => 'Fixture Brand', 'by_name' => true], ['model' => '', 'brand' => '', 'by_name' => false]], JSON_THROW_ON_ERROR);
        self::assertSame([
            ['identifier' => 'Solar Panel', 'quantity' => '2.000000', 'cost' => '5.000000', 'model' => '550W', 'brand' => 'Fixture Brand', 'by_name' => true],
            ['identifier' => 'SKU-1', 'quantity' => '1.000000', 'cost' => '2.000000'],
        ], PurchaseInput::rows($rows, $hints));
    }

    public function test_truncated_identity_hints_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::rows([['identifier' => 'SKU', 'quantity' => '1', 'cost' => '2']], '[]');
    }

    public function test_conflicting_sku_mode_hints_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::rows([['identifier' => 'SKU', 'quantity' => '1', 'cost' => '2']], '[{"model":"different","brand":"","by_name":false}]');
    }

    public function test_selected_name_preserves_internal_sku(): void
    {
        $rows = [['identifier' => 'Panel name', 'quantity' => '2', 'cost' => '5']];
        $hints = '[{"model":"550W","brand":"Fixture","by_name":false,"selected_sku":"SKU-1"}]';
        self::assertSame([['identifier' => 'SKU-1', 'quantity' => '2.000000', 'cost' => '5.000000', 'selected_name' => 'Panel name']], PurchaseInput::rows($rows, $hints));
    }

    public function test_oversized_grid_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PurchaseInput::rows(array_fill(0, 251, ['identifier' => 'SKU', 'quantity' => '1', 'cost' => '1']));
    }
}
