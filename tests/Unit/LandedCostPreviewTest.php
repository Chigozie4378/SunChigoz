<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use Modules\Purchases\Domain\LandedCostPreview;
use PHPUnit\Framework\TestCase;

final class LandedCostPreviewTest extends TestCase
{
    public function test_expenses_reconcile_exactly_in_stable_order(): void
    {
        self::assertSame(['0.33', '0.33', '0.34'], LandedCostPreview::allocate('1.00', ['1.00', '1.00', '1.00']));
        self::assertSame(['40.00', '60.00'], LandedCostPreview::allocate('100.00', ['400.00', '600.00']));
        self::assertSame(['0.00', '0.01'], LandedCostPreview::allocate('0.01', ['0.00', '1.00']));
        self::assertSame(['99999999999999999.99'], LandedCostPreview::allocate('99999999999999999.99', ['99999999999999999.99']));
    }

    public function test_cost_uses_base_quantity_and_rounds_at_six_places(): void
    {
        self::assertSame('90000.000000', LandedCostPreview::unitCost('1800000.00', '20.000000'));
        self::assertSame('0.003333', LandedCostPreview::unitCost('0.01', '3.000000'));
        self::assertSame('0.000001', LandedCostPreview::unitCost('0.01', '20000.000000'));
        self::assertSame('0.000000', LandedCostPreview::unitCost('0.00', '1.000000'));
    }

    public function test_normalized_quotes_and_exact_price_comparison(): void
    {
        self::assertSame('50.062500', LandedCostPreview::baseQuote('100.125', '2'));
        self::assertSame('0.333333', LandedCostPreview::baseQuote('1', '3'));
        self::assertSame('0.000001', LandedCostPreview::baseQuote('0.000001', '2'));
        self::assertGreaterThan(0, LandedCostPreview::compareUnit('100.000001', '100.00'));
        self::assertLessThan(0, LandedCostPreview::compareUnit('0.01', '0.010001'));
        self::assertSame(0, LandedCostPreview::compareUnit('100.0', '100.000000'));
    }

    public function test_nonzero_expense_requires_positive_basis(): void
    {
        $this->expectException(InvalidArgumentException::class);
        LandedCostPreview::allocate('1.00', ['0.00']);
    }

    public function test_cost_requires_positive_base_quantity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        LandedCostPreview::unitCost('1.00', '0.000000');
    }
}
