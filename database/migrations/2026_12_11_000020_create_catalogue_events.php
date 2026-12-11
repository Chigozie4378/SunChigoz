<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('entity_type', 24);
            $table->unsignedBigInteger('entity_id');
            $table->string('action', 24);
            $table->json('before_state')->nullable();
            $table->json('after_state');
            $table->string('reason', 240)->nullable();
            $table->unsignedBigInteger('occurred_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
