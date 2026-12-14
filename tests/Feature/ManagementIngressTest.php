<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\RequireManagementPageSession;
use Tests\TestCase;

final class ManagementIngressTest extends TestCase
{
    public function test_session_redirect_guard_is_limited_to_protected_read_pages(): void
    {
        $protected = ['management/workspace', 'management/devices', 'management/staff', 'management/account', 'management/access', 'management/sessions', 'management/branches', 'management/catalogue', 'management/gallery', 'management/purchases', 'management/purchases/pricing'];
        $found = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array(RequireManagementPageSession::class, $route->gatherMiddleware(), true)) {
                continue;
            }
            self::assertSame(['GET', 'HEAD'], $route->methods());
            $found[] = $route->uri();
        }
        sort($protected);
        sort($found);
        self::assertSame($protected, $found);
    }

    public function test_management_routes_fail_closed_without_verified_tls(): void
    {
        foreach (['device-proof', 'login', 'workspace', 'devices', 'enroll', 'staff', 'staff-activate', 'account', 'access', 'sessions', 'branches', 'recover-director', 'recover-password', 'catalogue', 'gallery', 'gallery/file/0123456789abcdef0123456789abcdef/thumb', 'gallery/file/0123456789abcdef0123456789abcdef/full', 'purchases', 'purchases/pricing', 'purchases/products'] as $route) {
            $this->get('https://inv.sunchigoz.test:8443/management/'.$route)->assertForbidden();
            $this->withHeaders(['X-SSL-Client-Verify' => 'SUCCESS', 'SSL-Client-Verify' => 'SUCCESS', 'SSL-Client-Cert' => 'fake'])
                ->get('https://inv.sunchigoz.test:8443/management/'.$route)->assertForbidden();
            $this->get('https://sunchigoz.test:8443/management/'.$route)->assertNotFound();
        }
        foreach (['devices/replace', 'staff', 'staff/1/suspend', 'staff-activate', 'account/prepare-mfa', 'account/password', 'account/mfa', 'account/username', 'access/1/role', 'access/1/workspace', 'access/1/pricing', 'sessions/revoke', 'staff/1/recover', 'staff/1/branch', 'branches/create', 'branches/terminal', 'branches/assign', 'branches/invite', 'account/recovery-key', 'recover-director', 'recover-password', 'gallery/upload', 'gallery/rename/0123456789abcdef0123456789abcdef', 'purchases/suppliers', 'purchases/suppliers/0123456789abcdef0123456789abcdef', 'purchases/drafts', 'purchases/products', 'purchases/groups', 'purchases/groups/0123456789abcdef0123456789abcdef/expenses', 'purchases/groups/0123456789abcdef0123456789abcdef/cost-version', 'purchases/pricing/reviews/0123456789abcdef0123456789abcdef', 'purchases/pricing/proposals/0123456789abcdef0123456789abcdef', 'purchases/pricing/publications/0123456789abcdef0123456789abcdef', 'purchases/drafts/0123456789abcdef0123456789abcdef/verify', 'purchases/drafts/0123456789abcdef0123456789abcdef/receive', 'purchases/groups/0123456789abcdef0123456789abcdef/finalize', 'purchases/groups/0123456789abcdef0123456789abcdef/reopen', 'purchases/drafts/0123456789abcdef0123456789abcdef', 'purchases/drafts/0123456789abcdef0123456789abcdef/cancel', 'gallery/link/0123456789abcdef0123456789abcdef/attach', 'gallery/link/0123456789abcdef0123456789abcdef/primary', 'gallery/link/0123456789abcdef0123456789abcdef/detach', 'catalogue/masters/category', 'catalogue/masters/family', 'catalogue/standard-units', 'catalogue/import-products', 'catalogue/quick-products', 'catalogue/products', 'catalogue/products/0123456789abcdef0123456789abcdef'] as $route) {
            $this->post('https://inv.sunchigoz.test:8443/management/'.$route)->assertForbidden();
        }
        $quick = 'https://inv.sunchigoz.test:8443/management/catalogue/quick-products';
        $this->post($quick, ['rows' => 'invalid'])->assertForbidden();
        $this->withHeaders(['X-SSL-Client-Verify' => 'SUCCESS', 'SSL-Client-Verify' => 'SUCCESS', 'SSL-Client-Cert' => 'fake'])
            ->post($quick, ['rows' => [['name' => 'Fixture']]])->assertForbidden();
        $this->post('https://inv.sunchigoz.test:8443/management/devices/1/approve', ['code' => '123456'])->assertForbidden();
        $this->post('https://inv.sunchigoz.test:8443/management/login', ['username' => 'fixture.director', 'password' => 'not-a-secret', 'code' => '123456'])->assertForbidden();
    }
}
