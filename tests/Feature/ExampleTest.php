<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_foundation_page_boots(): void
    {
        $this->get('/')->assertOk()->assertSee('SunChigoz Enterprise')->assertSee('Development foundation');
    }

    public function test_framework_health_endpoint_boots(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_database_is_not_configured_in_foundation_tests(): void
    {
        $this->assertSame('unconfigured', config('database.default'));
        $this->assertSame('array', config('session.driver'));
        $this->assertFalse(config('app.debug'));
    }
}
