<?php

declare(strict_types=1);

namespace Modules\Purchases\Domain;

use InvalidArgumentException;
use JsonException;

final class PurchaseInput
{
    public const MAX_ROWS = 250;

    public static function text(mixed $value, int $max, bool $optional = false): string
    {
        if ($optional && ($value === null || $value === '')) {
            return '';
        }
        if (! is_string($value) || preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            throw new InvalidArgumentException('Invalid text field.');
        }
        $value = trim($value);
        if (mb_strlen($value) > $max || (! $optional && $value === '')) {
            throw new InvalidArgumentException('Required text missing or too long.');
        }

        return $value;
    }

    public static function decimal(mixed $value, bool $positive = true): string
    {
        if (! is_string($value) || ! preg_match('/^(0|[1-9][0-9]{0,12})(?:\.([0-9]{1,6}))?$/D', $value, $parts)) {
            throw new InvalidArgumentException('Enter a decimal with up to 13 whole and six fractional digits.');
        }
        $fraction = str_pad($parts[2] ?? '', 6, '0');
        if ($positive && $parts[1] === '0' && $fraction === '000000') {
            throw new InvalidArgumentException('Quantity must be positive.');
        }

        return $parts[1].'.'.$fraction;
    }

    /** Multiply two normalized six-place decimal strings exactly, with no floating point. */
    private static function productDigits(string $a, string $b): string
    {
        $left = strrev(str_replace('.', '', $a));
        $right = strrev(str_replace('.', '', $b));
        $digits = array_fill(0, strlen($left) + strlen($right) + 1, 0);
        for ($i = 0; $i < strlen($left); $i++) {
            for ($j = 0; $j < strlen($right); $j++) {
                $digits[$i + $j] += (int) $left[$i] * (int) $right[$j];
            }
        }
        for ($i = 0; $i < count($digits) - 1; $i++) {
            $digits[$i + 1] += intdiv($digits[$i], 10);
            $digits[$i] %= 10;
        }

        return str_pad(ltrim(implode('', array_reverse($digits)), '0'), 13, '0', STR_PAD_LEFT);
    }

    public static function baseQuantity(string $quantity, string $factor, bool $divisible): string
    {
        $raw = self::productDigits($quantity, $factor);
        $whole = substr($raw, 0, -12);
        $fraction = substr($raw, -12);
        if (strlen($whole) > 13 || substr($fraction, 6) !== '000000' || (! $divisible && $fraction !== '000000000000')) {
            throw new InvalidArgumentException('Quantity is incompatible with the product base unit or decimal precision.');
        }

        return $whole.'.'.substr($fraction, 0, 6);
    }

    /** Round each draft billed line to the nearest cent, half up; not a posting calculation. */
    public static function amount(string $quantity, string $cost): string
    {
        $raw = self::productDigits($quantity, $cost);
        $cents = substr($raw, 0, -10);
        if ((int) substr($raw, -10, 1) >= 5) {
            $digits = str_split($cents);
            for ($i = count($digits) - 1; $i >= 0; $i--) {
                if ($digits[$i] !== '9') {
                    $digits[$i] = (string) ((int) $digits[$i] + 1);
                    break;
                }
                $digits[$i] = '0';
            }
            $cents = ($i < 0 ? '1' : '').implode('', $digits);
        }
        $cents = str_pad(ltrim($cents, '0'), 3, '0', STR_PAD_LEFT);
        if (strlen($cents) > 19) {
            throw new InvalidArgumentException('Line amount exceeds the supported monetary range.');
        }

        return substr($cents, 0, -2).'.'.substr($cents, -2);
    }

    /** Add rounded line amounts exactly, rejecting totals beyond DECIMAL(19,2).
     *
     * @param  list<string>  $amounts
     */
    public static function total(array $amounts): string
    {
        $sum = '0';
        foreach ($amounts as $amount) {
            if (! preg_match('/^[0-9]{1,17}\.[0-9]{2}$/D', $amount)) {
                throw new InvalidArgumentException('Invalid line amount.');
            }
            $left = strrev($sum);
            $right = strrev(str_replace('.', '', $amount));
            $carry = 0;
            $digits = '';
            for ($i = 0; $i < max(strlen($left), strlen($right)); $i++) {
                $digit = (int) ($left[$i] ?? '0') + (int) ($right[$i] ?? '0') + $carry;
                $digits .= (string) ($digit % 10);
                $carry = intdiv($digit, 10);
            }
            $sum = ltrim(strrev($digits.($carry ? (string) $carry : '')), '0');
            if (strlen($sum) > 19) {
                throw new InvalidArgumentException('Receipt subtotal exceeds the supported monetary range.');
            }
        }
        $sum = str_pad($sum, 3, '0', STR_PAD_LEFT);

        return substr($sum, 0, -2).'.'.substr($sum, -2);
    }

    public static function date(mixed $value, bool $optional = false): ?string
    {
        if ($optional && ($value === null || $value === '')) {
            return null;
        }
        if (! is_string($value) || ! preg_match('/^(20[0-9]{2})-([0-9]{2})-([0-9]{2})$/D', $value, $parts) || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidArgumentException('Enter a valid date (2000–2099).');
        }

        return $value;
    }

