<?php

declare(strict_types=1);

namespace Modules\Purchases\Domain;

use InvalidArgumentException;

final class PurchaseInput
{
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

    /** @return list<array{identifier: string, quantity: string, cost: string}> */
    public static function rows(mixed $rows): array
    {
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) > 10) {
            throw new InvalidArgumentException('Enter up to ten draft lines.');
        }
        $result = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Invalid draft row.');
            }
            $identifier = self::text($row['identifier'] ?? null, 120, true);
            $quantity = $row['quantity'] ?? '';
            $cost = $row['cost'] ?? '';
            if ($identifier === '' && $quantity === '' && $cost === '') {
                continue;
            }
            if ($identifier === '') {
                throw new InvalidArgumentException('Select an existing product for every filled row.');
            }
            $result[] = ['identifier' => $identifier, 'quantity' => self::decimal($quantity), 'cost' => self::decimal($cost, false)];
        }
        if ($result === []) {
            throw new InvalidArgumentException('Enter at least one product line.');
        }

        return $result;
    }
}
