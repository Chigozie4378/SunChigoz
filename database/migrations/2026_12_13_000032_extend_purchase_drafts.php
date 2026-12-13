<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pur_drafts', function (Blueprint $table): void {
            $table->string('reference', 100)->nullable()->change();
            $table->foreignId('group_id')->nullable()->constrained('pur_groups')->restrictOnDelete();
            $table->date('invoice_date')->nullable();
            $table->decimal('discount_amount', 19, 2)->default('0.00');
            $table->decimal('tax_amount', 19, 2)->default('0.00');
            $table->unsignedBigInteger('version')->default(1);
            $table->string('status', 20)->default('draft');
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
