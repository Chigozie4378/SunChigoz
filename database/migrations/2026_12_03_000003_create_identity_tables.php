<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_roles', function (Blueprint $table): void {
            $table->string('code', 32)->primary();
        });
        Schema::create('iam_permissions', function (Blueprint $table): void {
            $table->string('code', 80)->primary();
            $table->boolean('protected')->default(true);
        });
        Schema::create('iam_employees', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 254)->unique();
            $table->string('role_code', 32);
            $table->foreign('role_code')->references('code')->on('iam_roles')->restrictOnDelete();
            $table->string('status', 16)->default('pending');
            $table->string('password_hash', 255)->nullable();
            $table->unsignedBigInteger('authorization_version')->default(1);
        });
        Schema::create('iam_employee_branches', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained('iam_employees')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->primary(['employee_id', 'branch_id']);
        });
        Schema::create('iam_role_permissions', function (Blueprint $table): void {
            $table->string('role_code', 32);
            $table->string('permission_code', 80);
            $table->foreign('role_code')->references('code')->on('iam_roles')->restrictOnDelete();
            $table->foreign('permission_code')->references('code')->on('iam_permissions')->restrictOnDelete();
            $table->primary(['role_code', 'permission_code']);
        });
        Schema::create('iam_employee_permissions', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained('iam_employees')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->string('permission_code', 80);
            $table->foreign('permission_code')->references('code')->on('iam_permissions')->restrictOnDelete();
            $table->enum('effect', ['allow', 'deny']);
            $table->primary(['employee_id', 'branch_id', 'permission_code']);
        });
        Schema::create('iam_initialization', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('completed_at')->nullable();
        });
        Schema::create('iam_security_events', function (Blueprint $table): void {
            $table->id();
            $table->string('action', 80);
            $table->foreignId('subject_employee_id')->constrained('iam_employees')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->string('actor_kind', 32);
            $table->unsignedBigInteger('occurred_at');
        });
        // Historical migration snapshots its initial codes; never import a changing registry.
        foreach (['director', 'manager', 'digiter', 'staff', 'cashier', 'accountant'] as $role) {
            DB::table('iam_roles')->insert(['code' => $role]);
        }
        DB::table('iam_permissions')->insert(['code' => 'management.access', 'protected' => false]);
        foreach (['staff.create', 'staff.edit', 'staff.block', 'roles.assign', 'roles.permissions.update', 'devices.approve', 'devices.revoke', 'branches.manage'] as $permission) {
            DB::table('iam_permissions')->insert(['code' => $permission, 'protected' => true]);
        }
        // All capabilities remain denied until an explicit reviewed grant is installed.
        // No role or user grants, no users, no sessions and no devices are seeded.
        DB::table('iam_initialization')->insert(['id' => 1]);
    }

    public function down(): void
    {
        throw new LogicException('Identity data requires reviewed restoration; automatic drop forbidden.');
    }
};
