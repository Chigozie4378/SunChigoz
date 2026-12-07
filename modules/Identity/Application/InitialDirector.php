<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Modules\Identity\Domain\Role;
use Modules\Organization\PublicApi\Branches;

final readonly class InitialDirector
{
    public function __construct(private Branches $branches) {}

    public function stage(string $name, string $email, string $branch, string $warehouse): void
    {
        $email = strtolower(trim($email));
        $name = trim($name);
        $branch = trim($branch);
        $warehouse = trim($warehouse);
        foreach ([$name, $branch, $warehouse] as $value) {
            if ($value === '' || strlen($value) > 120 || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                throw new InvalidArgumentException('Invalid name or organization label.');
            }
        }
        if ($email !== '' && (strlen($email) > 254 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[^\x21-\x7e]/', $email))) {
            throw new InvalidArgumentException('Invalid employee email.');
        }
        DB::transaction(function () use ($name, $email, $branch, $warehouse): void {
            $marker = DB::table('iam_initialization')->where('id', 1)->lockForUpdate()->first();
            if ($marker === null || $marker->completed_at !== null || DB::table('iam_employees')->exists()) {
                throw new LogicException('Initial Director already staged or initialization state invalid.');
            }
            $branchId = $this->branches->initialize($branch, $warehouse);
            $employeeId = DB::table('iam_employees')->insertGetId([
                'name' => $name, 'email' => $email === '' ? null : $email, 'role_code' => Role::Director->value,
                'status' => 'pending', 'authorization_version' => 1,
            ]);
            DB::table('iam_employee_branches')->insert(['employee_id' => $employeeId, 'branch_id' => $branchId]);
            DB::table('iam_security_events')->insert([
                'action' => 'initial_director.staged', 'subject_employee_id' => $employeeId,
                'branch_id' => $branchId, 'actor_kind' => 'local_bootstrap', 'occurred_at' => time(),
            ]);
            DB::table('iam_initialization')->where('id', 1)->update(['completed_at' => time()]);
        }, 3);
    }
}
