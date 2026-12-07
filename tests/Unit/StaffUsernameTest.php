<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Identity\Domain\StaffUsername;
use PHPUnit\Framework\TestCase;

final class StaffUsernameTest extends TestCase
{
    public function test_username_policy_is_ascii_case_normalized_and_not_an_email(): void
    {
        self::assertSame('sunday.ezeh', StaffUsername::normalize(' Sunday.Ezeh '));
        self::assertSame('staff_01', StaffUsername::normalize('STAFF_01'));
        foreach (['ab', '1abc', 'a b', 'a@b.com', 'a/b', 'aéz', str_repeat('a', 33), "abc\nxyz"] as $invalid) {
            self::assertNull(StaffUsername::normalize($invalid));
        }
    }
}
