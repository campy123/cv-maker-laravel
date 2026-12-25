<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use App\Services\AccountDeletionPolicy;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request, AccountDeletionPolicy $deletionPolicy): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['all', User::ROLE_ADMIN, User::ROLE_USER])],
            'account_status' => ['nullable', Rule::in(['all', User::ACCOUNT_STATUS_ACTIVE, User::ACCOUNT_STATUS_PENDING_DELETION, 'expired'])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $role = $filters['role'] ?? 'all';
        $sort = $filters['sort'] ?? 'newest';
        $accountStatus = $filters['account_status'] ?? 'all';

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'account_status', 'deletion_requested_at', 'scheduled_deletion_at', 'deletion_completed_at', 'created_at', 'updated_at'])
            ->withCount('resumes')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($role !== 'all', fn ($query) => $query->where('role', $role))
            ->when($accountStatus === User::ACCOUNT_STATUS_ACTIVE, fn ($query) => $query->where('account_status', User::ACCOUNT_STATUS_ACTIVE))
            ->when($accountStatus === User::ACCOUNT_STATUS_PENDING_DELETION, fn ($query) => $query->where('account_status', User::ACCOUNT_STATUS_PENDING_DELETION))
            ->when($accountStatus === 'expired', function ($query) use ($deletionPolicy): void {
                $query->where('account_status', User::ACCOUNT_STATUS_PENDING_DELETION);
                if (!$deletionPolicy->isEnabled()) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->whereNotNull('scheduled_deletion_at')->where('scheduled_deletion_at', '<=', now());
            })
            ->orderBy('created_at', $sort === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'admin' => $request->user(),
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'sort' => $sort,
            'accountStatus' => $accountStatus,
            'deletionPolicyEnabled' => $deletionPolicy->isEnabled(),
        ]);
    }

    public function show(Request $request, User $user, AccountDeletionPolicy $deletionPolicy): View
    {
        $resumeCount = $user->resumes()->count();

        $versionCount = DB::table('resume_versions as rv')
            ->join('resumes as r', 'r.id', '=', 'rv.resume_id')
            ->where('r.user_id', $user->id)
            ->count();

        $qualifiedPaidVersions = $this->eligiblePaidVersionsFor($user);
        $paidVersionCount = DB::query()
            ->fromSub(clone $qualifiedPaidVersions, 'user_paid_versions')
            ->count();

        $paymentAttemptCount = DB::table('payments as p')
            ->join('resumes as r', function ($join): void {
                $join->on('r.id', '=', 'p.resume_id')
                    ->on('r.user_id', '=', 'p.user_id');
            })
            ->leftJoin('resume_versions as rv', 'rv.id', '=', 'p.resume_version_id')
            ->where('p.user_id', $user->id)
            ->where(function ($query): void {
                $query->whereNull('p.resume_version_id')
                    ->orWhereColumn('rv.resume_id', 'p.resume_id');
            })
            ->count();

        return view('admin.users.show', [
            'admin' => $request->user(),
            'user' => $user,
            'deletionPolicyEnabled' => $deletionPolicy->isEnabled(),
            'stats' => [
                'resumes' => $resumeCount,
                'versions' => $versionCount,
                'paid_versions' => $paidVersionCount,
                'payment_attempts' => $paymentAttemptCount,
                'eligible_payments_total' => $paidVersionCount * PaymentSimulationService::AMOUNT,
            ],
        ]);
    }

    /**
     * Get at most one qualified paid row per version for a specific user.
     */
    private function eligiblePaidVersionsFor(User $user): Builder
    {
        return DB::table('payments as p')
            ->join('resume_versions as rv', 'rv.id', '=', 'p.resume_version_id')
            ->join('resumes as r', function ($join): void {
                $join->on('r.id', '=', 'p.resume_id')
                    ->on('r.id', '=', 'rv.resume_id')
                    ->on('r.user_id', '=', 'p.user_id');
            })
            ->where('p.user_id', $user->id)
            ->where('p.status', Payment::STATUS_PAID)
            ->where('p.amount', PaymentSimulationService::AMOUNT)
            ->where('p.currency', PaymentSimulationService::CURRENCY)
            ->groupBy('p.resume_version_id')
            ->select('p.resume_version_id');
    }
}
