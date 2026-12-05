<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Modules\Identity\Domain\DeviceCredential;
use Modules\Identity\Domain\Role;
use Modules\Organization\PublicApi\Branches;

final readonly class InitialDevice
{
    public function __construct(private Branches $branches) {}

    public function stage(string $name, DeviceCredential $credential): void
    {
        $name = trim($name);
        if ($name === '' || strlen($name) > 120 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            throw new InvalidArgumentException('Invalid device label.');
        }
        DB::transaction(function () use ($name, $credential): void {
            $marker = DB::table('iam_initialization')->where('id', 1)->lockForUpdate()->first();
            $director = DB::table('iam_employees')->where('role_code', Role::Director->value)->where('status', 'pending')->lockForUpdate()->first();
            if ($marker === null || $marker->completed_at === null || $director === null || $director->password_hash !== null
                || DB::table('iam_employees')->count() !== 1 || DB::table('iam_staff_sessions')->exists()) {
                throw new LogicException('Initial device setup unavailable.');
            }
            $assignment = DB::table('iam_employee_branches')->where('employee_id', $director->id)->get();
            if ($assignment->count() !== 1 || ! $this->branches->isActive((int) $assignment[0]->branch_id)) {
                throw new LogicException('Initial branch assignment invalid.');
            }
            $branchId = (int) $assignment[0]->branch_id;
            if (DB::table('iam_devices')->exists() || DB::table('iam_device_certificates')->exists()) {
                $same = DB::table('iam_devices as d')->join('iam_device_certificates as c', 'c.device_id', '=', 'd.id')
                    ->where('d.branch_id', $branchId)->where('d.name', $name)->where('d.status', 'pending')
                    ->where('c.status', 'pending')->where('c.sha256', $credential->sha256)->where('c.serial', $credential->serial)
                    ->where('c.valid_from', $credential->validFrom)->where('c.expires_at', $credential->expiresAt)->exists();
                if ($same && DB::table('iam_devices')->count() === 1 && DB::table('iam_device_certificates')->count() === 1) {
                    return;
                }
                throw new LogicException('Existing device state; no automatic overwrite.');
            }
            $device = DB::table('iam_devices')->insertGetId(['branch_id' => $branchId, 'name' => $name, 'status' => 'pending']);
            DB::table('iam_device_certificates')->insert([
                'device_id' => $device, 'sha256' => $credential->sha256, 'serial' => $credential->serial,
                'status' => 'pending', 'valid_from' => $credential->validFrom, 'expires_at' => $credential->expiresAt,
            ]);
            DB::table('iam_security_events')->insert([
                'action' => 'initial_device.staged', 'subject_employee_id' => $director->id,
                'branch_id' => $branchId, 'actor_kind' => 'local_bootstrap', 'occurred_at' => time(),
            ]);
        }, 3);
    }
}
