<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE iam_security_events ADD COLUMN actor_employee_id BIGINT UNSIGNED NULL, ADD CONSTRAINT iam_security_events_actor_fk FOREIGN KEY (actor_employee_id) REFERENCES iam_employees(id) ON DELETE RESTRICT');
    }

    public function down(): void
    {
        throw new LogicException('Security audit data requires reviewed restoration.');
    }
};
