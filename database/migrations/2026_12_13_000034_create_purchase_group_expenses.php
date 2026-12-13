<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_group_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('pur_groups')->restrictOnDelete();
            $table->char('request_key', 32);
            $table->char('request_digest', 64);
            $table->string('kind', 20);
            $table->string('description', 240);
            $table->decimal('amount', 19, 2);
            $table->foreignId('created_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('created_at');
            $table->unique(['group_id', 'request_key']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
