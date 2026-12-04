<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('status', 16)->default('pending');
        });
        Schema::create('iam_device_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('device_id')->constrained('iam_devices')->restrictOnDelete();
            $table->char('sha256', 64)->unique();
            $table->string('serial', 128);
            $table->string('status', 16)->default('pending');
            $table->unsignedBigInteger('valid_from');
            $table->unsignedBigInteger('expires_at');
        });
        Schema::create('iam_staff_sessions', function (Blueprint $table): void {
            $table->char('session_hash', 64)->primary();
            $table->foreignId('employee_id')->constrained('iam_employees')->restrictOnDelete();
            $table->foreignId('device_id')->constrained('iam_devices')->restrictOnDelete();
            $table->foreignId('certificate_id')->constrained('iam_device_certificates')->restrictOnDelete();
            $table->unsignedBigInteger('authorization_version');
            $table->unsignedBigInteger('authenticated_at');
            $table->unsignedBigInteger('mfa_verified_at')->nullable();
            $table->unsignedBigInteger('last_seen_at');
            $table->unsignedBigInteger('revoked_at')->nullable();
        });
    }

    public function down(): void
    {
        throw new LogicException('Device/session data requires reviewed restoration; automatic drop forbidden.');
    }
};
