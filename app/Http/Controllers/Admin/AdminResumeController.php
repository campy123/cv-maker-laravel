<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Services\PaymentSimulationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminResumeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'versions' => ['nullable', Rule::in(['all', 'with', 'without'])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'updated_newest', 'updated_oldest'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $versionFilter = $filters['versions'] ?? 'all';
        $sort = $filters['sort'] ?? 'newest';

        $resumes = Resume::query()
            ->with('user:id,name,email')
            ->withCount('versions')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function (Builder $ownerQuery) use ($search): void {
                            $ownerQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($versionFilter === 'with', fn (Builder $query) => $query->has('versions'))
            ->when($versionFilter === 'without', fn (Builder $query) => $query->doesntHave('versions'));

        match ($sort) {
            'oldest' => $resumes->orderBy('created_at')->orderBy('id'),
            'updated_newest' => $resumes->orderByDesc('updated_at')->orderByDesc('id'),
            'updated_oldest' => $resumes->orderBy('updated_at')->orderBy('id'),
            default => $resumes->orderByDesc('created_at')->orderByDesc('id'),
        };

        $resumes = $resumes->paginate(15)->withQueryString();

        return view('admin.resumes.index', [
            'admin' => $request->user(),
            'resumes' => $resumes,
            'search' => $search,
            'versionFilter' => $versionFilter,
            'sort' => $sort,
        ]);
    }

    public function show(Request $request, Resume $resume): View
    {
        $resume->load([
            'user:id,name,email',
            'versions' => fn ($query) => $query
                ->select(['id', 'resume_id', 'version_number', 'source', 'content_hash', 'created_at'])
                ->with(['payments' => fn ($paymentQuery) => $paymentQuery->select([
                    'id', 'user_id', 'resume_id', 'resume_version_id', 'amount', 'currency',
                    'status', 'provider', 'paid_at', 'created_at',
                ])->orderByDesc('created_at')->orderByDesc('id')]),
        ]);

        $paidVersionIds = $resume->versions
            ->filter(fn (ResumeVersion $version) => $version->payments->contains(
                fn (Payment $payment) => $this->isEligiblePaidPayment($payment, $resume, $version)
            ))
            ->pluck('id');

        $versions = $resume->versions->map(function (ResumeVersion $version) use ($resume, $paidVersionIds): ResumeVersion {
            $eligiblePayment = $version->payments
                ->filter(fn (Payment $payment) => $this->isEligiblePaidPayment($payment, $resume, $version))
                ->sortBy(fn (Payment $payment) => $payment->paid_at?->getTimestamp() ?? PHP_INT_MAX)
                ->first();

            $version->setAttribute('admin_is_paid', $paidVersionIds->contains($version->id));
            $version->setAttribute('admin_paid_amount', $eligiblePayment ? PaymentSimulationService::AMOUNT : null);
            $version->setAttribute('admin_paid_at', $eligiblePayment?->paid_at);

            return $version;
        });

        $paymentAttempts = Payment::query()
            ->where('resume_id', $resume->id)
            ->where('user_id', $resume->user_id)
            ->where(function ($query) use ($resume): void {
                $query->whereNull('resume_version_id')
                    ->orWhereHas('resumeVersion', fn ($versionQuery) => $versionQuery->where('resume_id', $resume->id));
            })
            ->count();

        $paidVersionCount = $paidVersionIds->count();

        return view('admin.resumes.show', [
            'admin' => $request->user(),
            'resume' => $resume,
            'versions' => $versions,
            'stats' => [
                'versions_total' => $resume->versions->count(),
                'normal_versions' => $resume->versions->where('source', '!=', 'legacy_baseline')->count(),
                'legacy_versions' => $resume->versions->where('source', 'legacy_baseline')->count(),
                'paid_versions' => $paidVersionCount,
                'unpaid_versions' => $resume->versions->count() - $paidVersionCount,
                'payment_attempts' => $paymentAttempts,
                'eligible_total' => $paidVersionCount * PaymentSimulationService::AMOUNT,
            ],
        ]);
    }

    public function showVersion(Request $request, Resume $resume, ResumeVersion $version): View
    {
        $version = $resume->versions()
            ->whereKey($version->getKey())
            ->with(['payments' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id')])
            ->firstOrFail();

        $resume->load('user:id,name,email');
        $eligiblePaidPayment = $version->payments
            ->first(fn (Payment $payment) => $this->isEligiblePaidPayment($payment, $resume, $version));

        $paymentHistory = $version->payments->map(function (Payment $payment) use ($resume, $version): array {
            $isEligiblePaid = $this->isEligiblePaidPayment($payment, $resume, $version);

            return [
                'payment' => $payment,
                'eligible_paid' => $isEligiblePaid,
                'display_status' => $payment->status === Payment::STATUS_PAID && ! $isEligiblePaid
                    ? 'paid_incoherent'
                    : $payment->status,
            ];
        });

        return view('admin.resumes.versions.show', [
            'admin' => $request->user(),
            'resume' => $resume,
            'version' => $version,
            'isPaid' => $eligiblePaidPayment !== null,
            'eligiblePayment' => $eligiblePaidPayment,
            'paymentHistory' => $paymentHistory,
        ]);
    }

    private function isEligiblePaidPayment(Payment $payment, Resume $resume, ResumeVersion $version): bool
    {
        return $payment->status === Payment::STATUS_PAID
            && (float) $payment->amount === (float) PaymentSimulationService::AMOUNT
            && $payment->currency === PaymentSimulationService::CURRENCY
            && (int) $payment->user_id === (int) $resume->user_id
            && (int) $payment->resume_id === (int) $resume->id
            && (int) $payment->resume_version_id === (int) $version->id
            && (int) $version->resume_id === (int) $resume->id;
    }
}
