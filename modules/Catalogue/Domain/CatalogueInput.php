<?php

declare(strict_types=1);

namespace Modules\Catalogue\Domain;

use InvalidArgumentException;

final class CatalogueInput
{
    public const ATTRIBUTES = [
        'general' => [],
        'panel' => ['watts', 'voc', 'vmp', 'isc', 'imp', 'length_mm', 'width_mm'],
        'battery' => ['volts', 'ah', 'kwh', 'dod_percent'],
        'inverter' => ['kw', 'kva', 'surge_kw', 'dc_volts', 'mppt_min_volts', 'mppt_max_volts'],
        'controller' => ['amps', 'max_input_volts'],
        'cable' => ['gauge_mm2'],
    ];

    public static function text(mixed $value, int $max, bool $optional = false): ?string
    {
        if ($optional && ($value === null || $value === '')) {
            return null;
        }
        if (! is_string($value) || preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            throw new InvalidArgumentException('Invalid text field.');
        }
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > $max) {
            throw new InvalidArgumentException('Required text missing or too long.');
        }

        return $value;
    }

    public static function code(mixed $value, int $max): string
    {
        if (! is_string($value) || strlen($value) > $max || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/D', $value)) {
            throw new InvalidArgumentException('Use letters, digits, dot, underscore or hyphen for codes.');
        }

        return strtoupper($value);
    }

    public static function optionalCode(mixed $value, int $max): ?string
    {
        return $value === null || $value === '' ? null : self::code($value, $max);
    }

    public static function masterCode(string $name, string $fallback): string
    {
        $slug = trim(preg_replace('/[^A-Z0-9]+/', '-', strtoupper($name)) ?? '', '-');

        return $slug === '' ? $fallback : rtrim(substr($slug, 0, 32), '-');
    }

    /** @return list<array<string, string>> */
    public static function quickRows(mixed $rows): array
    {
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) > 10) {
            throw new InvalidArgumentException('Enter at most 10 product rows.');
        }
        $result = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Invalid row '.($index + 1).'.');
            }
            $fields = [];
            foreach (['name', 'model', 'sku', 'barcode', 'category', 'brand', 'base_unit', 'divisible', 'serial_required', 'batch_tracking'] as $field) {
                $value = $row[$field] ?? '';
                if (! is_string($value) || strlen($value) > 640 || preg_match('//u', $value) !== 1) {
                    throw new InvalidArgumentException('Invalid field in row '.($index + 1).'.');
                }
                $fields[$field] = $value;
            }
            foreach (['divisible', 'serial_required', 'batch_tracking'] as $flag) {
                if (! in_array($fields[$flag], ['', 'yes'], true)) {
                    throw new InvalidArgumentException('Invalid tracking policy in row '.($index + 1).'.');
                }
            }
            $result[] = $fields;
        }

        return $result;
    }

    public const CSV_HEADER = ['name', 'model', 'category', 'brand', 'base_unit', 'sku', 'barcode', 'divisible', 'serial_required', 'batch_tracking'];

    /** @return list<array<string, string>> */
    public static function csvRows(mixed $csv): array
    {
        if (! is_string($csv) || strlen($csv) > 65536 || preg_match('//u', $csv) !== 1) {
            throw new InvalidArgumentException('Enter UTF-8 CSV text up to 64 KiB.');
        }
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? '';
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", trim($csv)));
        $header = str_getcsv((string) array_shift($lines), ',', '"', '');
        if ($header !== self::CSV_HEADER || count($lines) < 1 || count($lines) > 100) {
            throw new InvalidArgumentException('Use the exact CSV header and 1–100 product rows.');
        }
        $result = [];
        foreach ($lines as $index => $line) {
            if (preg_match('/\A(?:[^",]*|"(?:[^"]|"")*")(?:,(?:[^",]*|"(?:[^"]|"")*"))*\z/u', $line) !== 1) {
                throw new InvalidArgumentException('CSV row '.($index + 2).': invalid quoting.');
            }
            $values = str_getcsv($line, ',', '"', '');
            if (count($values) !== count(self::CSV_HEADER)) {
                throw new InvalidArgumentException('CSV row '.($index + 2).': incorrect column count.');
            }
            $row = [];
            foreach (self::CSV_HEADER as $column => $key) {
                $value = trim((string) $values[$column]);
                if (strlen($value) > 640 || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                    throw new InvalidArgumentException('CSV row '.($index + 2).': invalid field.');
                }
                $row[$key] = $value;
            }
            if ($row['name'] === '' || $row['category'] === '' || $row['base_unit'] === '') {
                throw new InvalidArgumentException('CSV row '.($index + 2).': name, category code and base unit code required.');
            }
            foreach (['divisible', 'serial_required', 'batch_tracking'] as $flag) {
                if (! in_array($row[$flag], ['', 'yes'], true)) {
                    throw new InvalidArgumentException('CSV row '.($index + 2).': tracking flags must be blank or yes.');
                }
            }
            $result[] = $row;
        }

        return $result;
    }

    public static function description(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_string($value) || preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value) || preg_match('/\A.{0,4000}\z/us', $value) !== 1) {
            throw new InvalidArgumentException('Description must be plain text up to 4000 characters.');
        }

        return trim($value);
    }

    public static function slug(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_string($value) || strlen($value) > 160 || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $value)) {
            throw new InvalidArgumentException('Web slug must contain lowercase letters, digits and single hyphens.');
        }

        return $value;
    }

    public static function id(mixed $value): int
    {
        if (! is_string($value) || ! preg_match('/^[1-9][0-9]{0,17}$/D', $value)) {
            throw new InvalidArgumentException('Select a valid record.');
        }

        return (int) $value;
    }

    public static function factor(mixed $value, bool $whole = false): string
    {
        if (! is_string($value) || ! preg_match('/^(0|[1-9][0-9]{0,12})(?:\.([0-9]{1,6}))?$/D', $value, $parts)) {
            throw new InvalidArgumentException('Enter a positive decimal with at most six decimal places.');
        }
        $fraction = str_pad($parts[2] ?? '', 6, '0');
        if (($parts[1] === '0' && $fraction === '000000') || ($whole && $fraction !== '000000')) {
            throw new InvalidArgumentException('Conversion must be positive and compatible with whole-unit quantities.');
        }

        return $parts[1].'.'.$fraction;
    }

    /** @return array<string, string> */
    public static function attributes(string $kind, mixed $data): array
    {
        if (! is_array($data) || ! array_key_exists($kind, self::ATTRIBUTES)) {
            throw new InvalidArgumentException('Invalid technical attributes.');
        }
        $result = [];
        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if (! in_array($key, self::ATTRIBUTES[$kind], true)) {
                throw new InvalidArgumentException('Technical attribute does not belong to the selected category type.');
            }
            $decimal = self::factor($value);
            if ($key === 'dod_percent' && (strlen(explode('.', $decimal)[0]) > 3 || strcmp(str_pad($decimal, 10, '0', STR_PAD_LEFT), '100.000000') > 0)) {
                throw new InvalidArgumentException('Depth of discharge cannot exceed 100 percent.');
            }
            $result[$key] = $decimal;
        }

        return $result;
    }

    public static function duplicateKey(string $name, ?string $model, ?int $brand): string
    {
        $normalize = static fn (string $value): string => mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)) ?? '');

        return hash('sha256', json_encode([$normalize($name), $normalize($model ?? ''), $brand], JSON_THROW_ON_ERROR));
    }
}
