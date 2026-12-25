<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('record_uuid')->unique();
            $table->char('source_fingerprint', 64)->unique();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3);
            $table->string('provider', 32);
            $table->string('payment_status', 16);
            $table->timestamp('confirmed_at');
            $table->string('record_type', 32);
            $table->index(['confirmed_at', 'record_type']);
            $table->timestamps();
        });

        $driver = DB::connection($this->getConnection())->getDriverName();

        if ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER financial_records_immutable_update
                BEFORE UPDATE ON financial_records
                BEGIN
                    SELECT RAISE(ABORT, 'Financial records are immutable');
                END
                SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER financial_records_immutable_delete
                BEFORE DELETE ON financial_records
                BEGIN
                    SELECT RAISE(ABORT, 'Financial records cannot be deleted');
                END
                SQL);
        } elseif ($driver === 'mysql') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER financial_records_immutable_update
                BEFORE UPDATE ON financial_records
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Financial records are immutable'
                SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER financial_records_immutable_delete
                BEFORE DELETE ON financial_records
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Financial records cannot be deleted'
                SQL);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('financial_records') && DB::table('financial_records')->exists()) {
            throw new RuntimeException('Financial records exist; rolling back this migration would delete the independent ledger.');
        }

        $driver = DB::connection($this->getConnection())->getDriverName();

        if ($driver === 'sqlite' || $driver === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS financial_records_immutable_update');
            DB::unprepared('DROP TRIGGER IF EXISTS financial_records_immutable_delete');
        }

        Schema::dropIfExists('financial_records');
    }
};
