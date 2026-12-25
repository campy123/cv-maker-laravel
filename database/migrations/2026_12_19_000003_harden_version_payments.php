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

        // Legacy attempts were left unlinked by the Phase 1 backfill, so these
        // constraints apply to new version-specific attempts without rewriting history.
        DB::statement("CREATE UNIQUE INDEX payments_one_pending_per_version ON payments (resume_version_id) WHERE resume_version_id IS NOT NULL AND status = 'pending'");

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER payments_validate_version_insert
            BEFORE INSERT ON payments
            WHEN NEW.resume_version_id IS NULL
                OR NOT EXISTS (
                    SELECT 1
                    FROM resume_versions rv
                    JOIN resumes r ON r.id = rv.resume_id
                    WHERE rv.id = NEW.resume_version_id
                      AND rv.resume_id = NEW.resume_id
                      AND r.user_id = NEW.user_id
                )
                OR NEW.amount != 1000
                OR NEW.currency != 'XOF'
                OR NEW.status NOT IN ('pending', 'paid', 'failed', 'cancelled')
                OR NEW.status = 'paid'
            BEGIN
                SELECT RAISE(ABORT, 'Invalid version payment');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER payments_validate_version_update
            BEFORE UPDATE OF resume_id, resume_version_id, user_id, amount, currency ON payments
            WHEN NEW.resume_version_id IS NULL
                OR NOT EXISTS (
                    SELECT 1
                    FROM resume_versions rv
                    JOIN resumes r ON r.id = rv.resume_id
                    WHERE rv.id = NEW.resume_version_id
                      AND rv.resume_id = NEW.resume_id
                      AND r.user_id = NEW.user_id
                )
                OR NEW.amount != 1000
                OR NEW.currency != 'XOF'
            BEGIN
                SELECT RAISE(ABORT, 'Invalid version payment');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER payments_validate_status_transition
            BEFORE UPDATE OF status ON payments
            WHEN NEW.status NOT IN ('pending', 'paid', 'failed', 'cancelled')
                OR (
                    NEW.status != OLD.status
                    AND NOT (OLD.status = 'pending' AND NEW.status IN ('paid', 'failed', 'cancelled'))
                )
                OR (NEW.status = 'paid' AND (NEW.transaction_id IS NULL OR NEW.paid_at IS NULL))
            BEGIN
                SELECT RAISE(ABORT, 'Invalid payment status transition');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER payments_prevent_duplicate_paid_insert
            BEFORE INSERT ON payments
            WHEN NEW.status = 'paid'
                AND EXISTS (
                    SELECT 1 FROM payments p
                    WHERE p.resume_version_id = NEW.resume_version_id
                      AND p.status = 'paid'
                )
            BEGIN
                SELECT RAISE(ABORT, 'Resume version already paid');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER payments_prevent_duplicate_paid_update
            BEFORE UPDATE OF status ON payments
            WHEN NEW.status = 'paid'
                AND OLD.status != 'paid'
                AND EXISTS (
                    SELECT 1 FROM payments p
                    WHERE p.resume_version_id = NEW.resume_version_id
                      AND p.status = 'paid'
                      AND p.id != OLD.id
                )
            BEGIN
                SELECT RAISE(ABORT, 'Resume version already paid');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER payments_price_immutable
            BEFORE UPDATE OF amount, currency ON payments
            BEGIN
                SELECT RAISE(ABORT, 'Payment amount and currency are immutable');
            END;
        SQL);
    }

    public function down(): void
    {
        if (DB::connection($this->getConnection())->getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS payments_validate_version_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS payments_validate_version_update');
        DB::unprepared('DROP TRIGGER IF EXISTS payments_validate_status_transition');
        DB::unprepared('DROP TRIGGER IF EXISTS payments_prevent_duplicate_paid_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS payments_prevent_duplicate_paid_update');
        DB::unprepared('DROP TRIGGER IF EXISTS payments_price_immutable');
        DB::statement('DROP INDEX IF EXISTS payments_one_pending_per_version');
    }
};
