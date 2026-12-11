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

    public function test_automatic_code_and_quick_row_input(): void
    {
        self::assertNull(CatalogueInput::optionalCode(null, 64));
        self::assertNull(CatalogueInput::optionalCode('', 64));
        self::assertSame('MY-SKU', CatalogueInput::optionalCode('my-sku', 64));
        self::assertSame('SOLAR-PANELS', CatalogueInput::masterCode('Solar Panels', 'CATEGORY'));
        self::assertSame('BRAND', CatalogueInput::masterCode('!!!', 'BRAND'));
        self::assertSame(32, strlen(CatalogueInput::masterCode(str_repeat('X', 50), 'CATEGORY')));
        $rows = CatalogueInput::quickRows([['name' => 'Panel', 'serial_required' => 'yes'], []]);
        self::assertSame('Panel', $rows[0]['name']);
        self::assertSame('yes', $rows[0]['serial_required']);
        self::assertSame('', $rows[1]['name']);
        $this->expectException(InvalidArgumentException::class);
        CatalogueInput::quickRows([['name' => ['bad']]]);
    }

    public function test_csv_preserves_barcodes_and_quoted_names(): void
    {
        $csv = implode(',', CatalogueInput::CSV_HEADER)."\r\n\"Panel, mono\",550,PANELS,,PCS,,000123,,yes,";
        $rows = CatalogueInput::csvRows($csv);
        self::assertSame('Panel, mono', $rows[0]['name']);
        self::assertSame('000123', $rows[0]['barcode']);
        self::assertSame('yes', $rows[0]['serial_required']);
        self::assertSame('panel-550', CatalogueInput::slug('panel-550'));
        self::assertNull(CatalogueInput::slug(''));
        self::assertSame("First line\nSecond line", CatalogueInput::description("First line\nSecond line"));
        $this->expectException(InvalidArgumentException::class);
        CatalogueInput::csvRows($csv."\nInvalid row");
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
