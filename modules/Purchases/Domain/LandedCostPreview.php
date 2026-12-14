<?php

declare(strict_types=1);

namespace Modules\Purchases\Domain;

use InvalidArgumentException;

/** Read-only cost proposal; never creates an inventory valuation or financial posting. */
final class LandedCostPreview
{
    private static function trimDigits(string $value): string
    {
        return ltrim($value, '0') ?: '0';
    }

    private static function cmp(string $a, string $b): int
    {
        return strlen($a) <=> strlen($b) ?: strcmp($a, $b);
    }

    private static function add(string $a, string $b): string
    {
        $a = strrev($a);
        $b = strrev($b);
        $out = '';
        $carry = 0;
        for ($i = 0; $i < max(strlen($a), strlen($b)); $i++) {
            $n = (int) ($a[$i] ?? '0') + (int) ($b[$i] ?? '0') + $carry;
            $out .= (string) ($n % 10);
            $carry = intdiv($n, 10);
        }

        return self::trimDigits(strrev($out.($carry ? (string) $carry : '')));
    }

    private static function subtract(string $a, string $b): string
    {
        if (self::cmp($a, $b) < 0) {
            throw new InvalidArgumentException('Invalid negative allocation.');
        }
        $a = strrev($a);
        $b = strrev($b);
        $out = '';
        $borrow = 0;
        for ($i = 0; $i < strlen($a); $i++) {
            $n = (int) $a[$i] - (int) ($b[$i] ?? '0') - $borrow;
            $borrow = $n < 0 ? 1 : 0;
            $out .= (string) ($n + 10 * $borrow);
        }

        return self::trimDigits(strrev($out));
    }

    private static function multiply(string $a, string $b): string
    {
        $sum = '0';
        foreach (str_split($b) as $digit) {
            $sum = self::trimDigits($sum.'0');
            for ($i = 0; $i < (int) $digit; $i++) {
                $sum = self::add($sum, $a);
            }
        }

        return $sum;
    }

    private static function divide(string $a, string $b, bool $round = false): string
    {
        if ($b === '0') {
            throw new InvalidArgumentException('No positive allocation basis.');
        }
        $quotient = '';
        $remainder = '0';
        foreach (str_split($a) as $digit) {
            $remainder = self::trimDigits($remainder.$digit);
            $q = 0;
            while (self::cmp($remainder, $b) >= 0) {
                $remainder = self::subtract($remainder, $b);
                $q++;
            }
            $quotient .= (string) $q;
        }
        $result = self::trimDigits($quotient);

        return $round && self::cmp(self::add($remainder, $remainder), $b) >= 0 ? self::add($result, '1') : $result;
    }

    private static function cents(string $value): string
    {
        return self::trimDigits(str_replace('.', '', PurchaseInput::money($value)));
    }

    private static function format(string $digits, int $scale): string
    {
        if (strlen($digits) > 19) {
            throw new InvalidArgumentException('Cost preview exceeds the supported decimal range.');
        }
        $digits = str_pad($digits, $scale + 1, '0', STR_PAD_LEFT);

        return substr($digits, 0, -$scale).'.'.substr($digits, -$scale);
    }

    /** Stable cumulative allocation; all residual cents are distributed exactly in input order.
     * @param  list<string>  $weights  monetary amounts
     * @return list<string>
     */
    public static function allocate(string $amount, array $weights): array
    {
        $total = self::cents(PurchaseInput::total($weights));
        $pool = self::cents($amount);
        if ($total === '0' && $pool !== '0') {
            throw new InvalidArgumentException('Shared expenses require a positive net purchase value.');
        }
        $running = '0';
        $previous = '0';
        $result = [];
        foreach ($weights as $weight) {
            $running = self::add($running, self::cents($weight));
            $next = $total === '0' ? '0' : self::divide(self::multiply($pool, $running), $total);
            $result[] = self::format(self::subtract($next, $previous), 2);
            $previous = $next;
        }

        return $result;
    }

    /** Original supplier quote per base unit, rounded half up to six decimal places. */
    public static function baseQuote(string $price, string $factor): string
    {
        $digits = self::trimDigits(str_replace('.', '', PurchaseInput::decimal($price, false)));
        $denominator = self::trimDigits(str_replace('.', '', PurchaseInput::decimal($factor)));

        return self::format(self::divide(self::trimDigits($digits.'000000'), $denominator, true), 6);
    }

    /** Compare non-negative fixed point values with up to six fractional places, without floats. */
    public static function compareUnit(string $left, string $right): int
    {
        return self::cmp(self::trimDigits(str_replace('.', '', PurchaseInput::decimal($left, false))), self::trimDigits(str_replace('.', '', PurchaseInput::decimal($right, false))));
    }

    /** Landed unit value, rounded half up at six decimal places; line total remains authoritative. */
    public static function unitCost(string $amount, string $baseQuantity): string
    {
        $qty = self::trimDigits(str_replace('.', '', PurchaseInput::decimal($baseQuantity)));
        $numerator = self::trimDigits(self::cents($amount).str_repeat('0', 10));

        return self::format(self::divide($numerator, $qty, true), 6);
    }
}
