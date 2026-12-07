<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('iam_initialization')->where('id', 1)->lockForUpdate()->first();
            if (DB::table('iam_employees')->where('role_code', 'director')->where('status', 'active')->exists()) {
                foreach (['staff.create', 'staff.block', 'roles.assign'] as $permission) {
                    DB::table('iam_role_permissions')->insertOrIgnore(['role_code' => 'director', 'permission_code' => $permission]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Director grants require reviewed restoration.');
    }
};
