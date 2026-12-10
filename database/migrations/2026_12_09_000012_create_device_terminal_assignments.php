<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_device_terminals', function (Blueprint $table): void {
            $table->foreignId('device_id')->primary()->constrained('iam_devices')->restrictOnDelete();
            $table->foreignId('terminal_id')->unique()->constrained('org_terminals')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Terminal assignment data requires reviewed restoration.');
    }
};
