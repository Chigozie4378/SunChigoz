<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // One atomic MySQL 8.4 DDL statement; preserve existing contact emails and pending accounts.
        DB::statement('ALTER TABLE iam_employees ADD COLUMN username VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL, ADD UNIQUE INDEX iam_employees_username_unique (username), MODIFY COLUMN email VARCHAR(254) NULL');
    }

    public function down(): void
    {
        throw new LogicException('Username data requires reviewed restoration.');
    }
};
