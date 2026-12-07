<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_totp_credentials', function (Blueprint $table): void {
            $table->foreignId('employee_id')->primary()->constrained('iam_employees')->restrictOnDelete();
            $table->text('encrypted_secret');
            $table->unsignedBigInteger('last_step')->nullable();
        });
        Schema::create('iam_device_invites', function (Blueprint $table): void {
            $table->char('token_hash', 64)->primary();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('expires_at');
            $table->unsignedBigInteger('used_at')->nullable();
            $table->foreignId('device_id')->nullable()->constrained('iam_devices')->restrictOnDelete();
        });
        Schema::create('iam_auth_limits', function (Blueprint $table): void {
            $table->char('scope_hash', 64)->primary();
            $table->unsignedInteger('attempts');
            $table->unsignedBigInteger('reset_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('MFA and rate limit data requires reviewed restoration.');
    }
};
