<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_cost_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('pur_groups')->restrictOnDelete();
            $table->unsignedInteger('group_version');
            $table->string('method', 40);
            $table->decimal('net_amount', 19, 2);
            $table->decimal('expense_amount', 19, 2);
            $table->decimal('landed_amount', 19, 2);
            $table->json('expense_inputs');
            $table->string('reason', 240);
            $table->foreignId('approved_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('approved_at');
            $table->unique(['group_id', 'group_version']);
        });
        Schema::create('pur_cost_lines', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 32)->unique();
            $table->foreignId('cost_version_id')->constrained('pur_cost_versions')->restrictOnDelete();
            $table->foreignId('draft_line_id')->constrained('pur_draft_lines')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('cat_products')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('pur_suppliers')->restrictOnDelete();
            $table->decimal('quote_base', 19, 6);
            $table->decimal('net_amount', 19, 2);
            $table->decimal('expense_amount', 19, 2);
            $table->decimal('landed_amount', 19, 2);
            $table->decimal('base_cost', 19, 6);
            $table->json('inputs');
            $table->unique(['cost_version_id', 'draft_line_id']);
            $table->index(['product_id', 'supplier_id', 'id']);
        });
        Schema::create('pur_cost_reviews', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 32)->unique();
            $table->foreignId('cost_line_id')->unique()->constrained('pur_cost_lines')->restrictOnDelete();
            $table->foreignId('previous_line_id')->constrained('pur_cost_lines')->restrictOnDelete();
            $table->string('direction', 10);
            $table->foreignId('reviewed_by')->nullable()->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('reviewed_at')->nullable();
            $table->string('reason', 240)->nullable();
        });
        Schema::create('pur_price_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('cat_products')->restrictOnDelete();
            $table->foreignId('cost_line_id')->constrained('pur_cost_lines')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->decimal('bulk', 19, 2);
            $table->decimal('wholesale', 19, 2);
            $table->decimal('retail', 19, 2);
            $table->string('reason', 240);
            $table->foreignId('created_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('created_at');
            $table->unique(['product_id', 'version']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
