<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection($this->getConnection());
        $driver = $connection->getDriverName();
        if ($driver === 'mariadb') {
            throw new RuntimeException('MariaDB is not the selected production engine and has not been verified for these MySQL triggers.');
        }
        if ($driver !== 'mysql') {
            return;
        }

        $serverVersion = (string) $connection->selectOne('SELECT VERSION() AS version')->version;
        if (stripos($serverVersion, 'MariaDB') !== false) {
            throw new RuntimeException(
                'The production integrity migration targets MySQL 8.x; MariaDB runtime compatibility has not been verified.'
            );
        }

        if (!preg_match('/^(\d+\.\d+\.\d+)/', $serverVersion, $versionParts)
            || version_compare($versionParts[1], '8.0.16', '<')) {
            throw new RuntimeException('MySQL 8.0.16 or later is required for this integrity migration.');
        }

        $nonInnoDbTables = $connection->table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $connection->getDatabaseName())
            ->whereIn('TABLE_NAME', ['users', 'resumes', 'resume_versions', 'payments'])
            ->where('ENGINE', '!=', 'InnoDB')
            ->pluck('TABLE_NAME');
        if ($nonInnoDbTables->isNotEmpty()) {
            throw new RuntimeException('CV Maker integrity constraints require InnoDB for users, resumes, resume_versions, and payments.');
        }

        $duplicatePending = $connection->table('payments')
            ->select('resume_version_id')
            ->whereNotNull('resume_version_id')
            ->where('status', 'pending')
            ->groupBy('resume_version_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        if ($duplicatePending) {
            throw new RuntimeException('Existing duplicate pending payments must be reviewed before adding the MySQL unique guard. No payment rows were changed.');
        }

        if (!Schema::connection($this->getConnection())->hasColumn('payments', 'pending_resume_version_id')) {
            $connection->statement(<<<'SQL'
                ALTER TABLE payments
                    ADD COLUMN pending_resume_version_id BIGINT UNSIGNED
                        GENERATED ALWAYS AS (
                            CASE WHEN status = 'pending' THEN resume_version_id ELSE NULL END
                        ) STORED,
                    ADD UNIQUE KEY payments_one_pending_per_version (pending_resume_version_id)
                SQL);
        }

        if (!Schema::connection($this->getConnection())->hasTable('resume_version_paid_guards')) {
            Schema::connection($this->getConnection())->create('resume_version_paid_guards', function (Blueprint $table): void {
                $table->unsignedBigInteger('resume_version_id')->primary();
                $table->unsignedBigInteger('payment_id')->unique();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('resume_version_id')
                    ->references('id')->on('resume_versions')->cascadeOnDelete();
                $table->foreign('payment_id')
                    ->references('id')->on('payments')->cascadeOnDelete();
            });
        }

        // Preserve legacy paid rows (including multiple historical rows for a
        // baseline) while reserving exactly one paid-version guard per version.
        $connection->statement(<<<'SQL'
            INSERT IGNORE INTO resume_version_paid_guards (resume_version_id, payment_id, created_at)
            SELECT p.resume_version_id, MIN(p.id), CURRENT_TIMESTAMP
            FROM payments p
            WHERE p.status = 'paid' AND p.resume_version_id IS NOT NULL
            GROUP BY p.resume_version_id
            SQL);

        $this->createTrigger($connection, <<<'SQL'
            CREATE TRIGGER resume_versions_validate_insert
            BEFORE INSERT ON resume_versions
            FOR EACH ROW
            BEGIN
                IF NEW.version_number < 1
                    OR NEW.source NOT IN ('prepared', 'legacy_baseline')
                    OR JSON_TYPE(NEW.snapshot) <> 'OBJECT'
                    OR NEW.content_hash NOT REGEXP '^[0-9a-f]{64}$' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid resume snapshot metadata';
                END IF;
            END
            SQL);

        $this->createTrigger($connection, <<<'SQL'
            CREATE TRIGGER resume_versions_immutable_update
            BEFORE UPDATE ON resume_versions
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Resume snapshots are immutable';
            END
            SQL);

        $this->createTrigger($connection, <<<'SQL'
            CREATE TRIGGER resume_versions_immutable_delete
            BEFORE DELETE ON resume_versions
            FOR EACH ROW
            BEGIN
                IF EXISTS (SELECT 1 FROM resumes WHERE id = OLD.resume_id) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Resume snapshots cannot be deleted';
                END IF;
            END
            SQL);

        $this->createTrigger($connection, <<<'SQL'
            CREATE TRIGGER payments_mysql_validate_insert
            BEFORE INSERT ON payments
            FOR EACH ROW
            BEGIN
                IF NEW.resume_version_id IS NULL
                    OR NEW.amount <> 1000
                    OR NEW.currency <> 'XOF'
                    OR NEW.status NOT IN ('pending', 'paid', 'failed', 'cancelled') THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid version payment';
                END IF;

                IF NEW.status = 'paid' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A payment must be confirmed through a pending attempt';
                END IF;

                IF NOT EXISTS (
                    SELECT 1
                    FROM resume_versions rv
                    JOIN resumes r ON r.id = rv.resume_id
                    WHERE rv.id = NEW.resume_version_id
                      AND rv.resume_id = NEW.resume_id
                      AND r.user_id = NEW.user_id
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment ownership and version relationships are inconsistent';
                END IF;
            END
            SQL);

        $this->createTrigger($connection, <<<'SQL'
            CREATE TRIGGER payments_mysql_validate_update
            BEFORE UPDATE ON payments
            FOR EACH ROW
            BEGIN
                IF NOT (NEW.user_id <=> OLD.user_id)
                    OR NOT (NEW.resume_id <=> OLD.resume_id)
                    OR NOT (NEW.resume_version_id <=> OLD.resume_version_id)
                    OR NOT (NEW.amount <=> OLD.amount)
                    OR NOT (NEW.currency <=> OLD.currency) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment ownership, version, amount, and currency are immutable';
                END IF;

                IF NEW.status NOT IN ('pending', 'paid', 'failed', 'cancelled')
                    OR (NEW.status <> OLD.status
                        AND NOT (OLD.status = 'pending' AND NEW.status IN ('paid', 'failed', 'cancelled'))) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid payment status transition';
                END IF;

                IF NEW.status = 'paid'
                    AND (NEW.resume_version_id IS NULL OR NEW.amount <> 1000 OR NEW.currency <> 'XOF'
                        OR NEW.transaction_id IS NULL OR TRIM(NEW.transaction_id) = '' OR NEW.paid_at IS NULL) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A paid payment requires a coherent version and confirmation details';
                END IF;

                IF NEW.resume_version_id IS NOT NULL AND NOT EXISTS (
                    SELECT 1
                    FROM resume_versions rv
                    JOIN resumes r ON r.id = rv.resume_id
                    WHERE rv.id = NEW.resume_version_id
                      AND rv.resume_id = NEW.resume_id
                      AND r.user_id = NEW.user_id
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment ownership and version relationships are inconsistent';
                END IF;

                IF NEW.status = 'paid' AND OLD.status <> 'paid' AND EXISTS (
                    SELECT 1 FROM resume_version_paid_guards g
                    WHERE g.resume_version_id = NEW.resume_version_id
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Resume version already has a paid attempt';
                END IF;
            END
            SQL);

        $this->createTrigger($connection, <<<'SQL'
            CREATE TRIGGER payments_mysql_register_paid_version
            AFTER UPDATE ON payments
            FOR EACH ROW
            BEGIN
                IF NEW.status = 'paid' AND OLD.status <> 'paid' THEN
                    INSERT INTO resume_version_paid_guards (resume_version_id, payment_id, created_at)
                    VALUES (NEW.resume_version_id, NEW.id, CURRENT_TIMESTAMP);
                END IF;
            END
            SQL);

        $this->createTrigger($connection, <<<'SQL'
            CREATE TRIGGER payments_mysql_prevent_delete
            BEFORE DELETE ON payments
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment history cannot be deleted directly';
            END
            SQL);
    }

    public function down(): void
    {
        $connection = DB::connection($this->getConnection());
        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        foreach ([
            'resume_versions_validate_insert',
            'resume_versions_immutable_update',
            'resume_versions_immutable_delete',
            'payments_mysql_validate_insert',
            'payments_mysql_validate_update',
            'payments_mysql_register_paid_version',
            'payments_mysql_prevent_delete',
        ] as $trigger) {
            $connection->unprepared('DROP TRIGGER IF EXISTS `' . $trigger . '`');
        }

        Schema::connection($this->getConnection())->dropIfExists('resume_version_paid_guards');
        $connection->statement('ALTER TABLE payments DROP INDEX payments_one_pending_per_version, DROP COLUMN pending_resume_version_id');
    }

    private function createTrigger($connection, string $sql): void
    {
        preg_match('/CREATE TRIGGER\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $matches);
        $name = $matches[1] ?? throw new RuntimeException('Could not determine MySQL trigger name.');
        $exists = $connection->table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', $connection->getDatabaseName())
            ->where('TRIGGER_NAME', $name)
            ->exists();

        if (!$exists) {
            $connection->unprepared($sql);
        }
    }
};
