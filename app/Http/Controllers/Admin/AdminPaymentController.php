<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\EligiblePaymentRevenue;
use App\Services\PaymentSimulationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    public function index(Request $request, EligiblePaymentRevenue $revenue): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', ...Payment::STATUSES])],
            'currency' => ['nullable', 'string', 'size:3'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'amount_asc', 'amount_desc'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? 'all';
        $currency = strtoupper((string) ($filters['currency'] ?? ''));
        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';
        $sort = $filters['sort'] ?? 'newest';

        $payments = Payment::query()
            ->with([
                'user:id,name,email',
                'resume:id,user_id,title',
                'resumeVersion:id,resume_id,version_number,source,content_hash,created_at',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    if (ctype_digit($search)) {
                        $query->orWhere('payments.id', (int) $search);
                    }
                    $query->orWhere('payments.transaction_id', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn (Builder $user) => $user
                            ->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($currency !== '', fn (Builder $query) => $query->where('currency', $currency))
            ->when($dateFrom !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $dateTo));

        match ($sort) {
            'oldest' => $payments->orderBy('payments.created_at')->orderBy('payments.id'),
            'amount_asc' => $payments->orderBy('payments.amount')->orderBy('payments.id'),
            'amount_desc' => $payments->orderByDesc('payments.amount')->orderByDesc('payments.id'),
            default => $payments->orderByDesc('payments.created_at')->orderByDesc('payments.id'),
        };

        $payments = $payments->paginate(15)->withQueryString();
        $payments->getCollection()->each(function (Payment $payment): void {
            $resume = $payment->resume;
            $version = $payment->resumeVersion;
            $coherent = $payment->user !== null && $resume !== null && $version !== null
                && (int) $payment->user_id === (int) $resume->user_id
                && (int) $payment->resume_id === (int) $resume->id
                && (int) $payment->resume_version_id === (int) $version->id
                && (int) $version->resume_id === (int) $resume->id;
            $payment->setAttribute('admin_coherent', $coherent);
        });
        $statuses = Payment::query()->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')->pluck('aggregate', 'status');
        $now = CarbonImmutable::now();
        $monthStart = $now->startOfMonth();
        $nextMonth = $monthStart->addMonth();
        $eligible = $revenue->versions();
        $eligibleMonth = DB::query()->fromSub($revenue->versions(excludeLegacy: true), 'monthly_paid_versions')
            ->whereNotNull('confirmed_at')
            ->where('confirmed_at', '>=', $monthStart)
            ->where('confirmed_at', '<', $nextMonth);

        $stats = [
            'attempts' => Payment::query()->count(),
            'paid_attempts' => (int) ($statuses[Payment::STATUS_PAID] ?? 0),
            'pending' => (int) ($statuses[Payment::STATUS_PENDING] ?? 0),
            'failed' => (int) ($statuses[Payment::STATUS_FAILED] ?? 0),
            'cancelled' => (int) ($statuses[Payment::STATUS_CANCELLED] ?? 0),
            'eligible_versions' => DB::query()->fromSub(clone $eligible, 'eligible_paid_versions')->count(),
            'revenue_total' => DB::query()->fromSub(clone $eligible, 'eligible_paid_versions')->count() * PaymentSimulationService::AMOUNT,
            'revenue_month' => $eligibleMonth->count() * PaymentSimulationService::AMOUNT,
            'by_status' => $statuses,
        ];

        $recentPayments = Payment::query()
            ->with(['user:id,name,email', 'resume:id,title'])
            ->latest('created_at')->latest('id')->limit(8)->get([
                'id', 'user_id', 'resume_id', 'resume_version_id', 'amount', 'currency',
                'status', 'transaction_id', 'created_at', 'paid_at',
            ]);
        $currencies = Payment::query()->whereNotNull('currency')->distinct()->orderBy('currency')->pluck('currency');

        return view('admin.payments.index', compact(
            'payments', 'recentPayments', 'stats', 'currencies', 'search', 'status', 'currency', 'dateFrom', 'dateTo', 'sort'
        ) + ['admin' => $request->user()]);
    }

    public function show(Request $request, Payment $payment): View
    {
        $payment->load([
            'user:id,name,email',
            'resume:id,user_id,title',
            'resumeVersion:id,resume_id,version_number,source,content_hash,created_at',
        ]);

        $resume = $payment->resume;
        $version = $payment->resumeVersion;
        $coherent = $payment->user !== null
            && $resume !== null
            && $version !== null
            && (int) $payment->user_id === (int) $resume->user_id
            && (int) $payment->resume_id === (int) $resume->id
            && (int) $payment->resume_version_id === (int) $version->id
            && (int) $version->resume_id === (int) $resume->id;

        $eligibleRevenue = $coherent
            && $payment->status === Payment::STATUS_PAID
            && (float) $payment->amount === (float) PaymentSimulationService::AMOUNT
            && $payment->currency === PaymentSimulationService::CURRENCY;

        return view('admin.payments.show', [
            'admin' => $request->user(),
            'payment' => $payment,
            'coherent' => $coherent,
            'eligibleRevenue' => $eligibleRevenue,
        ]);
    }
}
