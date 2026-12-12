<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 32)->unique();
            $table->char('digest', 64)->unique();
            $table->char('thumbnail_digest', 64)->nullable();
            $table->enum('kind', ['image', 'video']);
            $table->string('name', 160);
            $table->unsignedBigInteger('bytes');
            $table->unsignedBigInteger('original_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('created_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
