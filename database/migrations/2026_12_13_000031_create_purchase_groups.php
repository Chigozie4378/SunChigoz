<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_groups', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 32)->unique();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('org_warehouses')->restrictOnDelete();
            $table->string('vehicle', 120);
            $table->date('arrival_date');
            $table->char('request_key', 32);
            $table->char('request_digest', 64);
            $table->foreignId('created_by')->constrained('iam_employees')->restrictOnDelete();
            $table->unsignedBigInteger('created_at');
            $table->unique(['branch_id', 'request_key']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
