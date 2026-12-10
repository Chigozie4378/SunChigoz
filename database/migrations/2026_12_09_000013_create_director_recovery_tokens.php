<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_director_recovery_tokens', function (Blueprint $table): void {
            $table->foreignId('employee_id')->primary()->constrained('iam_employees')->restrictOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->unsignedBigInteger('issued_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Recovery material requires reviewed restoration.');
    }
};
