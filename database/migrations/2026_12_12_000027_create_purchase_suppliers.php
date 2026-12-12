<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pur_suppliers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 32)->unique();
            $table->char('name_key', 64)->unique();
            $table->string('name', 160);
            $table->string('phone', 40);
            $table->string('email', 254);
            $table->string('address', 240);
            $table->unsignedBigInteger('version')->default(1);
        });
    }

    public function down(): void
    {
        throw new LogicException('Reviewed restoration required; no destructive rollback.');
    }
};
