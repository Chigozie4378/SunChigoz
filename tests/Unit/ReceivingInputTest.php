<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use Modules\Purchases\Domain\ReceivingInput;
use PHPUnit\Framework\TestCase;

final class ReceivingInputTest extends TestCase
{
    public function test_received_discrepancy_uses_exact_unit_conversion(): void
    {
        $line = ReceivingInput::line(['accepted' => '2', 'damaged' => '1', 'missing' => '0.5', 'reason' => 'Broken packaging and shortage'], '3.5', '2.000000', false);
        self::assertSame('4.000000', $line['accepted_base_qty']);
        self::assertSame('2.000000', $line['damaged_base_qty']);
        self::assertSame('1.000000', $line['missing_base_qty']);
    }

    public function test_discrepancy_requires_explanation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ReceivingInput::line(['accepted' => '0', 'damaged' => '1', 'missing' => '0'], '1', '1.000000', false);
    }

    public function test_wrong_total_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ReceivingInput::line(['accepted' => '2', 'damaged' => '0', 'missing' => '0'], '1', '1.000000', false);
    }

    public function test_indivisible_base_units_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ReceivingInput::line(['accepted' => '0.5', 'damaged' => '0', 'missing' => '0.5', 'reason' => 'Short'], '1', '1.000000', false);
    }

    public function test_maximum_quantity_is_exact(): void
    {
        $line = ReceivingInput::line(['accepted' => '9999999999999.999998', 'damaged' => '0', 'missing' => '0.000001', 'reason' => 'Short'], '9999999999999.999999', '1.000000', true);
        self::assertSame('9999999999999.999998', $line['accepted_base_qty']);
    }
}
