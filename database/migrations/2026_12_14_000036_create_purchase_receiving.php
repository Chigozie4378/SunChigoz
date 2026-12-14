<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_receivings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('draft_id')->unique()->constrained('pur_drafts')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('org_warehouses')->restrictOnDelete();
            $table->foreignId('received_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('received_at');
        });
        Schema::create('pur_receiving_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('receiving_id')->constrained('pur_receivings')->restrictOnDelete();
            $table->foreignId('draft_line_id')->unique()->constrained('pur_draft_lines')->restrictOnDelete();
            $table->decimal('accepted_qty', 19, 6);
            $table->decimal('damaged_qty', 19, 6);
            $table->decimal('missing_qty', 19, 6);
            $table->decimal('accepted_base_qty', 19, 6);
            $table->decimal('damaged_base_qty', 19, 6);
            $table->decimal('missing_base_qty', 19, 6);
            $table->string('reason', 240)->nullable();
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