    public static function money(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }
        if (! is_string($value) || ! preg_match('/^(0|[1-9][0-9]{0,16})(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
            throw new InvalidArgumentException('Enter a non-negative amount with at most two decimal places.');
        }

        return $parts[1].'.'.str_pad($parts[2] ?? '', 2, '0');
    }

    /** Exact receipt total: billed subtotal less explicit discount plus additional invoice tax. */
    public static function grandTotal(string $subtotal, string $discount, string $tax): string
    {
        $left = str_pad(str_replace('.', '', self::money($subtotal)), 19, '0', STR_PAD_LEFT);
        $right = str_pad(str_replace('.', '', self::money($discount)), 19, '0', STR_PAD_LEFT);
        if (strcmp($left, $right) < 0) {
            throw new InvalidArgumentException('Discount cannot exceed billed subtotal.');
        }
        $borrow = 0;
        $digits = '';
        for ($i = 18; $i >= 0; $i--) {
            $digit = (int) $left[$i] - (int) $right[$i] - $borrow;
            $borrow = $digit < 0 ? 1 : 0;
            $digits = (string) ($digit + 10 * $borrow).$digits;
        }
        $digits = str_pad(ltrim($digits, '0'), 3, '0', STR_PAD_LEFT);

        return self::total([substr($digits, 0, -2).'.'.substr($digits, -2), self::money($tax)]);
    }

    /** Detect truncated form submissions before any draft writes. */
    public static function checkRowCount(mixed $rows, mixed $count): void
    {
        if (! is_string($count) || ! preg_match('/^[1-9][0-9]{0,2}$/D', $count) || ! is_array($rows) || count($rows) !== (int) $count || count($rows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Incomplete or oversized purchase form. No draft was saved.');
        }
        foreach ($rows as $row) {
            if (! is_array($row) || ! array_key_exists('identifier', $row) || ! array_key_exists('quantity', $row) || ! array_key_exists('cost', $row)) {
                throw new InvalidArgumentException('Incomplete purchase row. No draft was saved.');
            }
        }
    }

    /** @return list<array{model: string, brand: string, by_name: bool, selected_sku?: string}> */
    public static function identityHints(mixed $raw, int $count): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if (! is_string($raw) || strlen($raw) > 400000) {
            throw new InvalidArgumentException('Invalid product identity fields.');
        }
        try {
            $decoded = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Invalid product identity fields.');
        }
        if (! is_array($decoded) || ! array_is_list($decoded) || count($decoded) !== $count || $count > self::MAX_ROWS) {
            throw new InvalidArgumentException('Incomplete product identity fields. No draft was saved.');
        }
        $result = [];
        foreach ($decoded as $hint) {
            if (! is_array($hint) || ! is_bool($hint['by_name'] ?? null)) {
                throw new InvalidArgumentException('Invalid product identity fields.');
            }
            $value = ['model' => self::text($hint['model'] ?? null, 120, true), 'brand' => self::text($hint['brand'] ?? null, 120, true), 'by_name' => $hint['by_name']];
            $sku = self::text($hint['selected_sku'] ?? null, 80, true);
            if ($sku !== '') {
                if ($hint['by_name']) {
                    throw new InvalidArgumentException('Choose either a selected product or name matching.');
                }
                $value['selected_sku'] = $sku;
            }
            $result[] = $value;
        }

        return $result;
    }

    /** @return list<array{identifier: string, quantity: string, cost: string, model?: string, brand?: string, by_name?: bool, selected_name?: string}> */
    public static function rows(mixed $rows, mixed $identityHints = null): array
    {
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Enter up to 250 draft lines.');
        }
        $hints = self::identityHints($identityHints, count($rows));
        $result = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Invalid draft row.');
            }
            $identifier = self::text($row['identifier'] ?? null, 160, true);
            $hint = $hints[$index] ?? ['model' => '', 'brand' => '', 'by_name' => false];
            $quantity = $row['quantity'] ?? '';
            $cost = $row['cost'] ?? '';
            if ($identifier === '' && $quantity === '' && $cost === '' && $hint['model'] === '' && $hint['brand'] === '') {
                continue;
            }
            if ($identifier === '') {
                throw new InvalidArgumentException('Select an existing product for every filled row.');
            }
            $line = ['identifier' => $identifier, 'quantity' => self::decimal($quantity), 'cost' => self::decimal($cost, false)];
            if (($hint['selected_sku'] ?? '') !== '') {
                $line['identifier'] = $hint['selected_sku'];
                $line['selected_name'] = $identifier;
            } elseif ($hint['by_name']) {
                $line += $hint;
            } elseif ($hint['model'] !== '' || $hint['brand'] !== '') {
                throw new InvalidArgumentException('Choose name matching or clear model/manufacturer for an explicit SKU.');
            }
            $result[] = $line;
        }
        if ($result === []) {
            throw new InvalidArgumentException('Enter at least one product line.');
        }

        return $result;
    }
}
