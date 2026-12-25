<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection($this->getConnection())->getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER resume_versions_immutable_update
            BEFORE UPDATE ON resume_versions
            BEGIN
                SELECT RAISE(ABORT, 'Resume snapshots are immutable');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER resume_versions_immutable_delete
            BEFORE DELETE ON resume_versions
            WHEN EXISTS (SELECT 1 FROM resumes WHERE id = OLD.resume_id)
            BEGIN
                SELECT RAISE(ABORT, 'Resume snapshots cannot be deleted');
            END;
        SQL);
    }

    public function down(): void
    {
        if (DB::connection($this->getConnection())->getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS resume_versions_immutable_update');
        DB::unprepared('DROP TRIGGER IF EXISTS resume_versions_immutable_delete');
    }
};
