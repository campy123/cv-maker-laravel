<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('account_status', 24)->default('active')->index();
            $table->timestamp('deletion_requested_at')->nullable();
            $table->timestamp('scheduled_deletion_at')->nullable()->index();
            $table->timestamp('deletion_completed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['account_status']);
            $table->dropIndex(['scheduled_deletion_at']);
            $table->dropColumn([
                'account_status',
                'deletion_requested_at',
                'scheduled_deletion_at',
                'deletion_completed_at',
            ]);
        });
    }
};
