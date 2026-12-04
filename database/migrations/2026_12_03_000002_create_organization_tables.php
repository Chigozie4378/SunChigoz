<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_branches', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->boolean('active')->default(true);
        });
        Schema::create('org_warehouses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('org_branches')->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name', 120);
            $table->boolean('active')->default(true);
            $table->unique(['branch_id', 'code']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Organization data requires reviewed restoration; automatic drop forbidden.');
    }
};
