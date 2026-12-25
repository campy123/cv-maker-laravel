<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use App\Services\EligiblePaymentRevenue;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $now = CarbonImmutable::now();
        $thirtyDaysAgo = $now->subDays(30);
        $monthStart = $now->startOfMonth();
        $chartStart = $monthStart->subMonths(5);
        $nextMonth = $monthStart->addMonth();

        $users = User::query();
        $resumes = Resume::query();
        $versions = ResumeVersion::query();
        $paymentStatuses = Payment::query()
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $eligiblePaidVersions = app(EligiblePaymentRevenue::class)->versions();
        $paidVersionCount = DB::query()
            ->fromSub(clone $eligiblePaidVersions, 'qualified_paid_versions')
            ->count();

        $recentRevenueCount = DB::query()
            ->fromSub(app(EligiblePaymentRevenue::class)->versions(excludeLegacy: true), 'recent_qualified_paid_versions')
            ->whereNotNull('confirmed_at')
            ->where('confirmed_at', '>=', $thirtyDaysAgo)
            ->where('confirmed_at', '<=', $now)
            ->count();

        $metrics = [
            'users_total' => $users->count(),
            'admins_total' => (clone $users)->where('role', User::ROLE_ADMIN)->count(),
            'standard_users_total' => (clone $users)->where('role', User::ROLE_USER)->count(),
            'users_last_30_days' => (clone $users)->where('created_at', '>=', $thirtyDaysAgo)->where('created_at', '<=', $now)->count(),
            'resumes_total' => $resumes->count(),
            'resumes_last_30_days' => (clone $resumes)->where('created_at', '>=', $thirtyDaysAgo)->where('created_at', '<=', $now)->count(),
            'versions_total' => $versions->count(),
            'normal_versions_total' => (clone $versions)->where('source', '!=', 'legacy_baseline')->count(),
            'legacy_versions_total' => (clone $versions)->where('source', 'legacy_baseline')->count(),
            'payments_paid' => (int) ($paymentStatuses[Payment::STATUS_PAID] ?? 0),
            'payments_pending' => (int) ($paymentStatuses[Payment::STATUS_PENDING] ?? 0),
            'payments_failed' => (int) ($paymentStatuses[Payment::STATUS_FAILED] ?? 0),
            'payments_cancelled' => (int) ($paymentStatuses[Payment::STATUS_CANCELLED] ?? 0),
            'paid_versions' => $paidVersionCount,
            'revenue_total' => $paidVersionCount * PaymentSimulationService::AMOUNT,
            'revenue_last_30_days' => $recentRevenueCount * PaymentSimulationService::AMOUNT,
        ];

        $months = collect(range(5, 0))
            ->map(fn (int $monthsAgo) => $monthStart->subMonths($monthsAgo));

        $revenueByMonth = $months->mapWithKeys(fn (CarbonImmutable $month) => [$month->format('Y-m') => 0]);
        $confirmedVersionDates = DB::query()
            ->fromSub(app(EligiblePaymentRevenue::class)->versions(excludeLegacy: true), 'monthly_paid_versions')
            ->whereNotNull('confirmed_at')
            ->where('confirmed_at', '>=', $chartStart)
            ->where('confirmed_at', '<', $nextMonth)
            ->get(['confirmed_at']);

        foreach ($confirmedVersionDates as $row) {
            $monthKey = CarbonImmutable::parse($row->confirmed_at)->format('Y-m');
            if ($revenueByMonth->has($monthKey)) {
                $revenueByMonth[$monthKey] += PaymentSimulationService::AMOUNT;
            }
        }

        $signupsByMonth = $months->mapWithKeys(function (CarbonImmutable $month): array {
            $next = $month->addMonth();

            return [
                $month->format('Y-m') => User::query()
                    ->where('created_at', '>=', $month)
                    ->where('created_at', '<', $next)
                    ->count(),
            ];
        });

        $chartRows = $months->map(function (CarbonImmutable $month) use ($revenueByMonth, $signupsByMonth): array {
            $key = $month->format('Y-m');

            return [
                'key' => $key,
                'label' => $this->frenchMonthLabel($month),
                'revenue' => $revenueByMonth[$key],
                'signups' => $signupsByMonth[$key],
            ];
        });

        $maxRevenue = max(1, (int) $chartRows->max('revenue'));
        $maxSignups = max(1, (int) $chartRows->max('signups'));
        $revenueChart = $chartRows->map(fn (array $row) => $row + [
            'height' => $row['revenue'] > 0 ? max(5, (int) round($row['revenue'] / $maxRevenue * 100)) : 0,
        ]);
        $signupChart = $chartRows->map(fn (array $row) => $row + [
            'height' => $row['signups'] > 0 ? max(5, (int) round($row['signups'] / $maxSignups * 100)) : 0,
        ]);

        $recentUsers = User::query()
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'name', 'created_at']);

        $recentResumes = Resume::query()
            ->with('user:id,name')
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'user_id', 'title', 'created_at']);

        $recentPaidVersions = DB::query()
            ->fromSub(app(EligiblePaymentRevenue::class)->versions(excludeLegacy: true), 'recent_paid_versions')
            ->whereNotNull('confirmed_at')
            ->orderByDesc('confirmed_at')
            ->limit(5)
            ->get(['resume_version_id', 'version_number', 'resume_title', 'user_name', 'confirmed_at']);

        return view('admin.dashboard', [
            'admin' => $request->user(),
            'metrics' => $metrics,
            'revenueChart' => $revenueChart,
            'signupChart' => $signupChart,
            'hasRevenueChartData' => $revenueByMonth->sum() > 0,
            'hasSignupChartData' => $signupsByMonth->sum() > 0,
            'recentUsers' => $recentUsers,
            'recentResumes' => $recentResumes,
            'recentPaidVersions' => $recentPaidVersions,
            'legacyRevenueNote' => 'Les paiements liés aux versions legacy_baseline sont inclus dans le cumul uniquement lorsque leur montant, leur devise et leurs liens sont cohérents. Ils sont exclus des revenus récents et des activités récentes, car leur date de confirmation historique peut ne pas être fiable.',
        ]);
    }

    private function frenchMonthLabel(CarbonImmutable $month): string
    {
        $labels = [
            1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juil', 8 => 'Aoû',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc',
        ];

        return $labels[$month->month].' '.$month->format('Y');
    }
}
