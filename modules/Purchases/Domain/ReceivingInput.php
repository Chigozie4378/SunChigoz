<?php

declare(strict_types=1);

namespace Modules\Purchases\Domain;

use InvalidArgumentException;

final class ReceivingInput
{
    /** @param array<string, mixed> $row
     * @return array{accepted_qty: string, damaged_qty: string, missing_qty: string, accepted_base_qty: string, damaged_base_qty: string, missing_base_qty: string, reason: ?string}
     */
    public static function line(array $row, string $billed, string $factor, bool $divisible): array
    {
        $accepted = PurchaseInput::decimal($row['accepted'] ?? null, false);
        $damaged = PurchaseInput::decimal($row['damaged'] ?? null, false);
        $missing = PurchaseInput::decimal($row['missing'] ?? null, false);
        $reason = PurchaseInput::text($row['reason'] ?? null, 240, true);
        // Compare exactly at six places, without native integer or floating point overflow.
        $parts = array_map(static fn (string $v): string => str_pad(str_replace('.', '', $v), 19, '0', STR_PAD_LEFT), [$accepted, $damaged, $missing]);
        $expected = str_pad(str_replace('.', '', PurchaseInput::decimal($billed)), 19, '0', STR_PAD_LEFT);
        $carry = 0;
        for ($i = 18; $i >= 0; $i--) {
            $n = (int) $parts[0][$i] + (int) $parts[1][$i] + (int) $parts[2][$i] + $carry;
            if ($n % 10 !== (int) $expected[$i]) {
                throw new InvalidArgumentException('Accepted + damaged + missing must equal billed quantity for every line.');
            }
            $carry = intdiv($n, 10);
        }
        if ($carry !== 0) {
            throw new InvalidArgumentException('Receiving quantity exceeds billed quantity.');
        }
        if (($damaged !== '0.000000' || $missing !== '0.000000') && $reason === '') {
            throw new InvalidArgumentException('Explain every damaged or missing quantity.');
        }

        return [
            'accepted_qty' => $accepted,
            'damaged_qty' => $damaged,
            'missing_qty' => $missing,
            'accepted_base_qty' => PurchaseInput::baseQuantity($accepted, $factor, $divisible),
            'damaged_base_qty' => PurchaseInput::baseQuantity($damaged, $factor, $divisible),
            'missing_base_qty' => PurchaseInput::baseQuantity($missing, $factor, $divisible),
            'reason' => $reason === '' ? null : $reason,
        ];
    }
}
