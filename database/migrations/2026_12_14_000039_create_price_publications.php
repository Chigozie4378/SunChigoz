<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_price_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->unique()->constrained('pur_price_proposals')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('cat_products')->restrictOnDelete();
            $table->decimal('cost_floor', 19, 6);
            $table->foreignId('approved_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('effective_at');
            $table->string('reason', 240);
            $table->index(['product_id', 'effective_at', 'id'], 'pur_price_effective_lookup');
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
