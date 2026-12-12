<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_drafts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 32)->unique();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('pur_suppliers')->restrictOnDelete();
            $table->string('supplier_name', 160);
            $table->string('reference', 100);
            $table->char('request_key', 32);
            $table->char('request_digest', 64);
            $table->foreignId('created_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('created_at');
            $table->unique(['branch_id', 'request_key']);
            $table->unique(['branch_id', 'supplier_id', 'reference'], 'pur_drafts_supplier_reference_unique');
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
