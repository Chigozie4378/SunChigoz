<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Shared\ModuleRegistry;
use Modules\Identity\PublicApi\WorkspaceAccess;
use Tests\TestCase;

final class IdentityBoundaryTest extends TestCase
{
    public function test_identity_contract_is_registered_but_no_login_route_exists(): void
    {
        self::assertInstanceOf(WorkspaceAccess::class, $this->app->make(WorkspaceAccess::class));
        $names = array_map(fn ($module) => $module->name, $this->app->make(ModuleRegistry::class)->ordered());
        self::assertSame(['Platform', 'Organization', 'Identity', 'Catalogue', 'Media', 'Purchases'], $names);
        $this->get('https://inv.sunchigoz.test:8443/login')->assertNotFound();
        $this->withHeaders(['X-SSL-Client-Verify' => 'SUCCESS', 'X-SSL-Client-Fingerprint' => str_repeat('a', 64)])
            ->get('https://inv.sunchigoz.test:8443/api/staff')->assertNotFound();
        $this->get('https://sunchigoz.test:8443/login')->assertNotFound();
    }
}
