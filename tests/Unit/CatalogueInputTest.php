<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use Modules\Catalogue\Domain\CatalogueInput;
use PHPUnit\Framework\TestCase;

final class CatalogueInputTest extends TestCase
{
    public function test_sku_and_exact_decimal_normalization(): void
    {
        self::assertSame('PV-550', CatalogueInput::code('pv-550', 64));
        self::assertSame('0.125000', CatalogueInput::factor('0.125'));
        self::assertSame('12.000000', CatalogueInput::factor('12', true));
        self::assertSame(['watts' => '550.000000'], CatalogueInput::attributes('panel', ['watts' => '550', 'ah' => '']));
        self::assertSame(CatalogueInput::duplicateKey(' Solar  Panel ', ' X ', 1), CatalogueInput::duplicateKey('solar panel', 'x', 1));
    }

    public function test_invalid_factors_and_attributes_are_rejected(): void
    {
        foreach (['0', '-1', '1e3', '0.0000001', '1.5'] as $value) {
            try {
                CatalogueInput::factor($value, true);
                self::fail('Invalid whole-unit conversion accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        CatalogueInput::attributes('panel', ['ah' => '20']);
    }
}
