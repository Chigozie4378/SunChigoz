<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iam_staff_activation_invites', function (Blueprint $table): void {
            $table->string('purpose', 16)->default('initial');
        });
    }

    public function down(): void
    {
        throw new LogicException('Invitation history requires reviewed restoration.');
    }
};
