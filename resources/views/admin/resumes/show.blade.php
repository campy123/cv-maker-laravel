@extends('layouts.admin')

@section('title', 'Détail du CV')

@section('content')
    <div class="space-y-6">
        <a href="{{ route('admin.resumes.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-700">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14 18-6-6 6-6M8 12h12" /></svg>
            Retour à la liste des CV
        </a>

        <header class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div class="min-w-0">
                <p class="text-sm font-medium text-indigo-600">CV · #{{ $resume->id }}</p>
                <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $resume->title }}</h1>
                <p class="mt-2 text-sm text-slate-500">Propriétaire : <span class="font-medium text-slate-700">{{ $resume->user?->name ?? 'Compte indisponible' }}</span> · {{ $resume->user?->email ?? '—' }}</p>
            </div>
            <div class="shrink-0 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500">
                <p>Créé : <span class="font-medium text-slate-700">{{ $resume->created_at?->format('d/m/Y H:i') ?? '—' }}</span></p>
                <p class="mt-1">Modifié : <span class="font-medium text-slate-700">{{ $resume->updated_at?->format('d/m/Y H:i') ?? '—' }}</span></p>
            </div>
        </header>

        <section aria-labelledby="resume-stats-heading" class="space-y-4">
            <div>
                <h2 id="resume-stats-heading" class="text-base font-semibold text-slate-900">Statistiques du CV</h2>
                <p class="mt-1 text-xs text-slate-500">Le revenu admissible est calculé une seule fois par version payée cohérente.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-7">
                @foreach ([
                    ['label' => 'Versions', 'value' => number_format($stats['versions_total'], 0, ',', ' ')],
                    ['label' => 'Normales', 'value' => number_format($stats['normal_versions'], 0, ',', ' ')],
                    ['label' => 'Historiques', 'value' => number_format($stats['legacy_versions'], 0, ',', ' ')],
                    ['label' => 'Payées', 'value' => number_format($stats['paid_versions'], 0, ',', ' ')],
                    ['label' => 'Non payées', 'value' => number_format($stats['unpaid_versions'], 0, ',', ' ')],
                    ['label' => 'Tentatives', 'value' => number_format($stats['payment_attempts'], 0, ',', ' ')],
                ] as $stat)
                    <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-[11px] font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $stat['value'] }}</p>
                    </article>
                @endforeach
                <article class="col-span-2 rounded-xl border border-indigo-200 bg-indigo-700 p-4 text-white shadow-sm sm:col-span-1">
                    <p class="text-[11px] font-medium text-indigo-100">Total admissible</p>
                    <p class="mt-2 text-xl font-bold tabular-nums">{{ number_format($stats['eligible_total'], 0, ',', ' ') }} FCFA</p>
                </article>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="resume-versions-heading">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
                <h2 id="resume-versions-heading" class="text-sm font-semibold text-slate-900">Historique des versions</h2>
                <p class="mt-1 text-xs text-slate-500">Le contenu des snapshots n’est pas affiché dans cette vue.</p>
            </div>

            @if ($versions->isEmpty())
                <div class="px-5 py-12 text-center">
                    <h3 class="text-sm font-semibold text-slate-900">Aucune version enregistrée</h3>
                    <p class="mt-1 text-sm text-slate-500">L’historique apparaîtra ici lorsque des versions seront préparées.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-[950px] w-full divide-y divide-slate-100 text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="px-5 py-3.5">Version</th>
                                <th scope="col" class="px-5 py-3.5">Type</th>
                                <th scope="col" class="px-5 py-3.5">Création</th>
                                <th scope="col" class="px-5 py-3.5">Hash SHA-256</th>
                                <th scope="col" class="px-5 py-3.5">Paiement</th>
                                <th scope="col" class="px-5 py-3.5">Montant</th>
                                <th scope="col" class="px-5 py-3.5">Date de paiement</th>
                                <th scope="col" class="px-5 py-3.5"><span class="sr-only">Action</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($versions as $version)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-800">V{{ $version->version_number }} <span class="font-normal text-slate-400">· #{{ $version->id }}</span></td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($version->source === 'legacy_baseline')
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">legacy_baseline</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Normale</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $version->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-500" title="{{ $version->content_hash }}">{{ \Illuminate\Support\Str::limit($version->content_hash, 18, '…') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($version->admin_is_paid)
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Payée</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Non payée</span>
                                            @php($latestAttempt = $version->payments->first())
                                            @if ($latestAttempt)
                                                <span class="ml-1 text-[11px] text-slate-400">· {{ $latestAttempt->status }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ $version->admin_paid_amount ? number_format($version->admin_paid_amount, 0, ',', ' ').' FCFA' : '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $version->admin_paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <a href="{{ route('admin.resumes.versions.show', [$resume, $version]) }}" class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">Consulter</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <aside class="rounded-xl border border-slate-200 bg-slate-100/70 px-4 py-3 text-xs leading-5 text-slate-600">
            Cette page est en consultation uniquement. Les snapshots et les paiements ne peuvent pas être modifiés depuis l’administration.
        </aside>
    </div>
@endsection
