<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

final class Totp
{
    public static function code(string $secret, int $step): string
    {
        if (strlen($secret) < 20 || $step < 0) {
            throw new \InvalidArgumentException('Invalid TOTP material.');
        }
        $digest = hash_hmac('sha1', pack('J', $step), $secret, true);
        $offset = ord($digest[19]) & 15;
        $value = ((ord($digest[$offset]) & 127) << 24) | (ord($digest[$offset + 1]) << 16)
            | (ord($digest[$offset + 2]) << 8) | ord($digest[$offset + 3]);

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function matchingStep(string $secret, string $code, int $now, ?int $lastStep): ?int
    {
        if (strlen($secret) < 20 || $now < 30 || ! preg_match('/^[0-9]{6}$/D', $code)) {
            return null;
        }
        $current = intdiv($now, 30);
        foreach ([$current, $current - 1, $current + 1] as $step) {
            if (($lastStep === null || $step > $lastStep) && hash_equals(self::code($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }
}
