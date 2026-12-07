<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Identity\Domain\Totp;
use PHPUnit\Framework\TestCase;

final class TotpTest extends TestCase
{
    public function test_rfc_vectors_and_replay_window(): void
    {
        $secret = '12345678901234567890'; // RFC 6238 public test vector, not a credential.
        self::assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', Totp::base32($secret));
        foreach ([59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037', 20000000000 => '353130'] as $time => $expected) {
            $step = intdiv($time, 30);
            self::assertSame($expected, Totp::code($secret, $step));
            self::assertSame($step, Totp::matchingStep($secret, $expected, $time, null));
            self::assertNull(Totp::matchingStep($secret, $expected, $time, $step));
        }
        self::assertNull(Totp::matchingStep($secret, '12345', 59, null));
        self::assertNull(Totp::matchingStep($secret, Totp::code($secret, 1), 120, null));
        self::assertSame(1, Totp::matchingStep($secret, Totp::code($secret, 1), 60, null));
    }
}
