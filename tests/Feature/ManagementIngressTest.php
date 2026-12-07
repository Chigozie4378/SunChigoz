<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class ManagementIngressTest extends TestCase
{
    public function test_management_routes_fail_closed_without_verified_tls(): void
    {
        foreach (['device-proof', 'login', 'workspace', 'devices', 'enroll', 'staff', 'staff-activate', 'account', 'access', 'sessions'] as $route) {
            $this->get('https://inv.sunchigoz.test:8443/management/'.$route)->assertForbidden();
            $this->withHeaders(['X-SSL-Client-Verify' => 'SUCCESS', 'SSL-Client-Verify' => 'SUCCESS', 'SSL-Client-Cert' => 'fake'])
                ->get('https://inv.sunchigoz.test:8443/management/'.$route)->assertForbidden();
            $this->get('https://sunchigoz.test:8443/management/'.$route)->assertNotFound();
        }
        foreach (['staff', 'staff/1/suspend', 'staff-activate', 'account/prepare-mfa', 'account/password', 'account/mfa', 'account/username', 'access/1/role', 'access/1/workspace', 'sessions/revoke'] as $route) {
            $this->post('https://inv.sunchigoz.test:8443/management/'.$route)->assertForbidden();
        }
        $this->post('https://inv.sunchigoz.test:8443/management/devices/1/approve', ['code' => '123456'])->assertForbidden();
        $this->post('https://inv.sunchigoz.test:8443/management/login', ['username' => 'fixture.director', 'password' => 'not-a-secret', 'code' => '123456'])->assertForbidden();
    }
}
