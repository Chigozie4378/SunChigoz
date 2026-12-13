<?php

declare(strict_types=1);

// Local integration test; never create real staff or sessions. No credentials printed.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Catalogue\Application\Catalogue;
use Modules\Catalogue\Domain\CatalogueInput;
use Modules\Identity\Application\AccessAdministration;
use Modules\Identity\Application\AccountSecurity;
use Modules\Identity\Application\BranchAdministration;
use Modules\Identity\Application\DeviceEnrollment;
use Modules\Identity\Application\DirectorDevices;
use Modules\Identity\Application\DirectorRecovery;
use Modules\Identity\Application\InitialActivation;
use Modules\Identity\Application\InitialDevice;
use Modules\Identity\Application\InitialDirector;
use Modules\Identity\Application\StaffAdministration;
use Modules\Identity\Application\StaffAuthentication;
use Modules\Identity\Application\WorkspaceNavigation;
use Modules\Identity\Domain\DeviceCredential;
use Modules\Identity\Domain\ManagementPageStatus;
use Modules\Identity\Domain\PermissionCatalog;
use Modules\Identity\Domain\Totp;
use Modules\Identity\PublicApi\WorkspaceAccess;
use Modules\Media\Application\Gallery;
use Modules\Purchases\Application\Purchases;
use Tests\Support\DeviceCertificateFixture;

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
    foreach (['org_branches', 'org_warehouses', 'iam_employees', 'iam_devices', 'iam_device_certificates', 'iam_staff_sessions', 'iam_role_permissions', 'iam_employee_permissions', 'iam_security_events', 'iam_totp_credentials', 'iam_auth_limits', 'iam_device_invites', 'iam_staff_activation_invites', 'org_terminals', 'iam_device_terminals', 'iam_director_recovery_tokens', 'cat_categories', 'cat_brands', 'cat_units', 'cat_products', 'cat_events', 'cat_families', 'media_assets', 'cat_product_media', 'pur_suppliers', 'pur_drafts', 'pur_draft_lines', 'pur_events'] as $table) {
        $fail(! $db->table($table)->exists());
    }
    $fail($db->table('iam_roles')->count() === 6 && $db->table('iam_permissions')->count() === 13);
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
        [$fixtureClient, $fixtureCa] = DeviceCertificateFixture::pair();
        $fixtureData = openssl_x509_parse($fixtureClient);
        $fail(is_array($fixtureData));
        $now = (int) $fixtureData['validFrom_time_t'] + 60;
        $candidateCredential = DeviceCredential::fromPem($fixtureClient, $fixtureCa, $now);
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
        $step = 'password and fresh TOTP device actions';
        $db->table('org_branches')->where('id', $branchId)->update(['active' => true]);
        $password = bin2hex(random_bytes(32));
        $secret = '12345678901234567890'; // Public RFC fixture only.
        $db->table('iam_employees')->where('id', $employeeId)->update(['username' => 'fixture.director', 'password_hash' => password_hash($password, PASSWORD_BCRYPT)]);
        $db->table('iam_totp_credentials')->insert(['employee_id' => $employeeId, 'encrypted_secret' => Crypt::encryptString(base64_encode($secret))]);
        $auth = $app->make(StaffAuthentication::class);
        $admin = $app->make(DirectorDevices::class);
        $candidateFp = $candidateCredential->sha256;
        $enrollment = $app->make(DeviceEnrollment::class);
        $code = static fn (int $at): string => Totp::code($secret, intdiv($at, 30));
        $username = 'Fixture.Director';
        $fail($auth->login($candidateFp, $username, $password, $code($now), $now) === null);
        $fail($auth->login($cert, $username, 'wrong-password', $code($now), $now) === null);
        $token = $auth->login($cert, $username, $password, $code($now), $now);
        $fail(is_string($token));
        $fail($auth->current($token, $cert, $now) !== null && $auth->current($token, $candidateFp, $now) === null);
        $fail($auth->pageStatus(null, $token, $now) === ManagementPageStatus::DeviceDenied);
        $fail($auth->pageStatus($candidateFp, $token, $now) === ManagementPageStatus::DeviceDenied);
        $fail($auth->pageStatus($cert, '', $now) === ManagementPageStatus::SignInRequired);
        $fail($auth->pageStatus($cert, 'invalid', $now) === ManagementPageStatus::SignInRequired);
        $fail($auth->pageStatus($cert, $token, $now) === ManagementPageStatus::Continue);
        $fail($auth->pageStatus($cert, $token, $now + 900) === ManagementPageStatus::SignInRequired);
        $db->table('iam_devices')->where('id', $deviceId)->update(['status' => 'revoked']);
        $fail($auth->pageStatus($cert, $token, $now) === ManagementPageStatus::DeviceDenied);
        $db->table('iam_devices')->where('id', $deviceId)->update(['status' => 'approved']);
        $db->table('iam_staff_sessions')->where('session_hash', hash('sha256', $token))->update(['revoked_at' => $now]);
        $fail($auth->pageStatus($cert, $token, $now) === ManagementPageStatus::SignInRequired);
        $db->table('iam_staff_sessions')->where('session_hash', hash('sha256', $token))->update(['revoked_at' => null]);
        echo "PASS: page session classification, missing/expired/revoked sessions and revoked device denial\n";

        $fail($auth->login($cert, $username, $password, $code($now), $now) === null);
        $fail(count($admin->listing($token, $cert, $now) ?? []) === 1);
        // No implicit Director grant: protected permission must be explicitly registered.
        $fail($enrollment->issue($token, $cert, $code($now + 31), $now + 31) === null);
        foreach (['devices.approve', 'devices.revoke'] as $permission) {
            $db->table('iam_role_permissions')->insert(['role_code' => 'director', 'permission_code' => $permission]);
        }
        $invite = $enrollment->issue($token, $cert, $code($now + 31), $now + 31);
        $fail(is_string($invite));
        $fail($enrollment->submit($candidateCredential, $invite, 'Synthetic candidate', $now + 32));
        $fail(! $enrollment->submit($candidateCredential, $invite, 'Repeated request', $now + 32));
        $candidateRow = $db->table('iam_device_certificates')->where('sha256', $candidateFp)->first();
        $fail($candidateRow !== null && $candidateRow->status === 'pending');
        $candidate = (int) $candidateRow->device_id;
        $candidateCert = (int) $candidateRow->id;
        $fail($auth->device($candidateFp, $now + 32) === null);
        $fail(count($admin->listing($token, $cert, $now + 32) ?? []) === 2);
        $fail(! $admin->change($token, $cert, $candidate, 'approve', $code($now + 31), $now + 32));
        $fail($admin->change($token, $cert, $candidate, 'approve', $code($now + 301), $now + 301));
        $fail($auth->device($candidateFp, $now + 301) !== null);
        $candidateSession = bin2hex(random_bytes(32));
        $db->table('iam_staff_sessions')->insert([
            'session_hash' => hash('sha256', $candidateSession), 'employee_id' => $employeeId, 'device_id' => $candidate,
            'certificate_id' => $candidateCert, 'authorization_version' => 1, 'authenticated_at' => $now + 301,
            'mfa_verified_at' => $now + 301, 'last_seen_at' => $now + 301,
        ]);
        $fail($auth->current($candidateSession, $candidateFp, $now + 301) !== null);
        $fail(! $admin->change($token, $cert, $deviceId, 'revoke', $code($now + 332), $now + 332));
        $db->table('iam_employee_permissions')->insert(['employee_id' => $employeeId, 'branch_id' => $branchId, 'permission_code' => 'devices.revoke', 'effect' => 'deny']);
        $fail(! $admin->change($token, $cert, $candidate, 'revoke', $code($now + 332), $now + 332));
        $db->table('iam_employee_permissions')->where('employee_id', $employeeId)->where('permission_code', 'devices.revoke')->delete();
        $fail($admin->change($token, $cert, $candidate, 'revoke', $code($now + 332), $now + 332));
        $fail($auth->current($candidateSession, $candidateFp, $now + 332) === null);
        $fail($db->table('iam_staff_sessions')->where('device_id', $candidate)->whereNotNull('revoked_at')->count() === 1);
        $fail($db->table('iam_security_events')->where('action', 'device.approve:'.$candidate)->count() === 1);
        $fail($db->table('iam_security_events')->where('action', 'device.revoke:'.$candidate)->count() === 1);
        // Director-only actions denied after role change, even if new role has workspace access.
        $db->table('iam_role_permissions')->insert(['role_code' => 'staff', 'permission_code' => 'management.access']);
        $db->table('iam_employees')->where('id', $employeeId)->update(['role_code' => 'staff']);
        $fail($admin->listing($token, $cert, $now + 333) === null);
        $fail(! $admin->change($token, $cert, $candidate, 'approve', $code($now + 333), $now + 333));
        $db->table('iam_employees')->where('id', $employeeId)->update(['role_code' => 'director']);
        $fail($auth->current($token, $cert, $now + 1232) === null);
        $auth->logout($token, $cert, $now + 333);
        $fail($auth->current($token, $cert, $now + 333) === null);
        echo "PASS: password/TOTP replay protection, one-time invitation, pending request, device-bound session, Director-only approval, explicit deny, revoke and audit\n";

        $step = 'atomic device certificate replacement';
        $at = $now + 660;
        $token = $auth->login($cert, $username, $password, $code($at), $at);
        $fail(is_string($token));
        $old = $db->table('iam_devices')->insertGetId(['name' => 'Old fixture PC', 'branch_id' => $branchId, 'status' => 'approved']);
        $new = $db->table('iam_devices')->insertGetId(['name' => 'Replacement fixture PC', 'branch_id' => $branchId, 'status' => 'pending']);
        $oldFp = bin2hex(random_bytes(32));
        $newFp = bin2hex(random_bytes(32));
        $oldCert = $db->table('iam_device_certificates')->insertGetId([
            'device_id' => $old, 'sha256' => $oldFp, 'serial' => 'old-fixture', 'status' => 'active',
            'valid_from' => $now, 'expires_at' => $now + 3600,
        ]);
        $newCert = $db->table('iam_device_certificates')->insertGetId([
            'device_id' => $new, 'sha256' => $newFp, 'serial' => 'new-fixture', 'status' => 'pending',
            'valid_from' => $now, 'expires_at' => $now + 3600,
        ]);
        $oldToken = bin2hex(random_bytes(32));
        $db->table('iam_staff_sessions')->insert([
            'session_hash' => hash('sha256', $oldToken), 'employee_id' => $employeeId, 'device_id' => $old,
            'certificate_id' => $oldCert, 'authorization_version' => 1, 'authenticated_at' => $at,
            'mfa_verified_at' => $at, 'last_seen_at' => $at,
        ]);
        $fail($auth->current($oldToken, $oldFp, $at) !== null && $auth->device($newFp, $at) === null);
        $fail(! $admin->replace($token, $cert, $deviceId, $new, $code($at + 31), $at + 31));
        $db->table('iam_employee_permissions')->insert(['employee_id' => $employeeId, 'branch_id' => $branchId, 'permission_code' => 'devices.revoke', 'effect' => 'deny']);
        $fail(! $admin->replace($token, $cert, $old, $new, $code($at + 31), $at + 31));
        $db->table('iam_employee_permissions')->where('employee_id', $employeeId)->where('permission_code', 'devices.revoke')->delete();
        $db->table('iam_device_certificates')->where('id', $newCert)->update(['expires_at' => $at]);
        $fail(! $admin->replace($token, $cert, $old, $new, $code($at + 31), $at + 31));
        $db->table('iam_device_certificates')->where('id', $newCert)->update(['expires_at' => $now + 3600]);
        $fail($admin->replace($token, $cert, $old, $new, $code($at + 31), $at + 31));
        $fail($auth->current($oldToken, $oldFp, $at + 31) === null && $auth->device($newFp, $at + 31) !== null);
        $fail($db->table('iam_staff_sessions')->where('device_id', $old)->whereNotNull('revoked_at')->count() === 1);
        $fail(! $admin->replace($token, $cert, $old, $new, $code($at + 62), $at + 62));
        $fail($db->table('iam_security_events')->where('action', 'device.replace:'.$old.':'.$new)->count() === 1);
        echo "PASS: device replacement, current-device safeguard, explicit deny, expired replacement denial, old-session revocation and replay denial\n";

    } finally {
        $db->rollBack();
    }
    $step = 'fixture rollback';
    foreach (['org_branches', 'org_warehouses', 'iam_employees', 'iam_devices', 'iam_device_certificates', 'iam_staff_sessions', 'iam_role_permissions', 'iam_employee_permissions', 'iam_security_events', 'iam_totp_credentials', 'iam_auth_limits', 'iam_device_invites', 'iam_staff_activation_invites', 'org_terminals', 'iam_device_terminals', 'iam_director_recovery_tokens', 'cat_categories', 'cat_brands', 'cat_units', 'cat_products', 'cat_events', 'cat_families', 'media_assets', 'cat_product_media', 'pur_suppliers', 'pur_drafts', 'pur_draft_lines', 'pur_events'] as $table) {
        $fail(! $db->table($table)->exists());
    }
    $fail($db->table('iam_initialization')->where('id', 1)->whereNull('completed_at')->exists());
    $step = 'one-time username and Director activation';
    $db->beginTransaction();
    try {
        $app->make(InitialDirector::class)->stage('Synthetic Director', '', 'Test branch', 'Test warehouse');
        [$client, $issuer] = DeviceCertificateFixture::pair();
        $info = openssl_x509_parse($client);
        $fail(is_array($info));
        $now = (int) $info['validFrom_time_t'] + 60;
        $credential = DeviceCredential::fromPem($client, $issuer, $now);
        $app->make(InitialDevice::class)->stage('Synthetic PC', $credential);
        $activation = $app->make(InitialActivation::class);
        $password = bin2hex(random_bytes(24));
        $secret = random_bytes(20);
        $otp = Totp::code($secret, intdiv($now, 30));
        $fail(! $activation->activate($credential, 'bad@email.invalid', $password, $secret, $otp, $now));
        $fail(! $activation->activate($credential, 'fixture.director', $password, $secret, 'x', $now));
        $fail($db->table('iam_employees')->where('status', 'pending')->whereNull('email')->whereNull('username')->exists());
        $fail($activation->activate($credential, 'Fixture.Director', $password, $secret, $otp, $now));
        $fail(! $activation->activate($credential, 'second.director', $password, $secret, $otp, $now));
        $fail($db->table('iam_employees')->where('username', 'fixture.director')->where('status', 'active')->whereNull('email')->exists());
        $auth = $app->make(StaffAuthentication::class);
        $fail($auth->login($credential->sha256, 'fixture.director', $password, $otp, $now) === null);
        $next = Totp::code($secret, intdiv($now + 31, 30));
        $fail($auth->login($credential->sha256, 'fixture@example.invalid', $password, $next, $now + 31) === null);
        $token = $auth->login($credential->sha256, 'FIXTURE.DIRECTOR', $password, $next, $now + 31);
        $fail(is_string($token) && $auth->current($token, $credential->sha256, $now + 31) !== null);
        $fail($db->table('iam_role_permissions')->count() === 13);
        $fail($db->table('iam_security_events')->where('action', 'initial_director.activated')->count() === 1);
        echo "PASS: one-time Director bootstrap, optional email, username login, enrollment OTP replay denial and restricted grants\n";
        $step = 'staff administration and personal security';
        $staffAdmin = $app->make(StaffAdministration::class);
        $security = $app->make(AccountSecurity::class);
        $fp = $credential->sha256;
        $directorCode = static fn (int $at): string => Totp::code($secret, intdiv($at, 30));
        $at = $now + 331;
        $fail($staffAdmin->create($token, $fp, 'Other director', 'other.director', 'director', $directorCode($at), $at) === null);
        $invite = $staffAdmin->create($token, $fp, 'Synthetic staff', 'Fixture.Staff', 'cashier', $directorCode($at), $at);
        $fail(is_string($invite) && strlen($invite) === 64);
        $fail($staffAdmin->create($token, $fp, 'Duplicate', 'fixture.staff', 'staff', $directorCode($at), $at) === null);
        $staffRow = $db->table('iam_employees')->where('username', 'fixture.staff')->first();
        $fail($staffRow !== null && $staffRow->status === 'pending' && $staffRow->email === null);
        $staffId = (int) $staffRow->id;
        $staffSecret = random_bytes(20);
        $staffPassword = bin2hex(random_bytes(24));
        $staffCode = static fn (int $t): string => Totp::code($staffSecret, intdiv($t, 30));
        $fail(! $staffAdmin->activate(str_repeat('0', 64), $invite, $staffPassword, $staffSecret, $staffCode($at + 30), $at + 30));
        $fail($staffAdmin->activate($fp, $invite, $staffPassword, $staffSecret, $staffCode($at + 30), $at + 30));
        $fail(! $staffAdmin->activate($fp, $invite, $staffPassword, $staffSecret, $staffCode($at + 30), $at + 30));
        $staffToken = $auth->login($fp, 'fixture.staff', $staffPassword, $staffCode($at + 60), $at + 60);
        $fail(is_string($staffToken));
        $fail($staffAdmin->listing($staffToken, $fp, $at + 60) === null);
        $fail($staffAdmin->change($staffToken, $fp, $staffId, 'suspend', $staffCode($at + 90), $at + 90) === null);
        // Replay rejection above uses one device attempt: open a new window before mutation.
        $at += 300;
        $fail($staffAdmin->change($token, $fp, $staffId, 'suspend', $directorCode($at), $at) === '');
        $fail($auth->current($staffToken, $fp, $at) === null);
        $fail($staffAdmin->change($token, $fp, $staffId, 'restore', $directorCode($at + 30), $at + 30) === '');
        $staffToken = $auth->login($fp, 'fixture.staff', $staffPassword, $staffCode($at + 60), $at + 60);
        $fail(is_string($staffToken));
        $newPassword = bin2hex(random_bytes(24));
        $fail($security->change($staffToken, $fp, $staffPassword, $staffCode($at + 90), 'password', $newPassword, '', '', $at + 90));
        $fail($auth->current($staffToken, $fp, $at + 90) === null);
        $at += 300;
        $staffToken = $auth->login($fp, 'fixture.staff', $newPassword, $staffCode($at), $at);
        $fail(is_string($staffToken));
        $replacement = random_bytes(20);
        $replacementCode = Totp::code($replacement, intdiv($at + 30, 30));
        $fail($security->change($staffToken, $fp, $newPassword, $staffCode($at + 30), 'mfa', '', $replacement, $replacementCode, $at + 30));
        $fail($auth->current($staffToken, $fp, $at + 30) === null);
        $fail(is_string($auth->login($fp, 'fixture.staff', $newPassword, Totp::code($replacement, intdiv($at + 60, 30)), $at + 60)));
        $fail($db->table('iam_security_events')->where('action', 'staff.created')->whereNotNull('actor_employee_id')->count() === 1);
        echo "PASS: staff registration, branch-bound invitation, replay denial, non-Director denial, suspension/restoration, password and MFA replacement with session revocation\n";
        $step = 'role exceptions, username and selective session revocation';
        $access = $app->make(AccessAdministration::class);
        $at += 360;
        $token = $auth->login($fp, 'fixture.director', $password, $directorCode($at), $at);
        $fail(is_string($token));
        $replacementOtp = static fn (int $t): string => Totp::code($replacement, intdiv($t, 30));
        $staffToken = $auth->login($fp, 'fixture.staff', $newPassword, $replacementOtp($at + 31), $at + 31);
        $fail(is_string($staffToken));
        $fail($access->listing($staffToken, $fp, $at + 31) === null);
        $fail(! $access->change($staffToken, $fp, $staffId, 'role', 'manager', $replacementOtp($at + 62), $at + 62));
        $fail(! $access->change($token, $fp, $staffId, 'role', 'director', $directorCode($at + 62), $at + 62));
        $director = $db->table('iam_employees')->where('username', 'fixture.director')->first();
        $fail($director !== null && ! $access->change($token, $fp, (int) $director->id, 'role', 'staff', $directorCode($at + 62), $at + 62));
        $otherBranch = $db->table('org_branches')->insertGetId(['code' => 'fixture-other', 'name' => 'Other fixture branch']);
        $db->table('iam_employee_branches')->insert(['employee_id' => $staffId, 'branch_id' => $otherBranch]);
        $fail(! $access->change($token, $fp, $staffId, 'role', 'manager', $directorCode($at + 62), $at + 62));
        $db->table('iam_employee_branches')->where('employee_id', $staffId)->where('branch_id', $otherBranch)->delete();
        $fail($access->change($token, $fp, $staffId, 'role', 'manager', $directorCode($at + 62), $at + 62));
        $fail($auth->current($staffToken, $fp, $at + 62) === null);
        $staffToken = $auth->login($fp, 'fixture.staff', $newPassword, $replacementOtp($at + 93), $at + 93);
        $fail(is_string($staffToken));
        $db->table('iam_role_permissions')->insert(['role_code' => 'manager', 'permission_code' => 'management.access']);
        $fail($access->change($token, $fp, $staffId, 'workspace', 'deny', $directorCode($at + 124), $at + 124));
        $fail($auth->current($staffToken, $fp, $at + 124) === null);
        $fail($db->table('iam_employee_permissions')->where('employee_id', $staffId)->where('permission_code', 'management.access')->value('effect') === 'deny');
        $at += 360;
        $fail($access->change($token, $fp, $staffId, 'workspace', 'inherit', $directorCode($at), $at));
        $fail($access->change($token, $fp, $staffId, 'workspace', 'allow', $directorCode($at + 31), $at + 31));
        $first = $auth->login($fp, 'fixture.staff', $newPassword, $replacementOtp($at + 62), $at + 62);
        $second = $auth->login($fp, 'fixture.staff', $newPassword, $replacementOtp($at + 93), $at + 93);
        $fail(is_string($first) && is_string($second));
        $rows = $access->sessions($first, $fp, $at + 94);
        $fail(is_array($rows) && count($rows) === 2);
        $current = array_values(array_filter($rows, static fn ($row) => $row->current));
        $other = array_values(array_filter($rows, static fn ($row) => ! $row->current));
        $fail(count($current) === 1 && count($other) === 1 && ! isset($other[0]->session_hash));
        $at += 360;
        $fail(! $access->revokeSession($token, $fp, $other[0]->selector, $directorCode($at), $at));
        $fail(! $access->revokeSession($first, $fp, $current[0]->selector, $replacementOtp($at), $at));
        $fail($access->revokeSession($first, $fp, $other[0]->selector, $replacementOtp($at), $at));
        $fail($auth->current($first, $fp, $at) !== null && $auth->current($second, $fp, $at) === null);
        $fail(! $access->username($first, $fp, $newPassword, 'fixture.director', $replacementOtp($at + 31), $at + 31));
        $fail($access->username($first, $fp, $newPassword, 'Fixture.Renamed', $replacementOtp($at + 62), $at + 62));
        $fail($auth->current($first, $fp, $at + 62) === null);
        $fail($auth->login($fp, 'fixture.staff', $newPassword, $replacementOtp($at + 93), $at + 93) === null);
        $fail(is_string($auth->login($fp, 'FIXTURE.RENAMED', $newPassword, $replacementOtp($at + 124), $at + 124)));
        $fail($db->table('iam_security_events')->where('action', 'staff.role.cashier.manager')->where('subject_employee_id', $staffId)->exists());
        $fail($db->table('iam_security_events')->where('action', 'staff.workspace.allow.deny')->where('subject_employee_id', $staffId)->exists());
        $fail($db->table('iam_security_events')->where('action', 'staff.session_revoked')->where('subject_employee_id', $staffId)->exists());
        $fail($db->table('iam_security_events')->where('action', 'staff.username_changed')->where('subject_employee_id', $staffId)->exists());
        echo "PASS: scoped role and workspace changes, session revocation, username uniqueness and live login checks\n";
        $step = 'branch and terminal administration';
        $branches = $app->make(BranchAdministration::class);
        $at += 600;
        $token = $auth->login($fp, 'fixture.director', $password, $directorCode($at), $at);
        $fail(is_string($token));
        $staffToken = $auth->login($fp, 'fixture.renamed', $newPassword, $replacementOtp($at + 31), $at + 31);
        $fail(is_string($staffToken));
        $step = 'workspace navigation projection';
        $navigation = $app->make(WorkspaceNavigation::class);
        $directorActor = $auth->current($token, $fp, $at + 31);
        $staffActor = $auth->current($staffToken, $fp, $at + 31);
        $fail($directorActor !== null && $staffActor !== null);
        $directorMenu = $navigation->build($directorActor, $fp, $at + 31);
        $staffMenu = $navigation->build($staffActor, $fp, $at + 31);
        $fail($directorMenu !== null && $staffMenu !== null);
        $fail(array_column($directorMenu['links'], 'id') === ['overview', 'catalogue', 'gallery', 'purchases', 'staff', 'access', 'branches', 'devices', 'account', 'sessions']);
        $fail(array_column($staffMenu['links'], 'id') === ['overview', 'account', 'sessions']);
        $fail($navigation->build($directorActor, str_repeat('0', 64), $at + 31) === null);
        $navigationBranch = (int) $auth->device($fp, $at + 31)->branch_id;
        $db->table('iam_employee_permissions')->insert(['employee_id' => $directorActor->employee_id, 'branch_id' => $navigationBranch, 'permission_code' => 'staff.create', 'effect' => 'deny']);
        $deniedMenu = $navigation->build($directorActor, $fp, $at + 31);
        $fail($deniedMenu !== null && ! in_array('staff', array_column($deniedMenu['links'], 'id'), true));
        $db->table('iam_employee_permissions')->where('employee_id', $directorActor->employee_id)->where('branch_id', $navigationBranch)->where('permission_code', 'staff.create')->delete();
        echo "PASS: navigation role scope, explicit deny, approved device and available pages\n";
        $step = 'branch and terminal administration';
        $fail($branches->listing($staffToken, $fp, $at + 31) === null);
        $fail(! $branches->createBranch($staffToken, $fp, 'BAD', 'Denied', 'Denied', $replacementOtp($at + 62), $at + 62));
        $fail($branches->createBranch($token, $fp, 'NEW-FIXTURE', 'New fixture branch', 'New fixture warehouse', $directorCode($at + 62), $at + 62));
        $newBranch = (int) $db->table('org_branches')->where('code', 'NEW-FIXTURE')->value('id');
        $mainBranch = (int) $auth->device($fp, $at + 62)->branch_id;
        $mainDevice = (int) $auth->device($fp, $at + 62)->device_id;
        $fail($newBranch > 0 && $db->table('org_warehouses')->where('branch_id', $newBranch)->count() === 1);
        $fail($db->table('iam_employee_branches')->where('employee_id', $director->id)->where('branch_id', $newBranch)->exists());
        $fail($branches->createTerminal($token, $fp, $mainBranch, 'MAIN-FIXTURE', 'Main fixture terminal', $directorCode($at + 93), $at + 93));
        $fail($branches->createTerminal($token, $fp, $newBranch, 'OTHER-FIXTURE', 'Other fixture terminal', $directorCode($at + 124), $at + 124));
        $terminal = (int) $db->table('org_terminals')->where('branch_id', $mainBranch)->value('id');
        $otherTerminal = (int) $db->table('org_terminals')->where('branch_id', $newBranch)->value('id');
        $at += 360;
        $fail(! $branches->assignTerminal($token, $fp, $mainDevice, $otherTerminal, $directorCode($at), $at));
        $fail($branches->assignTerminal($token, $fp, $mainDevice, $terminal, $directorCode($at), $at));
        $fail($auth->current($token, $fp, $at) === null && $auth->current($staffToken, $fp, $at) === null);
        $fail((int) $db->table('iam_device_terminals')->where('device_id', $mainDevice)->value('terminal_id') === $terminal);
        $token = $auth->login($fp, 'fixture.director', $password, $directorCode($at + 31), $at + 31);
        $fail(is_string($token));
        $invitation = $app->make(DeviceEnrollment::class)->issue($token, $fp, $directorCode($at + 62), $at + 62, $newBranch);
        $fail(is_string($invitation) && (int) $db->table('iam_device_invites')->where('token_hash', hash('sha256', $invitation))->value('branch_id') === $newBranch);
        $fail($app->make(DeviceEnrollment::class)->issue($token, $fp, $directorCode($at + 93), $at + 93, (int) $otherBranch) === null);
        echo "PASS: branch and default warehouse, Director scope, terminal registration, cross-branch denial, session revocation and branch-bound device invitation\n";
        $step = 'Director-assisted staff recovery';
        $db->table('iam_employee_permissions')->where('employee_id', $staffId)->where('branch_id', $mainBranch)->where('permission_code', 'management.access')->update(['effect' => 'deny']);
        $fail($staffAdmin->change($token, $fp, (int) $director->id, 'recover', $directorCode($at + 93), $at + 93) === null);
        $reset = $staffAdmin->change($token, $fp, $staffId, 'recover', $directorCode($at + 93), $at + 93);
        $fail(is_string($reset) && strlen($reset) === 64);
        $fail($db->table('iam_employees')->where('id', $staffId)->where('status', 'pending')->whereNull('password_hash')->exists());
        $fail(! $db->table('iam_totp_credentials')->where('employee_id', $staffId)->exists());
        $recoveredSecret = random_bytes(20);
        $recoveredPassword = bin2hex(random_bytes(24));
        $fail($staffAdmin->activate($fp, $reset, $recoveredPassword, $recoveredSecret, Totp::code($recoveredSecret, intdiv($at + 124, 30)), $at + 124));
        $fail($db->table('iam_employee_permissions')->where('employee_id', $staffId)->where('branch_id', $mainBranch)->where('permission_code', 'management.access')->value('effect') === 'deny');
        $at += 360;
        $fail(! $staffAdmin->activate($fp, $reset, $recoveredPassword, $recoveredSecret, Totp::code($recoveredSecret, intdiv($at, 30)), $at));
        $fail($auth->login($fp, 'fixture.renamed', $newPassword, $replacementOtp($at + 31), $at + 31) === null);
        $fail($auth->login($fp, 'fixture.renamed', $recoveredPassword, Totp::code($recoveredSecret, intdiv($at + 62, 30)), $at + 62) === null);
        $fail($access->change($token, $fp, $staffId, 'workspace', 'allow', $directorCode($at + 93), $at + 93));
        $fail(is_string($auth->login($fp, 'fixture.renamed', $recoveredPassword, Totp::code($recoveredSecret, intdiv($at + 124, 30)), $at + 124)));
        $fail($db->table('iam_security_events')->where('action', 'staff.recovery_issued')->where('subject_employee_id', $staffId)->exists());
        echo "PASS: staff recovery revokes credentials, preserves explicit denies, denies Director reset and prevents invitation replay\n";
        $step = 'offline Director recovery';
        $at += 360;
        $recovery = $app->make(DirectorRecovery::class);
        $key = $recovery->issue($token, $fp, $password, $directorCode($at), $at);
        $fail(is_string($key) && strlen($key) === 64);
        $newDirectorSecret = random_bytes(20);
        $newOtp = static fn (int $t): string => Totp::code($newDirectorSecret, intdiv($t, 30));
        $fail(! $recovery->recover(str_repeat('0', 64), 'fixture.director', $password, $key, $newDirectorSecret, $newOtp($at + 31), $at + 31));
        $fail(! $recovery->recover($fp, 'fixture.director', $password, str_repeat('0', 64), $newDirectorSecret, $newOtp($at + 31), $at + 31));
        $fail($recovery->recover($fp, 'fixture.director', $password, $key, $newDirectorSecret, $newOtp($at + 62), $at + 62));
        $fail($auth->current($token, $fp, $at + 62) === null && ! $db->table('iam_director_recovery_tokens')->exists());
        $fail(! $recovery->recover($fp, 'fixture.director', $password, $key, $secret, $directorCode($at + 93), $at + 93));
        $fail(is_string($auth->login($fp, 'fixture.director', $password, $newOtp($at + 124), $at + 124)));
        $fail($db->table('iam_security_events')->where('action', 'director.recovery_used')->where('subject_employee_id', $director->id)->exists());
        echo "PASS: offline recovery key, invalid-device/key denial, atomic MFA replacement, session revocation, single use and fresh login\n";
        $step = 'offline Director password recovery';
        $at += 600;
        $token = $auth->login($fp, 'fixture.director', $password, $newOtp($at), $at);
        $fail(is_string($token));
        $key = $recovery->issue($token, $fp, $password, $newOtp($at + 31), $at + 31);
        $fail(is_string($key));
        $newDirectorPassword = bin2hex(random_bytes(24));
        $fail(! $recovery->recoverPassword(str_repeat('0', 64), 'fixture.director', $key, $newDirectorPassword, $newOtp($at + 62), $at + 62));
        $fail(! $recovery->recoverPassword($fp, 'fixture.director', str_repeat('0', 64), $newDirectorPassword, $newOtp($at + 62), $at + 62));
        $fail(! $recovery->recoverPassword($fp, 'fixture.director', $key, $newDirectorPassword, $newOtp($at + 31), $at + 62));
        $fail($recovery->recoverPassword($fp, 'fixture.director', $key, $newDirectorPassword, $newOtp($at + 93), $at + 93));
        $fail($auth->current($token, $fp, $at + 93) === null && ! $db->table('iam_director_recovery_tokens')->exists());
        $at += 360;
        $fail(! $recovery->recoverPassword($fp, 'fixture.director', $key, $password, $newOtp($at), $at));
        $fail($auth->login($fp, 'fixture.director', $password, $newOtp($at + 31), $at + 31) === null);
        $fail(is_string($auth->login($fp, 'fixture.director', $newDirectorPassword, $newOtp($at + 62), $at + 62)));
        $fail($db->table('iam_security_events')->where('action', 'director.password_recovered')->where('subject_employee_id', $director->id)->exists());
        echo "PASS: Director password recovery, device/key/OTP replay denial, old password denial, session revocation and fresh login\n";
        $step = 'staff branch membership';
        $at += 360;
        $token = $auth->login($fp, 'fixture.director', $newDirectorPassword, $newOtp($at), $at);
        $fail(is_string($token));
        $staffToken = $auth->login($fp, 'fixture.renamed', $recoveredPassword, Totp::code($recoveredSecret, intdiv($at + 31, 30)), $at + 31);
        $fail(is_string($staffToken));
        $fail(! $staffAdmin->changeBranch($staffToken, $fp, $staffId, $newBranch, 'add', '000000', $at + 62));
        $fail(! $staffAdmin->changeBranch($token, $fp, $staffId, (int) $otherBranch, 'add', $newOtp($at + 62), $at + 62));
        $fail(! $staffAdmin->changeBranch($token, $fp, $staffId, $mainBranch, 'remove', $newOtp($at + 62), $at + 62));
        $fail($staffAdmin->changeBranch($token, $fp, $staffId, $newBranch, 'add', $newOtp($at + 62), $at + 62));
        $fail($auth->current($staffToken, $fp, $at + 62) === null);
        $fail($db->table('iam_employee_branches')->where('employee_id', $staffId)->count() === 2);
        $fail(! $db->table('iam_employee_permissions')->where('employee_id', $staffId)->where('branch_id', $newBranch)->exists());
        $db->table('iam_employee_permissions')->insert(['employee_id' => $staffId, 'branch_id' => $newBranch, 'permission_code' => 'management.access', 'effect' => 'deny']);
        $fail($staffAdmin->changeBranch($token, $fp, $staffId, $newBranch, 'remove', $newOtp($at + 93), $at + 93));
        $fail($db->table('iam_employee_permissions')->where('employee_id', $staffId)->where('branch_id', $newBranch)->where('effect', 'deny')->exists());
        $fail($staffAdmin->changeBranch($token, $fp, $staffId, $newBranch, 'add', $newOtp($at + 124), $at + 124));
        $fail($db->table('iam_employee_permissions')->where('employee_id', $staffId)->where('branch_id', $newBranch)->where('effect', 'deny')->exists());
        $at += 360;
        $db->table('iam_employee_permissions')->insert(['employee_id' => $director->id, 'branch_id' => $newBranch, 'permission_code' => 'roles.assign', 'effect' => 'deny']);
        $fail(! $access->change($token, $fp, $staffId, 'role', 'cashier', $newOtp($at), $at));
        $db->table('iam_employee_permissions')->where('employee_id', $director->id)->where('branch_id', $newBranch)->where('permission_code', 'roles.assign')->delete();
        $fail($access->change($token, $fp, $staffId, 'role', 'cashier', $newOtp($at), $at));
        $fail($db->table('iam_employees')->where('id', $staffId)->where('role_code', 'cashier')->exists());
        echo "PASS: scoped branch membership, Director-only, last branch safeguard, deny preservation, global role scope and session revocation\n";
        $step = 'central catalogue lifecycle';
        $catalogue = $app->make(Catalogue::class);
        $at += 360;
        $token = $auth->login($fp, 'fixture.director', $newDirectorPassword, $newOtp($at), $at);
        $fail(is_string($token));
        $fail($catalogue->listing($token, str_repeat('0', 64), $at) === null);
        $fail($catalogue->listing($staffToken, $fp, $at) === null);
        $fail($catalogue->listing($token, $fp, $at) !== null);
        $lastTotp = $db->table('iam_totp_credentials')->where('employee_id', $director->id)->value('last_step');
        $at += 31;
        $fail($catalogue->master($token, $fp, $at, 'category', ['name' => 'Panels', 'category_kind' => 'panel']) === '');
        $at += 31;
        $fail($catalogue->master($token, $fp, $at, 'brand', ['name' => 'Fixture brand']) === '');
        $at += 31;
        $fail($catalogue->master($token, $fp, $at, 'unit', ['master_code' => 'PCS', 'name' => 'Piece']) === '');
        $fail($db->table('cat_categories')->where('code', 'PANELS')->exists());
        $fail($db->table('cat_brands')->where('code', 'FIXTURE-BRAND')->exists());
        $unit = (string) $db->table('cat_units')->value('id');
        $product = ['sku' => 'PANEL-550', 'name' => 'Fixture panel', 'model' => '550', 'barcode' => '000123', 'brand' => (string) $db->table('cat_brands')->value('id'), 'category' => (string) $db->table('cat_categories')->value('id'), 'base_unit' => $unit, 'purchase_unit' => $unit, 'sale_unit' => $unit, 'purchase_factor' => '1', 'sale_factor' => '1', 'type' => 'stock', 'serial_required' => 'yes', 'warranty_months' => '12', 'attributes' => ['watts' => '550']];
        $at += 360;
        $fail($catalogue->product($token, $fp, $at, $product) === '');
        $first = $db->table('cat_products')->first();
        $fail($first !== null && $first->sku === 'PANEL-550' && $first->barcode === '000123' && (int) $first->web_published === 0 && $first->purchase_factor === '1.000000');
        $at += 31;
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['barcode' => '000124', 'name' => 'Another panel'])) === 'SKU already exists. Every independently stocked variant needs a distinct SKU.');
        $at += 31;
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['sku' => 'PANEL-551', 'barcode' => '000124'])) === 'Similar name/model/brand exists. Review the catalogue and provide a reason only if this is a legitimate separate product.');
        $at += 31;
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['sku' => 'PANEL-551', 'barcode' => '000124', 'reason' => 'Reviewed independent variant'])) === '');
        $at += 360;
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['name' => 'Updated fixture panel', 'version' => '1', 'warranty_months' => '24']), $first->public_id) === '');
        $at += 31;
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['name' => 'Stale edit', 'version' => '1']), $first->public_id) !== '');
        $fail($db->table('cat_products')->where('id', $first->id)->where('name', 'Updated fixture panel')->where('version', 2)->where('warranty_months', 24)->exists());
        $at += 31;
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['sku' => 'PANEL-999', 'name' => 'Unique name'])) === 'Barcode already belongs to another product.');
        $fail($catalogue->product('', $fp, $at, $product) === null);
        $fail($catalogue->product($token, str_repeat('0', 64), $at, $product) === null);
        $fail($catalogue->product($token, $fp, $at + 901, $product) === null);
        $fail($catalogue->product($staffToken, $fp, $at, $product) === null);
        $at += 360;
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['sku' => 'BAD-UNIT', 'name' => 'Bad unit', 'barcode' => '', 'purchase_factor' => '2'])) === 'The same unit must always have the same conversion; base unit factor is one.');
        $fail($db->table('cat_products')->count() === 2 && $db->table('cat_events')->count() === 6);
        $quick = ['name' => 'Quick panel A', 'category' => $product['category'], 'base_unit' => $unit, 'serial_required' => 'yes'];
        $fail($catalogue->quickProducts($token, $fp, $at, [$quick, array_replace($quick, ['name' => 'Quick panel B'])]) === '');
        $auto = $db->table('cat_products')->where('sku', 'like', 'SCZ-%')->get();
        $fail($auto->count() === 2 && $auto->pluck('sku')->unique()->count() === 2);
        foreach ($auto as $row) {
            $fail((int) $row->base_unit_id === (int) $row->purchase_unit_id && (int) $row->base_unit_id === (int) $row->sale_unit_id && $row->purchase_factor === '1.000000' && (int) $row->serial_required === 1);
        }
        $fail(str_starts_with((string) $catalogue->quickProducts($token, $fp, $at, [array_replace($quick, ['name' => 'Rollback panel']), array_replace($quick, ['name' => ''])]), 'Row 2:'));
        $fail($db->table('cat_products')->count() === 4 && $db->table('cat_events')->count() === 8);
        $fail($db->table('iam_totp_credentials')->where('employee_id', $director->id)->value('last_step') === $lastTotp);
        $fail($catalogue->quickProducts('', $fp, $at, [$quick]) === null);
        $fail($catalogue->quickProducts('', $fp, $at, null) === null);
        $fail($catalogue->quickProducts($token, $fp, $at, null) === 'Enter at most 10 product rows.');
        $fail($db->table('cat_products')->count() === 4 && $db->table('cat_events')->count() === 8);
        $step = 'advanced catalogue families, standard units and CSV';
        $fail($catalogue->standardUnits('', $fp, $at) === null);
        $fail($catalogue->standardUnits($token, $fp, $at) === '');
        $fail($db->table('cat_units')->count() === 7);
        $events = $db->table('cat_events')->count();
        $fail($catalogue->standardUnits($token, $fp, $at) === '' && $db->table('cat_events')->count() === $events);
        $fail($catalogue->master($token, $fp, $at, 'family', ['name' => 'Fixture family']) === '');
        $family = (string) $db->table('cat_families')->value('id');
        $fail($catalogue->master($token, $fp, $at, 'family', ['record_id' => $family, 'expected_name' => 'Fixture family', 'name' => 'Renamed family']) === '');
        $fail($catalogue->master($token, $fp, $at, 'family', ['record_id' => $family, 'expected_name' => 'Fixture family', 'name' => 'Stale rename']) !== '');
        $fail($db->table('cat_families')->where('code', 'FIXTURE-FAMILY')->where('name', 'Renamed family')->exists());
        $fail($catalogue->product($token, $fp, $at, array_replace($product, ['name' => 'Updated fixture panel', 'version' => '2', 'family' => $family, 'slug' => 'fixture-panel', 'description' => 'Draft content', 'seo_title' => 'Fixture panel']), $first->public_id) === '');
        $fail($db->table('cat_products')->where('id', $first->id)->where('sku', 'PANEL-550')->where('family_id', $family)->where('slug', 'fixture-panel')->where('web_published', false)->where('version', 3)->exists());
        $fail($catalogue->product($token, $fp, $at, array_replace($quick, ['name' => 'Duplicate slug', 'type' => 'stock', 'slug' => 'fixture-panel'])) === 'Web slug already exists.');
        $csv = implode(',', CatalogueInput::CSV_HEADER)."\nCSV fixture panel,550,PANELS,,PCS,,000777,,yes,";
        $before = $db->table('cat_products')->count();
        $events = $db->table('cat_events')->count();
        $fail($catalogue->importProducts('', $fp, $at, null, true) === null);
        $preview = $catalogue->importProducts($token, $fp, $at, $csv, false);
        $fail(is_array($preview) && count($preview['rows']) === 1 && $preview['rows'][0]['barcode'] === '000777');
        $fail($db->table('cat_products')->count() === $before && $db->table('cat_events')->count() === $events);
        $bad = $catalogue->importProducts($token, $fp, $at, $csv."\nCSV second,550,PANELS,,PCS,,000777,,,", true);
        $fail(is_array($bad) && str_starts_with($bad['message'], 'CSV row 3:'));
        $fail($db->table('cat_products')->count() === $before && $db->table('cat_events')->count() === $events);
        $saved = $catalogue->importProducts($token, $fp, $at, $csv, true);
        $fail(is_array($saved) && $saved['message'] === '1 products imported successfully.');
        $fail($db->table('cat_products')->where('barcode', '000777')->exists());
        echo "PASS: standard units, master rename, independent families, private web content, CSV preview and atomic import rollback\n";
        $step = 'media gallery usage and primary image lifecycle';
        $gallery = $app->make(Gallery::class);
        $mediaA = str_repeat('a', 32);
        $mediaB = str_repeat('b', 32);
        $mediaV = str_repeat('c', 32);
        foreach ([$mediaA, $mediaB, $mediaV] as $index => $publicId) {
            $db->table('media_assets')->insert(['public_id' => $publicId, 'digest' => hash('sha256', $publicId), 'kind' => $index === 2 ? 'video' : 'image', 'name' => 'Synthetic media '.$index, 'bytes' => 100, 'original_bytes' => 200, 'created_by' => $director->id, 'created_at' => $at]);
        }
        $fail($gallery->listing('', $fp, $at, '', '', '', '', '', 1) === null);
        $fail($gallery->changeLink('', $fp, $at, $first->public_id, $mediaA, 'attach') === null);
        $fail($gallery->changeLink($token, $fp, $at, $first->public_id, $mediaA, 'attach') === '');
        $fail($gallery->changeLink($token, $fp, $at, $first->public_id, $mediaB, 'attach') === '');
        $fail($gallery->changeLink($token, $fp, $at, $first->public_id, $mediaV, 'attach') === '');
        $fail($gallery->changeLink($token, $fp, $at, $first->public_id, $mediaV, 'primary') !== '');
        $fail($gallery->changeLink($token, $fp, $at, $first->public_id, $mediaB, 'primary') === '');
        $fail($db->table('cat_product_media')->where('product_id', $first->id)->where('is_primary', true)->count() === 1);
        $fail($gallery->changeLink($token, $fp, $at, $first->public_id, $mediaB, 'detach') === '');
        $fail($db->table('cat_product_media')->where('product_id', $first->id)->where('is_primary', true)->count() === 1);
        $otherProduct = $db->table('cat_products')->where('id', '<>', $first->id)->first();
        $fail($gallery->changeLink($token, $fp, $at, $otherProduct->public_id, $mediaA, 'attach') === '');
        $used = $gallery->listing($token, $fp, $at, '', 'used', '', '', $first->public_id, 1);
        $unused = $gallery->listing($token, $fp, $at, '', 'unused', 'image', '', '', 1);
        $fail(is_array($used) && $used['usedCount'] === 2 && $used['assets']->total() === 2 && count($used['attached']) === 2);
        $fail(is_array($unused) && $unused['assets']->total() === 1 && $db->table('media_assets')->count() === 3);
        $byCategory = $gallery->listing($token, $fp, $at, '', 'used', 'image', (string) $first->category_id, '', 1);
        $fail(is_array($byCategory) && $byCategory['assets']->total() === 1);
        $fail($gallery->asset('', $fp, $at, $mediaA) === null);
        $assetBefore = $gallery->asset($token, $fp, $at, $mediaA);
        $fail($assetBefore !== null);
        $fail($gallery->rename('', $fp, $at, $mediaA, $assetBefore->name, 'Denied') === null);
        $fail($gallery->rename($token, $fp, $at, $mediaA, $assetBefore->name, '') !== '');
        $fail($gallery->rename($token, $fp, $at, $mediaA, $assetBefore->name, 'Renamed panel') === '');
        $assetAfter = $gallery->asset($token, $fp, $at, $mediaA);
        $fail($assetAfter->name === 'Renamed panel' && $assetAfter->digest === $assetBefore->digest);
        $fail($gallery->rename($token, $fp, $at, $mediaA, $assetBefore->name, 'Stale') !== '');
        $renameEvent = $db->table('cat_events')->where('entity_type', 'media')->where('entity_id', $assetBefore->id)->where('action', 'rename')->first();
        $fail($renameEvent !== null && json_decode($renameEvent->before_state, true)['name'] === $assetBefore->name && json_decode($renameEvent->after_state, true)['name'] === 'Renamed panel');
        $fail($db->table('cat_product_media')->where('media_id', $assetBefore->id)->count() === 2);
        $listed = $catalogue->listing($token, $fp, $at, 'Updated fixture panel');
        $fail(is_array($listed) && $listed['products']->items()[0]->primary_media === $mediaA);
        echo "PASS: private gallery reuse, usage counts, category filter, primary image and authorization\n";

        $step = 'purchase suppliers and draft-only grid';
        $purchases = $app->make(Purchases::class);
        $supplierInput = ['name' => 'Fixture supplier', 'email' => 'supplier@example.invalid', 'phone' => '', 'address' => 'Fixture address'];
        $fail($purchases->supplier('', $fp, $at, $supplierInput) === null);
        $fail($purchases->supplier($token, $fp, $at, $supplierInput) === '');
        $fail($purchases->supplier($token, $fp, $at, $supplierInput) !== '');
        $supplier = $db->table('pur_suppliers')->first();
        $fail($supplier !== null);
        $fail($purchases->supplier($token, $fp, $at, array_replace($supplierInput, ['name' => 'Updated fixture supplier', 'version' => '1']), $supplier->public_id) === '');
        $fail($purchases->supplier($token, $fp, $at, $supplierInput + ['version' => '1'], $supplier->public_id) !== '');
        $stockProduct = $db->table('cat_products')->where('active', true)->where('type', 'stock')->first();
        $fail($stockProduct !== null);
        $suggestions = $purchases->search($token, $fp, $at, $stockProduct->sku);
        $fail(is_array($suggestions) && in_array($stockProduct->sku, array_column($suggestions, 'sku'), true));
        $draftInput = ['supplier' => $supplier->public_id, 'reference' => 'FIXTURE-001', 'request_key' => str_repeat('a', 32), 'rows' => [['identifier' => $stockProduct->sku, 'quantity' => '1', 'cost' => '100.125']]];
        $fail($purchases->draft('', $fp, $at, $draftInput) === null);
        $bad = $draftInput;
        $bad['rows'][] = ['identifier' => 'UNKNOWN-FIXTURE-PRODUCT', 'quantity' => '1', 'cost' => '10'];
        $fail($purchases->draft($token, $fp, $at, $bad) !== '' && ! $db->table('pur_drafts')->exists());
        // Choose a quantity of one full purchase unit; existing synthetic stock products use whole-unit conversion.
        $fail($purchases->draft($token, $fp, $at, $draftInput) === '');
        $fail($purchases->draft($token, $fp, $at, $draftInput) === '' && $db->table('pur_drafts')->count() === 1);
        $fail($purchases->draft($token, $fp, $at, array_replace($draftInput, ['reference' => 'DIFFERENT'])) !== '');
        $line = $db->table('pur_draft_lines')->first();
        $fail($line !== null && (int) $line->product_id === (int) $stockProduct->id && $line->billed_amount === '100.13');
        $history = $purchases->listing($token, $fp, $at, '', $supplier->public_id);
        $fail(is_array($history) && $history['drafts']->total() === 1);
        $filtered = $purchases->listing($token, $fp, $at, '', str_repeat('f', 32));
        $fail(is_array($filtered) && $filtered['drafts']->total() === 0);
        $fail($purchases->draft($token, $fp, $at, array_replace($draftInput, ['row_count' => '2'])) !== '' && $db->table('pur_drafts')->count() === 1);
        $selectedDraft = $db->table('pur_drafts')->first();
        $detail = $purchases->listing($token, $fp, $at, $selectedDraft->public_id, $supplier->public_id);
        $fail(is_array($detail) && $detail['subtotal'] === '100.13');
        $db->table('iam_employee_permissions')->insert(['employee_id' => $director->id, 'branch_id' => $mainBranch, 'permission_code' => 'purchases.manage', 'effect' => 'deny']);
        $fail($purchases->draft($token, $fp, $at, $draftInput) === null);
        $db->table('iam_employee_permissions')->where('employee_id', $director->id)->where('permission_code', 'purchases.manage')->delete();
        echo "PASS: supplier audit/version, exact product identity, atomic draft, decimal rounding, replay and write denial\n";

        $db->table('iam_employee_permissions')->insert(['employee_id' => $director->id, 'branch_id' => $mainBranch, 'permission_code' => 'catalogue.read', 'effect' => 'deny']);
        $fail($catalogue->listing($token, $fp, $at) === null);
        $db->table('iam_employee_permissions')->where('employee_id', $director->id)->where('permission_code', 'catalogue.read')->delete();
        $db->table('iam_employee_permissions')->insert(['employee_id' => $director->id, 'branch_id' => $newBranch, 'permission_code' => 'catalogue.manage', 'effect' => 'deny']);
        $fail($catalogue->product($token, $fp, $at + 31, $product) === null);
        $fail($catalogue->quickProducts($token, $fp, $at + 31, [$quick]) === null);
        $fail($catalogue->standardUnits($token, $fp, $at + 31) === null);
        $fail($catalogue->importProducts($token, $fp, $at + 31, $csv, true) === null);
        $fail($gallery->changeLink($token, $fp, $at + 31, $first->public_id, $mediaA, 'detach') === null);
        $fail($gallery->rename($token, $fp, $at + 31, $mediaA, 'Renamed panel', 'Denied') === null);
        echo "PASS: catalogue automatic codes, SKU, same-session writes without TOTP consumption, atomic grid rollback, unit defaults, versioned edit, audit, certificate and explicit deny checks\n";

    } finally {
        $db->rollBack();
    }
    $step = 'activation fixture rollback';
    foreach (['org_branches', 'org_warehouses', 'iam_employees', 'iam_devices', 'iam_device_certificates', 'iam_staff_sessions', 'iam_role_permissions', 'iam_employee_permissions', 'iam_security_events', 'iam_totp_credentials', 'iam_auth_limits', 'iam_device_invites', 'iam_staff_activation_invites', 'org_terminals', 'iam_device_terminals', 'iam_director_recovery_tokens', 'cat_categories', 'cat_brands', 'cat_units', 'cat_products', 'cat_events', 'cat_families', 'media_assets', 'cat_product_media', 'pur_suppliers', 'pur_drafts', 'pur_draft_lines', 'pur_events'] as $table) {
        $fail(! $db->table($table)->exists());
    }
    $fail($db->table('iam_initialization')->where('id', 1)->whereNull('completed_at')->exists());
    echo "PASS: all synthetic identity fixture rows rolled back\n";
} catch (Throwable) {
    fwrite(STDERR, 'STOP: identity integration failed at '.$step.'; no raw SQL or credentials printed'.PHP_EOL);
    exit(1);
}
