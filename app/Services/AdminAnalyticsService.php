<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\ResumeVersion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAnalyticsService
{
    public function __construct(private readonly EligiblePaymentRevenue $eligibleRevenue)
    {
    }

    /** Resolve a bounded, inclusive period in the application timezone. */
    public function resolvePeriod(array $input): array
    {
        $timezone = (string) config('app.timezone', 'UTC');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $period = $input['period'] ?? '30d';

        [$start, $end, $label] = match ($period) {
            'today' => [$today, $today->endOfDay(), 'Aujourd’hui'],
            '7d' => [$today->subDays(6), $today->endOfDay(), '7 derniers jours'],
            '90d' => [$today->subDays(89), $today->endOfDay(), '90 derniers jours'],
            'ytd' => [$today->startOfYear(), $today->endOfDay(), 'Année en cours'],
            'custom' => $this->customPeriod($input, $timezone),
            default => [$today->subDays(29), $today->endOfDay(), '30 derniers jours'],
        };

        $days = (int) $start->startOfDay()->diffInDays($end->startOfDay()) + 1;
        if ($days > 366) {
            throw ValidationException::withMessages([
                'date_to' => 'La période personnalisée ne peut pas dépasser 366 jours.',
            ]);
        }

        $comparisonEnd = $start->startOfDay()->subDay()->endOfDay();
        $comparisonStart = $comparisonEnd->startOfDay()->subDays($days - 1);

        return [
            'key' => $period,
            'label' => $label,
            'timezone' => $timezone,
            'start' => $start->startOfDay(),
            'end' => $end->endOfDay(),
            'date_from' => $start->format('Y-m-d'),
            'date_to' => $end->format('Y-m-d'),
            'days' => $days,
            'comparison_start' => $comparisonStart,
            'comparison_end' => $comparisonEnd,
        ];
    }

    public function report(array $period): array
    {
        $start = $period['start'];
        $end = $period['end'];
        $comparisonStart = $period['comparison_start'];
        $comparisonEnd = $period['comparison_end'];

        $usersTotal = User::query()->count();
        $adminsTotal = User::query()->where('role', User::ROLE_ADMIN)->count();
        $standardUsersTotal = User::query()->where('role', User::ROLE_USER)->count();
        $resumesTotal = DB::table('resumes')->count();
        $versionsTotal = ResumeVersion::query()->count();
        $normalVersionsTotal = ResumeVersion::query()->where('source', '!=', 'legacy_baseline')->count();
        $legacyVersionsTotal = ResumeVersion::query()->where('source', 'legacy_baseline')->count();

        $newUsers = $this->countBetween('users', $start, $end);
        $previousUsers = $this->countBetween('users', $comparisonStart, $comparisonEnd);
        $resumesCreated = $this->countBetween('resumes', $start, $end);
        $previousResumes = $this->countBetween('resumes', $comparisonStart, $comparisonEnd);
        $versionsCreated = ResumeVersion::query()->whereBetween('created_at', [$start, $end])->count();
        $previousVersions = ResumeVersion::query()->whereBetween('created_at', [$comparisonStart, $comparisonEnd])->count();
        $normalVersionsCreated = ResumeVersion::query()->where('source', '!=', 'legacy_baseline')->whereBetween('created_at', [$start, $end])->count();
        $legacyVersionsCreated = ResumeVersion::query()->where('source', 'legacy_baseline')->whereBetween('created_at', [$start, $end])->count();

        $paymentStatuses = DB::table('payments')
            ->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')->pluck('aggregate', 'status');
        $paymentAttemptsTotal = DB::table('payments')->count();

        $paidVersionsTotal = DB::query()->fromSub($this->eligibleRevenue->versions(), 'eligible_paid_versions')->count();
        $revenueTotal = $paidVersionsTotal * PaymentSimulationService::AMOUNT;
        $revenuePerDay = $this->revenueBuckets($start, $end);
        $revenueComparison = $this->revenueBuckets($comparisonStart, $comparisonEnd);
        $paidVersionsPeriod = array_sum($revenuePerDay);
        $revenuePeriod = $paidVersionsPeriod * PaymentSimulationService::AMOUNT;
        $previousRevenue = array_sum($revenueComparison) * PaymentSimulationService::AMOUNT;

        $userCohortWithResume = $this->cohortUsersWithResume($start, $end);
        $userCohortWithAttempt = $this->cohortUsersWithPaymentAttempt($start, $end);
        $userCohortWithPaidVersion = $this->cohortUsersWithPaidVersion($start, $end);
        $activeResumeOwners = DB::table('resumes')->distinct()->count('user_id');

        $metrics = [
            'users_total' => $usersTotal,
            'new_users_period' => $newUsers,
            'admins_total' => $adminsTotal,
            'standard_users_total' => $standardUsersTotal,
            'resumes_total' => $resumesTotal,
            'resumes_period' => $resumesCreated,
            'versions_total' => $versionsTotal,
            'versions_period' => $versionsCreated,
            'normal_versions_total' => $normalVersionsTotal,
            'legacy_versions_total' => $legacyVersionsTotal,
            'normal_versions_period' => $normalVersionsCreated,
            'legacy_versions_period' => $legacyVersionsCreated,
            'average_resumes_per_account' => $usersTotal > 0 ? round($resumesTotal / $usersTotal, 2) : null,
            'active_resume_owners' => $activeResumeOwners,
            'average_resumes_per_active_user' => $activeResumeOwners > 0 ? round($resumesTotal / $activeResumeOwners, 2) : null,
            'payment_attempts_total' => $paymentAttemptsTotal,
            'payment_status_period' => [
                'paid' => (int) ($paymentStatuses[Payment::STATUS_PAID] ?? 0),
                'pending' => (int) ($paymentStatuses[Payment::STATUS_PENDING] ?? 0),
                'failed' => (int) ($paymentStatuses[Payment::STATUS_FAILED] ?? 0),
                'cancelled' => (int) ($paymentStatuses[Payment::STATUS_CANCELLED] ?? 0),
            ],
            'paid_versions_total' => $paidVersionsTotal,
            'paid_versions_period' => $paidVersionsPeriod,
            'revenue_period' => $revenuePeriod,
            'revenue_total' => $revenueTotal,
            'average_revenue_per_paid_version' => $paidVersionsTotal > 0 ? round($revenueTotal / $paidVersionsTotal, 2) : null,
            'users_cohort_with_resume' => $userCohortWithResume,
            'users_cohort_with_payment_attempt' => $userCohortWithAttempt,
            'users_cohort_with_paid_version' => $userCohortWithPaidVersion,
            'conversion_user_to_resume' => $this->rate($userCohortWithResume, $newUsers),
            'conversion_user_to_payment_attempt' => $this->rate($userCohortWithAttempt, $newUsers),
            'conversion_user_to_paid_version' => $this->rate($userCohortWithPaidVersion, $newUsers),
            'conversion_version_to_paid' => $this->rate($paidVersionsPeriod, $normalVersionsCreated),
        ];

        $daily = $this->dailySeries($start, $end);
        $signups = $this->dateBuckets('users', 'created_at', $start, $end);
        $resumes = $this->dateBuckets('resumes', 'created_at', $start, $end);
        $versions = $this->dateBuckets('resume_versions', 'created_at', $start, $end, "source != 'legacy_baseline'");
        $legacyVersions = $this->dateBuckets('resume_versions', 'created_at', $start, $end, "source = 'legacy_baseline'");
        $paymentStatusCounts = $this->statusCounts($start, $end);

        $dailyRows = [];
        foreach ($daily as $day) {
            $dailyRows[] = [
                'date' => $day,
                'signups' => (int) ($signups[$day] ?? 0),
                'resumes' => (int) ($resumes[$day] ?? 0),
                'versions' => (int) ($versions[$day] ?? 0),
                'legacy_versions' => (int) ($legacyVersions[$day] ?? 0),
                'paid_versions' => (int) ($revenuePerDay[$day] ?? 0),
                'revenue' => (int) ($revenuePerDay[$day] ?? 0) * PaymentSimulationService::AMOUNT,
            ];
        }

        $previous = [
            'users' => $previousUsers,
            'resumes' => $previousResumes,
            'versions' => $previousVersions,
            'paid_versions' => array_sum($revenueComparison),
            'revenue' => $previousRevenue,
        ];
        $comparison = [
            'users' => $this->comparison($newUsers, $previousUsers),
            'resumes' => $this->comparison($resumesCreated, $previousResumes),
            'versions' => $this->comparison($versionsCreated, $previousVersions),
            'revenue' => $this->comparison($revenuePeriod, $previousRevenue),
        ];

        $distribution = $this->resumeDistribution();
        $monthlyRevenue = [];
        foreach ($dailyRows as $row) {
            $month = substr($row['date'], 0, 7);
            $monthlyRevenue[$month] = ($monthlyRevenue[$month] ?? 0) + $row['revenue'];
        }

        return [
            'period' => $period,
            'metrics' => $metrics,
            'daily' => $dailyRows,
            'payment_statuses' => $paymentStatusCounts,
            'previous' => $previous,
            'comparison' => $comparison,
            'resume_distribution' => $distribution,
            'monthly_revenue' => $monthlyRevenue,
            'summary' => $this->summary($metrics),
            'definitions' => [
                'accounts' => 'Les inscriptions incluent tous les comptes (administrateurs et utilisateurs standards).',
                'cohort' => 'Les conversions de cohorte concernent les comptes créés pendant la période et leurs CV/tentatives/versions payées disponibles à ce jour; elles ne prouvent pas une causalité.',
                'events' => 'Les créations de CV et versions utilisent created_at; les tentatives utilisent created_at; les paiements admissibles utilisent paid_at.',
                'active_users' => 'Un utilisateur actif dans cette mesure est un compte possédant au moins un CV, sans filtre de date.',
                'versions' => 'Une version n’est pas une vente. Les versions legacy_baseline sont présentées séparément.',
                'revenue' => 'Le revenu compte une fois chaque version admissible à 1 000 XOF. Le revenu de période exclut les legacy_baseline dont la date réelle est inconnue.',
            ],
        ];
    }

    private function customPeriod(array $input, string $timezone): array
    {
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $input['date_from'], $timezone)->startOfDay();
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $input['date_to'], $timezone)->endOfDay();

        return [$from, $to, 'Période personnalisée'];
    }

    private function countBetween(string $table, CarbonImmutable $start, CarbonImmutable $end): int
    {
        return DB::table($table)->whereBetween('created_at', [$start, $end])->count();
    }

    private function cohortUsersWithResume(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return DB::table('users as u')->whereBetween('u.created_at', [$start, $end])
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('resumes as r')->whereColumn('r.user_id', 'u.id'))->count();
    }

    private function cohortUsersWithPaymentAttempt(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return DB::table('users as u')->whereBetween('u.created_at', [$start, $end])
            ->whereExists(function ($query): void {
                $query->selectRaw('1')->from('payments as p')
                    ->join('resumes as r', function ($join): void {
                        $join->on('r.id', '=', 'p.resume_id')->on('r.user_id', '=', 'p.user_id');
                    })->whereColumn('r.user_id', 'u.id');
            })->count();
    }

    private function cohortUsersWithPaidVersion(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return DB::table('users as u')->whereBetween('u.created_at', [$start, $end])
            ->whereExists(function ($query): void {
                $query->selectRaw('1')->fromSub($this->eligibleRevenue->versions(excludeLegacy: true), 'eligible')
                    ->join('resume_versions as rv', 'rv.id', '=', 'eligible.resume_version_id')
                    ->join('resumes as r', 'r.id', '=', 'rv.resume_id')
                    ->whereColumn('r.user_id', 'u.id');
            })->count();
    }

    private function revenueBuckets(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return DB::query()->fromSub($this->eligibleRevenue->versions(excludeLegacy: true), 'eligible')
            ->whereNotNull('confirmed_at')->whereBetween('confirmed_at', [$start, $end])
            ->selectRaw('DATE(confirmed_at) as bucket, COUNT(*) as aggregate')
            ->groupByRaw('DATE(confirmed_at)')->pluck('aggregate', 'bucket')->map(fn ($value) => (int) $value)->all();
    }

    private function dateBuckets(string $table, string $column, CarbonImmutable $start, CarbonImmutable $end, ?string $condition = null): array
    {
        $query = DB::table($table)->whereBetween($column, [$start, $end]);
        if ($condition !== null) {
            $query->whereRaw($condition);
        }

        return $query->selectRaw('DATE('.$column.') as bucket, COUNT(*) as aggregate')
            ->groupByRaw('DATE('.$column.')')->pluck('aggregate', 'bucket')->map(fn ($value) => (int) $value)->all();
    }

    private function statusCounts(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $counts = DB::table('payments')->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as aggregate'))->groupBy('status')->pluck('aggregate', 'status');

        return collect(Payment::STATUSES)->mapWithKeys(fn (string $status) => [$status => (int) ($counts[$status] ?? 0)])->all();
    }

    private function dailySeries(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $days = [];
        for ($day = $start->startOfDay(); $day <= $end->startOfDay(); $day = $day->addDay()) {
            $days[] = $day->format('Y-m-d');
        }

        return $days;
    }

    private function resumeDistribution(): array
    {
        $perUser = DB::table('users as u')->leftJoin('resumes as r', 'r.user_id', '=', 'u.id')
            ->groupBy('u.id')->selectRaw('COUNT(r.id) as resume_count');
        $counts = DB::query()->fromSub($perUser, 'user_resume_totals')
            ->selectRaw("CASE WHEN resume_count = 0 THEN '0' WHEN resume_count = 1 THEN '1' WHEN resume_count = 2 THEN '2' ELSE '3+' END as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')->pluck('aggregate', 'bucket');

        return collect(['0', '1', '2', '3+'])->mapWithKeys(fn (string $key) => [$key => (int) ($counts[$key] ?? 0)])->all();
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        return $denominator > 0 ? round($numerator / $denominator * 100, 2) : null;
    }

    private function comparison(int|float $current, int|float $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 2) : null;
    }

    private function summary(array $metrics): array
    {
        return [
            $metrics['new_users_period'].' nouveau(x) compte(s) enregistré(s) pendant la période.',
            $metrics['resumes_period'].' CV créé(s) pendant la période.',
            $metrics['versions_period'].' version(s) créée(s), dont '.$metrics['legacy_versions_period'].' version(s) legacy_baseline.',
            $metrics['paid_versions_period'].' version(s) payée(s) admissible(s) pour '.$this->formatXof($metrics['revenue_period']).' pendant la période.',
        ];
    }

    private function formatXof(int|float $amount): string
    {
        return number_format((float) $amount, 0, ',', ' ').' FCFA';
    }
}
