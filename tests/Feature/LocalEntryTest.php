<?php

declare(strict_types=1);

namespace Tests\Feature;

use InvalidArgumentException;
use Tests\TestCase;

final class LocalEntryTest extends TestCase
{
    public function test_entry_points_are_distinct_and_host_only(): void
    {
        $this->get('https://sunchigoz.test:8443/')->assertOk()->assertSee('Storefront')->assertHeader('X-SCZ-Entry', 'storefront');
        self::assertSame('scz_storefront_session', config('session.cookie'));
        self::assertNull(config('session.domain'));
        $this->get('https://inv.sunchigoz.test:8443/')->assertOk()->assertSee('Management portal')->assertHeader('X-SCZ-Entry', 'management');
        self::assertSame('scz_management_session', config('session.cookie'));
        self::assertTrue(config('session.secure'));
        self::assertTrue(config('session.http_only'));
    }

    public function test_storefront_landing_is_public_and_does_not_offer_live_trading(): void
    {
        $this->get('https://sunchigoz.test:8443/')
            ->assertOk()->assertSee('Energy solutions by category')->assertSee('Ordering is not yet available')
            ->assertSee('Solar installation')->assertDontSee('Employee management')->assertDontSee('scz.staff_token');
    }

    public function test_unknown_or_insecure_hosts_are_denied(): void
    {
        $this->get('https://unknown.test:8443/up')->assertForbidden();
        $this->get('http://sunchigoz.test:8080/up')->assertForbidden();
        $this->get('https://sunchigoz.test/up')->assertForbidden();
    }

    public function test_offline_suite_has_no_database_connections(): void
    {
        self::assertSame('unconfigured', config('database.default'));
        // Boolean assertions avoid dumping connection settings into failure output.
        self::assertTrue(config('database.connections') === [], 'Offline connections must be empty.');
        $this->expectException(InvalidArgumentException::class);
        app('db')->connection('mysql');
    }
}
