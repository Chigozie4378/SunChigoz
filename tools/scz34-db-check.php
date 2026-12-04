<?php

declare(strict_types=1);

// Local integration test; never create real staff or sessions. No credentials printed.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\InitialDirector;
use Modules\Identity\Domain\PermissionCatalog;
use Modules\Identity\PublicApi\WorkspaceAccess;

$step = 'bootstrap';
$fail = static function (bool $condition): void {
    if (! $condition) {
        throw new RuntimeException('Integration assertion failed');
    }
};
try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $db = DB::connection();
    $server = $db->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account, @@port AS port, VERSION_WITH_UPDATE() AS ver');
    $tls = $db->selectOne("SHOW SESSION STATUS LIKE 'Ssl_cipher'");
    $fail($app->environment('testing') && $server->db === 'sunchigoz_test'
        && $server->account === 'scz_test_app@localhost' && (int) $server->port === 3307
        && $server->ver === '8.4.13.1' && ($tls->Value ?? '') !== '');
    $step = 'empty isolated fixture';
    foreach (['org_branches', 'org_warehouses', 'iam_employees', 'iam_devices', 'iam_device_certificates', 'iam_staff_sessions', 'iam_role_permissions', 'iam_employee_permissions', 'iam_security_events'] as $table) {
        $fail(! $db->table($table)->exists());
    }
    $fail($db->table('iam_roles')->count() === 6 && $db->table('iam_permissions')->count() === 9);
    $db->beginTransaction();
    try {
        $step = 'atomic initial Director setup';
        $setup = $app->make(InitialDirector::class);
        $setup->stage('Synthetic Director', 'fixture@example.invalid', 'Test branch', 'Test warehouse');
        $employee = $db->table('iam_employees')->first();
        $branch = $db->table('org_branches')->first();
        $fail($employee !== null && $branch !== null && $employee->status === 'pending'
            && $employee->role_code === 'director' && $employee->password_hash === null);
        $employeeId = (int) $employee->id;
        $branchId = (int) $branch->id;
        $fail($db->table('org_warehouses')->where('branch_id', $branchId)->count() === 1
            && $db->table('iam_employee_branches')->where('employee_id', $employeeId)->where('branch_id', $branchId)->count() === 1
            && $db->table('iam_security_events')->where('action', 'initial_director.staged')->count() === 1);
        $refused = false;
        try {
            $setup->stage('Second fixture', 'second@example.invalid', 'Other', 'Other');
        } catch (LogicException) {
            $refused = true;
        }
        $fail($refused && $db->table('iam_employees')->count() === 1);
        echo "PASS: atomic initial branch/warehouse/pending Director and duplicate refusal\n";
        $step = 'session/device authorization';
        $now = time();
        $cert = bin2hex(random_bytes(32));
        $session = bin2hex(random_bytes(32));
        $deviceId = $db->table('iam_devices')->insertGetId(['branch_id' => $branchId, 'name' => 'Synthetic PC', 'status' => 'approved']);
        $certId = $db->table('iam_device_certificates')->insertGetId([
            'device_id' => $deviceId, 'sha256' => $cert, 'serial' => 'fixture', 'status' => 'active',
            'valid_from' => $now - 3600, 'expires_at' => $now + 3600,
        ]);
        $db->table('iam_staff_sessions')->insert([
            'session_hash' => $session, 'employee_id' => $employeeId, 'device_id' => $deviceId,
            'certificate_id' => $certId, 'authorization_version' => 1, 'authenticated_at' => $now - 10,
            'mfa_verified_at' => $now - 8, 'last_seen_at' => $now - 2,
        ]);
        $access = $app->make(WorkspaceAccess::class);
        $can = static fn (): bool => $access->allows($session, $cert, $branchId, $now);
        $fail(! $can()); // Pending employee and no grants.
        $db->table('iam_employees')->where('id', $employeeId)->update(['status' => 'active']);
        $fail(! $can()); // All role grants initially denied, including Director.
        $db->table('iam_role_permissions')->insert(['role_code' => 'director', 'permission_code' => PermissionCatalog::WORKSPACE]);
        $fail($can());
        $fail(! $access->allows($session, str_repeat('0', 64), $branchId, $now));
        $fail(! $access->allows($session, $cert, $branchId + 1, $now));
        $db->table('iam_employee_permissions')->insert(['employee_id' => $employeeId, 'branch_id' => $branchId, 'permission_code' => PermissionCatalog::WORKSPACE, 'effect' => 'deny']);
        $fail(! $can());
        $db->table('iam_employee_permissions')->where('employee_id', $employeeId)->delete();
        $fail($can());
        $db->table('iam_employees')->where('id', $employeeId)->update(['authorization_version' => 2]);
        $fail(! $can());
        $db->table('iam_employees')->where('id', $employeeId)->update(['authorization_version' => 1]);
        $db->table('iam_staff_sessions')->where('session_hash', $session)->update(['mfa_verified_at' => null]);
        $fail(! $can());
        $db->table('iam_staff_sessions')->where('session_hash', $session)->update(['mfa_verified_at' => $now - 8, 'revoked_at' => $now]);
        $fail(! $can());
        $db->table('iam_staff_sessions')->where('session_hash', $session)->update(['revoked_at' => null]);
        $fail($can());
        $db->table('iam_device_certificates')->where('id', $certId)->update(['status' => 'revoked']);
        $fail(! $can());
        $db->table('iam_device_certificates')->where('id', $certId)->update(['status' => 'active']);
        $db->table('iam_devices')->where('id', $deviceId)->update(['status' => 'revoked']);
        $fail(! $can());
        $db->table('iam_devices')->where('id', $deviceId)->update(['status' => 'approved']);
        $db->table('org_branches')->where('id', $branchId)->update(['active' => false]);
        $fail(! $can());
        echo "PASS: live workspace grant, branch, device, certificate, MFA, session revocation and authorization-version checks\n";
    } finally {
        $db->rollBack();
    }
    $step = 'fixture rollback';
    foreach (['org_branches', 'org_warehouses', 'iam_employees', 'iam_devices', 'iam_device_certificates', 'iam_staff_sessions', 'iam_role_permissions', 'iam_employee_permissions', 'iam_security_events'] as $table) {
        $fail(! $db->table($table)->exists());
    }
    $fail($db->table('iam_initialization')->where('id', 1)->whereNull('completed_at')->exists());
    echo "PASS: all synthetic identity fixture rows rolled back\n";
} catch (Throwable) {
    fwrite(STDERR, 'STOP: identity integration failed at '.$step.'; no raw SQL or credentials printed'.PHP_EOL);
    exit(1);
}
