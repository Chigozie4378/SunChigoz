<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_staff_activation_invites', function (Blueprint $table): void {
            $table->foreignId('employee_id')->primary()->constrained('iam_employees')->restrictOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->foreignId('issued_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('expires_at');
            $table->unsignedBigInteger('used_at')->nullable();
        });
    }

    public function down(): void
    {
        throw new LogicException('Staff activation data requires reviewed restoration.');
    }
};
