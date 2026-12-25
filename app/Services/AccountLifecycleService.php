<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountLifecycleService
{
    public function __construct(private readonly AccountDeletionPolicy $policy)
    {
    }

    /** Returns false when this is the last active administrator. */
    public function requestDeletion(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->isPendingDeletion()) {
                return true;
            }

            if ($lockedUser->isAdmin()) {
                $activeAdminCount = User::query()
                    ->where('role', User::ROLE_ADMIN)
                    ->where('account_status', User::ACCOUNT_STATUS_ACTIVE)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdminCount <= 1) {
                    return false;
                }
            }

            $requestedAt = now()->toImmutable();
            $lockedUser->forceFill([
                'account_status' => User::ACCOUNT_STATUS_PENDING_DELETION,
                'deletion_requested_at' => $requestedAt,
                'scheduled_deletion_at' => $this->policy->scheduledDeletionAt($requestedAt),
                'deletion_completed_at' => null,
            ])->save();

            return true;
        }, 3);
    }

    public function cancelDeletion(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (!$lockedUser->isPendingDeletion()) {
                return;
            }

            $lockedUser->forceFill([
                'account_status' => User::ACCOUNT_STATUS_ACTIVE,
                'deletion_requested_at' => null,
                'scheduled_deletion_at' => null,
                'deletion_completed_at' => null,
            ])->save();
        }, 3);
    }
}
