@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-8">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Vue d’ensemble</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Dashboard</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-500">Suivez l’activité réelle de CV Maker, les versions créées et les paiements confirmés.</p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Données en direct
            </div>
        </section>

        <section aria-labelledby="platform-metrics" class="space-y-4">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 id="platform-metrics" class="text-base font-semibold text-slate-900">Activité de la plateforme</h2>
                    <p class="mt-1 text-xs text-slate-500">Totaux et inscriptions des 30 derniers jours.</p>
                </div>
                <span class="hidden text-xs text-slate-400 sm:inline">Actualisé à chaque consultation</span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div><p class="text-sm font-medium text-slate-500">Utilisateurs</p><p class="mt-3 text-3xl font-bold tracking-tight">{{ number_format($metrics['users_total'], 0, ',', ' ') }}</p></div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700" aria-hidden="true">♙</span>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-x-4 gap-y-1 border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <span>{{ number_format($metrics['admins_total'], 0, ',', ' ') }} admin</span>
                        <span>{{ number_format($metrics['standard_users_total'], 0, ',', ' ') }} utilisateurs</span>
                        <span class="font-medium text-emerald-700">+{{ number_format($metrics['users_last_30_days'], 0, ',', ' ') }} / 30 j</span>
                    </div>
                </article>

                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div><p class="text-sm font-medium text-slate-500">CV créés</p><p class="mt-3 text-3xl font-bold tracking-tight">{{ number_format($metrics['resumes_total'], 0, ',', ' ') }}</p></div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-700" aria-hidden="true">▤</span>
                    </div>
                    <div class="mt-5 border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <span class="font-medium text-emerald-700">+{{ number_format($metrics['resumes_last_30_days'], 0, ',', ' ') }}</span> au cours des 30 derniers jours
                    </div>
                </article>

                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div><p class="text-sm font-medium text-slate-500">Versions</p><p class="mt-3 text-3xl font-bold tracking-tight">{{ number_format($metrics['versions_total'], 0, ',', ' ') }}</p></div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700" aria-hidden="true">▱</span>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-x-4 gap-y-1 border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <span>{{ number_format($metrics['normal_versions_total'], 0, ',', ' ') }} normales</span>
                        <span>{{ number_format($metrics['legacy_versions_total'], 0, ',', ' ') }} historiques</span>
                    </div>
                </article>

                <article class="rounded-2xl border border-indigo-200 bg-indigo-700 p-5 text-white shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div><p class="text-sm font-medium text-indigo-100">Revenus confirmés</p><p class="mt-3 text-3xl font-bold tracking-tight">{{ number_format($metrics['revenue_total'], 0, ',', ' ') }} <span class="text-base font-semibold">FCFA</span></p></div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-lg" aria-hidden="true">◈</span>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-x-4 gap-y-1 border-t border-white/15 pt-4 text-xs text-indigo-100">
                        <span>{{ number_format($metrics['paid_versions'], 0, ',', ' ') }} versions payées</span>
                        <span>+{{ number_format($metrics['revenue_last_30_days'], 0, ',', ' ') }} FCFA / 30 j</span>
                    </div>
                </article>
            </div>
        </section>

        <section aria-labelledby="payment-status-heading" class="space-y-4">
            <div>
                <h2 id="payment-status-heading" class="text-base font-semibold text-slate-900">État des paiements</h2>
                <p class="mt-1 text-xs text-slate-500">Nombre d’enregistrements par statut. Le revenu est calculé séparément sur les versions admissibles.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                @foreach ([
                    ['label' => 'Confirmés', 'value' => $metrics['payments_paid']],
                    ['label' => 'En attente', 'value' => $metrics['payments_pending']],
                    ['label' => 'Échoués', 'value' => $metrics['payments_failed']],
                    ['label' => 'Annulés', 'value' => $metrics['payments_cancelled']],
                ] as $paymentStatus)
                    <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 sm:px-5">
                        <p class="text-xs font-medium text-slate-500">{{ $paymentStatus['label'] }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($paymentStatus['value'], 0, ',', ' ') }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><h2 class="text-base font-semibold">Évolution des revenus</h2><p class="mt-1 text-xs text-slate-500">Versions payées confirmées · six derniers mois</p></div>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">FCFA</span>
                </div>
                @if ($hasRevenueChartData)
                    <div role="img" aria-label="Graphique des revenus confirmés par mois" class="mt-6 flex h-52 min-w-0 items-end gap-2 border-b border-slate-100 px-1 sm:gap-4">
                        @foreach ($revenueChart as $month)
                            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2" title="{{ $month['label'] }} : {{ number_format($month['revenue'], 0, ',', ' ') }} FCFA">
                                <span class="hidden text-[10px] font-medium text-slate-500 sm:block">{{ $month['revenue'] ? number_format($month['revenue'], 0, ',', ' ') : '' }}</span>
                                <div class="flex h-36 w-full items-end justify-center">
                                    <div class="w-full max-w-12 rounded-t-md bg-indigo-500 transition-all" style="height: {{ $month['height'] }}%"></div>
                                </div>
                                <span class="truncate text-[10px] text-slate-500 sm:text-xs">{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="mt-6 flex h-52 flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 text-center">
                        <span class="text-sm font-medium text-slate-700">Aucun revenu récent à afficher</span>
                        <span class="mt-1 text-xs text-slate-500">Les mois sans données restent à zéro.</span>
                    </div>
                @endif
            </article>

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><h2 class="text-base font-semibold">Évolution des inscriptions</h2><p class="mt-1 text-xs text-slate-500">Nouveaux comptes créés par mois · six derniers mois</p></div>
                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">Comptes</span>
                </div>
                @if ($hasSignupChartData)
                    <div role="img" aria-label="Graphique des inscriptions par mois" class="mt-6 flex h-52 min-w-0 items-end gap-2 border-b border-slate-100 px-1 sm:gap-4">
                        @foreach ($signupChart as $month)
                            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2" title="{{ $month['label'] }} : {{ $month['signups'] }} inscription(s)">
                                <span class="text-[10px] font-medium text-slate-500">{{ $month['signups'] ?: '' }}</span>
                                <div class="flex h-36 w-full items-end justify-center">
                                    <div class="w-full max-w-12 rounded-t-md bg-sky-500 transition-all" style="height: {{ $month['height'] }}%"></div>
                                </div>
                                <span class="truncate text-[10px] text-slate-500 sm:text-xs">{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="mt-6 flex h-52 flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 text-center">
                        <span class="text-sm font-medium text-slate-700">Aucune inscription sur la période</span>
                        <span class="mt-1 text-xs text-slate-500">Les mois sans données restent à zéro.</span>
                    </div>
                @endif
            </article>
        </section>

        <aside class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">
            <span class="font-semibold">Note sur les données historiques :</span> {{ $legacyRevenueNote }}
        </aside>

        <section aria-labelledby="recent-activity-heading" class="space-y-4">
            <div>
                <h2 id="recent-activity-heading" class="text-base font-semibold text-slate-900">Activité récente</h2>
                <p class="mt-1 text-xs text-slate-500">Les paiements affichés sont dédupliqués par version et excluent les références historiques.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 2xl:grid-cols-3">
                <article class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4"><h3 class="text-sm font-semibold">Derniers utilisateurs</h3></div>
                    @forelse ($recentUsers as $recentUser)
                        <div class="flex items-center justify-between gap-3 border-b border-slate-50 px-5 py-3 last:border-0">
                            <span class="min-w-0 truncate text-sm font-medium text-slate-700">{{ $recentUser->name }}</span>
                            <time class="shrink-0 text-xs text-slate-400" datetime="{{ $recentUser->created_at?->toIso8601String() }}">{{ $recentUser->created_at?->format('d/m/Y') }}</time>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Aucun utilisateur enregistré.</p>
                    @endforelse
                </article>

                <article class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4"><h3 class="text-sm font-semibold">Derniers CV créés</h3></div>
                    @forelse ($recentResumes as $recentResume)
                        <div class="flex items-center justify-between gap-3 border-b border-slate-50 px-5 py-3 last:border-0">
                            <div class="min-w-0"><p class="truncate text-sm font-medium text-slate-700">{{ $recentResume->title }}</p><p class="mt-0.5 truncate text-xs text-slate-400">{{ $recentResume->user?->name ?? 'Compte supprimé' }}</p></div>
                            <time class="shrink-0 text-xs text-slate-400" datetime="{{ $recentResume->created_at?->toIso8601String() }}">{{ $recentResume->created_at?->format('d/m/Y') }}</time>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Aucun CV créé.</p>
                    @endforelse
                </article>

                <article class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4"><h3 class="text-sm font-semibold">Derniers paiements confirmés</h3></div>
                    @forelse ($recentPaidVersions as $recentPaidVersion)
                        <div class="flex items-center justify-between gap-3 border-b border-slate-50 px-5 py-3 last:border-0">
                            <div class="min-w-0"><p class="truncate text-sm font-medium text-slate-700">{{ $recentPaidVersion->resume_title }} · V{{ $recentPaidVersion->version_number }}</p><p class="mt-0.5 truncate text-xs text-slate-400">{{ $recentPaidVersion->user_name }}</p></div>
                            <time class="shrink-0 text-right text-xs text-slate-500" datetime="{{ \Illuminate\Support\Carbon::parse($recentPaidVersion->confirmed_at)->toIso8601String() }}">{{ number_format(\App\Services\PaymentSimulationService::AMOUNT, 0, ',', ' ') }} FCFA<br>{{ \Illuminate\Support\Carbon::parse($recentPaidVersion->confirmed_at)->format('d/m/Y') }}</time>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Aucun paiement récent fiable.</p>
                    @endforelse
                </article>
            </div>
        </section>
    </div>
@endsection
