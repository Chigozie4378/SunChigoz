<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cat_products', function (Blueprint $table): void {
            $table->foreignId('family_id')->nullable()->constrained('cat_families')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->string('slug', 160)->nullable()->unique();
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 320)->nullable();
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
