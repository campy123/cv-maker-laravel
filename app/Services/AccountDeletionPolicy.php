<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;

class AccountDeletionPolicy
{
    public function isEnabled(): bool
    {
        return config('account_lifecycle.deletion_policy_enabled') === true
            && $this->retentionDays() !== null;
    }

    public function retentionDays(): ?int
    {
        if (config('account_lifecycle.deletion_policy_enabled') !== true) {
            return null;
        }

        $days = config('account_lifecycle.retention_days');

        return is_numeric($days) && (int) $days > 0 ? (int) $days : null;
    }

    public function scheduledDeletionAt(CarbonImmutable $requestedAt): ?CarbonImmutable
    {
        $days = $this->retentionDays();

        return $days === null ? null : $requestedAt->addDays($days);
    }

    public function hasExpired(User $user): bool
    {
        return $user->isPendingDeletion()
            && $this->isEnabled()
            && $user->scheduled_deletion_at !== null
            && $user->scheduled_deletion_at->lessThanOrEqualTo(now());
    }
}
