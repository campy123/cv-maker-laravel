<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAnalyticsController extends Controller
{
    public function index(Request $request, AdminAnalyticsService $analytics): View
    {
        [$period, $report] = $this->makeReport($request, $analytics);

        return view('admin.analytics.index', [
            'admin' => $request->user(),
            'period' => $period,
            'report' => $report,
        ]);
    }

    public function export(Request $request, AdminAnalyticsService $analytics): StreamedResponse
    {
        [$period, $report] = $this->makeReport($request, $analytics);
        $filename = 'cv-maker-analytics-'.$period['date_from'].'-'.$period['date_to'].'.csv';

        return Response::streamDownload(function () use ($report, $period): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['CV Maker — Rapport analytique'], ';', '"', '\\');
            fputcsv($stream, ['Période', $period['label']], ';', '"', '\\');
            fputcsv($stream, ['Du', $period['date_from']], ';', '"', '\\');
            fputcsv($stream, ['Au', $period['date_to']], ';', '"', '\\');
            fputcsv($stream, ['Fuseau horaire', $period['timezone']], ';', '"', '\\');
            fputcsv($stream, [], ';', '"', '\\');
            fputcsv($stream, ['Indicateur', 'Valeur'], ';', '"', '\\');

            foreach ($this->csvMetrics($report['metrics']) as [$label, $value]) {
                fputcsv($stream, [$label, $value], ';', '"', '\\');
            }

            fputcsv($stream, [], ';', '"', '\\');
            fputcsv($stream, ['Évolution quotidienne', 'Inscriptions', 'CV créés', 'Versions normales', 'Versions legacy', 'Versions payées admissibles', 'Revenu admissible XOF'], ';', '"', '\\');
            foreach ($report['daily'] as $row) {
                fputcsv($stream, [$row['date'], $row['signups'], $row['resumes'], $row['versions'], $row['legacy_versions'], $row['paid_versions'], $row['revenue']], ';', '"', '\\');
            }

            fputcsv($stream, [], ';', '"', '\\');
            fputcsv($stream, ['Statut de paiement sur la période', 'Tentatives'], ';', '"', '\\');
            foreach ($report['payment_statuses'] as $status => $count) {
                fputcsv($stream, [$status, $count], ';', '"', '\\');
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function makeReport(Request $request, AdminAnalyticsService $analytics): array
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['today', '7d', '30d', '90d', 'ytd', 'custom'])],
            'date_from' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'date_to' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $period = $analytics->resolvePeriod($filters);

        return [$period, $analytics->report($period)];
    }

    private function csvMetrics(array $metrics): array
    {
        $rows = [
            ['Total des comptes', $metrics['users_total']],
            ['Nouveaux comptes sur la période (tous rôles)', $metrics['new_users_period']],
            ['Administrateurs actuels', $metrics['admins_total']],
            ['Utilisateurs standards actuels', $metrics['standard_users_total']],
            ['CV total', $metrics['resumes_total']],
            ['CV créés sur la période', $metrics['resumes_period']],
            ['Versions totales', $metrics['versions_total']],
            ['Versions créées sur la période', $metrics['versions_period']],
            ['Versions normales créées sur la période', $metrics['normal_versions_period']],
            ['Versions legacy_baseline créées sur la période', $metrics['legacy_versions_period']],
            ['Tentatives de paiement cumulées', $metrics['payment_attempts_total']],
            ['Versions payées admissibles cumulées', $metrics['paid_versions_total']],
            ['Versions payées admissibles sur la période', $metrics['paid_versions_period']],
            ['Revenu admissible sur la période (XOF)', $metrics['revenue_period']],
            ['Revenu admissible cumulé (XOF)', $metrics['revenue_total']],
            ['Revenu moyen par version payée (XOF)', $metrics['average_revenue_per_paid_version'] ?? 'Données insuffisantes'],
            ['Conversion cohorte utilisateur vers CV (%)', $metrics['conversion_user_to_resume'] ?? 'Données insuffisantes'],
            ['Conversion cohorte utilisateur vers tentative (%)', $metrics['conversion_user_to_payment_attempt'] ?? 'Données insuffisantes'],
            ['Conversion cohorte utilisateur vers version payée (%)', $metrics['conversion_user_to_paid_version'] ?? 'Données insuffisantes'],
            ['Conversion version créée vers paiement (%)', $metrics['conversion_version_to_paid'] ?? 'Données insuffisantes'],
        ];
        foreach ($metrics['payment_status_period'] as $status => $count) {
            $rows[] = ['Tentatives '.$status.' sur la période', $count];
        }

        return $rows;
    }
}
