<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountDeletionPolicy;
use Illuminate\Console\Command;

class ProcessExpiredAccountDeletions extends Command
{
    protected $signature = 'accounts:process-expired-deletions {--dry-run : List eligible account IDs without changing data}';

    protected $description = 'Preview expired account deletion requests; final deletion is disabled pending policy approval.';

    public function handle(AccountDeletionPolicy $policy): int
    {
        if (!$this->option('dry-run')) {
            $this->error('Final deletion is disabled in this mission. Use --dry-run; no account data can be purged.');
            return self::FAILURE;
        }

        if (!$policy->isEnabled()) {
            $this->warn('Account deletion policy is inactive. No accounts were inspected or modified.');
            return self::SUCCESS;
        }

        $expired = User::query()
            ->where('account_status', User::ACCOUNT_STATUS_PENDING_DELETION)
            ->whereNotNull('scheduled_deletion_at')
            ->where('scheduled_deletion_at', '<=', now())
            ->orderBy('id')
            ->get(['id', 'scheduled_deletion_at']);

        if ($expired->isEmpty()) {
            $this->info('No expired account deletion requests. No data was changed.');
            return self::SUCCESS;
        }

        foreach ($expired as $user) {
            $this->line(sprintf('User #%d — scheduled for %s', $user->id, $user->scheduled_deletion_at->toIso8601String()));
        }

        $this->info(sprintf('%d account(s) would be eligible. Dry-run only; no data was changed.', $expired->count()));
        return self::SUCCESS;
    }
}
