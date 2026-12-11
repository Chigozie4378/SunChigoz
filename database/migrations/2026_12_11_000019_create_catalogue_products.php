<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_products', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 32)->unique();
            $table->string('sku', 64)->unique();
            $table->string('barcode', 64)->nullable()->unique();
            $table->string('name', 160);
            $table->string('model', 120)->nullable();
            $table->foreignId('category_id')->constrained('cat_categories')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('cat_brands')->restrictOnDelete();
            $table->foreignId('base_unit_id')->constrained('cat_units')->restrictOnDelete();
            $table->foreignId('purchase_unit_id')->constrained('cat_units')->restrictOnDelete();
            $table->foreignId('sale_unit_id')->constrained('cat_units')->restrictOnDelete();
            $table->decimal('purchase_factor', 19, 6);
            $table->decimal('sale_factor', 19, 6);
            $table->enum('type', ['stock', 'service']);
            $table->boolean('divisible');
            $table->boolean('serial_required');
            $table->boolean('batch_tracking');
            $table->unsignedSmallInteger('warranty_months');
            $table->json('attributes');
            $table->string('identity_key', 64)->index();
            $table->boolean('active')->default(true);
            $table->boolean('web_published')->default(false);
            $table->unsignedBigInteger('version')->default(1);
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
