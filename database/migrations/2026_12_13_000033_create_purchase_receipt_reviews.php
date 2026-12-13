<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_receipt_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('draft_id')->unique()->constrained('pur_drafts')->restrictOnDelete();
            $table->decimal('calculated_total', 19, 2);
            $table->decimal('physical_total', 19, 2);
            $table->string('outcome', 20);
            $table->string('reason', 240)->nullable();
            $table->foreignId('reviewed_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('reviewed_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
