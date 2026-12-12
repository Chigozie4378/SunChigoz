<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_draft_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('draft_id')->constrained('pur_drafts')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('cat_products')->restrictOnDelete();
            $table->char('product_public_id', 32);
            $table->unsignedSmallInteger('line_no');
            $table->string('sku', 80);
            $table->string('product_name', 160);
            $table->string('unit_code', 32);
            $table->decimal('purchase_factor', 19, 6);
            $table->decimal('billed_qty', 19, 6);
            $table->decimal('base_qty', 19, 6);
            $table->decimal('unit_cost', 19, 6);
            $table->decimal('billed_amount', 19, 2);
            $table->unique(['draft_id', 'line_no']);
            $table->unique(['draft_id', 'product_id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
