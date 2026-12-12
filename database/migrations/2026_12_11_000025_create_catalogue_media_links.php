<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_product_media', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained('cat_products')->restrictOnDelete();
            $table->foreignId('media_id')->constrained('media_assets')->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->primary(['product_id', 'media_id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
