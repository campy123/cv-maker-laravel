@extends('layouts.admin')

@section('title', 'Paiements')

@section('content')
    @php
        $statusLabels = ['paid' => 'Confirmés', 'pending' => 'En attente', 'failed' => 'Échoués', 'cancelled' => 'Annulés'];
        $statusStyles = ['paid' => 'bg-emerald-50 text-emerald-700', 'pending' => 'bg-amber-50 text-amber-700', 'failed' => 'bg-rose-50 text-rose-700', 'cancelled' => 'bg-slate-100 text-slate-600'];
        $totalAttempts = max(1, $stats['attempts']);
    @endphp
    <div class="space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Administration</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Supervision des paiements</h1>
                <p class="mt-2 text-sm text-slate-500">Consultation des transactions et des revenus admissibles. Aucune action de paiement n’est disponible ici.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-sm"><strong class="text-slate-900">{{ number_format($payments->total(), 0, ',', ' ') }}</strong> <span class="text-slate-500">résultat(s)</span></div>
        </header>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistiques financières">
            @foreach ([['Tentatives', $stats['attempts'], 'text-slate-900'], ['Paiements confirmés', $stats['paid_attempts'], 'text-emerald-700'], ['Versions payées', $stats['eligible_versions'], 'text-indigo-700'], ['Revenu admissible total', number_format($stats['revenue_total'], 0, ',', ' ').' FCFA', 'text-slate-900'], ['En attente', $stats['pending'], 'text-amber-700'], ['Échoués', $stats['failed'], 'text-rose-700'], ['Annulés', $stats['cancelled'], 'text-slate-600'], ['Revenu admissible ce mois', number_format($stats['revenue_month'], 0, ',', ' ').' FCFA', 'text-emerald-700']] as [$label, $value, $color])
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold tabular-nums {{ $color }}">{{ $value }}</p></article>
            @endforeach
        </section>

        <section class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="text-sm font-semibold text-slate-900">Répartition des tentatives</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($statusLabels as $key => $label)
                        @php($count = (int) ($stats['by_status'][$key] ?? 0))
                        <div><div class="mb-1 flex justify-between text-xs"><span class="font-medium text-slate-600">{{ $label }}</span><span class="tabular-nums text-slate-500">{{ number_format($count, 0, ',', ' ') }}</span></div><div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $key === 'paid' ? 'bg-emerald-500' : ($key === 'pending' ? 'bg-amber-400' : ($key === 'failed' ? 'bg-rose-400' : 'bg-slate-400')) }}" style="width: {{ min(100, round($count / $totalAttempts * 100)) }}%"></div></div></div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 sm:p-5">
                <h2 class="text-sm font-semibold text-indigo-950">Règle de calcul</h2>
                <p class="mt-2 text-sm leading-6 text-indigo-900/80">Le revenu admissible déduplique les versions et retient uniquement les paiements confirmés cohérents de 1 000 XOF. Les versions historiques de référence sont incluses dans le cumul global, mais exclues du mois courant faute de date historique fiable.</p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <form method="GET" action="{{ route('admin.payments.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="xl:col-span-3"><label for="payment-search" class="mb-1.5 block text-xs font-semibold text-slate-600">Recherche</label><input id="payment-search" name="search" type="search" value="{{ $search }}" maxlength="100" placeholder="Nom, e-mail, référence ou ID" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></div>
                <div class="xl:col-span-2"><label for="payment-status" class="mb-1.5 block text-xs font-semibold text-slate-600">Statut</label><select id="payment-status" name="status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm"><option value="all">Tous</option>@foreach ($statusLabels as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></div>
                <div class="xl:col-span-1"><label for="payment-currency" class="mb-1.5 block text-xs font-semibold text-slate-600">Devise</label><select id="payment-currency" name="currency" class="w-full rounded-lg border-slate-300 text-sm shadow-sm"><option value="">Toutes</option>@foreach ($currencies as $availableCurrency)<option value="{{ $availableCurrency }}" @selected($currency === $availableCurrency)>{{ $availableCurrency }}</option>@endforeach</select></div>
                <div class="xl:col-span-2"><label for="date-from" class="mb-1.5 block text-xs font-semibold text-slate-600">Créé à partir du</label><input id="date-from" type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm"></div>
                <div class="xl:col-span-2"><label for="date-to" class="mb-1.5 block text-xs font-semibold text-slate-600">Jusqu’au</label><input id="date-to" type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm"></div>
                <div class="xl:col-span-2"><label for="payment-sort" class="mb-1.5 block text-xs font-semibold text-slate-600">Tri</label><select id="payment-sort" name="sort" class="w-full rounded-lg border-slate-300 text-sm shadow-sm"><option value="newest" @selected($sort === 'newest')>Plus récents</option><option value="oldest" @selected($sort === 'oldest')>Plus anciens</option><option value="amount_asc" @selected($sort === 'amount_asc')>Montant croissant</option><option value="amount_desc" @selected($sort === 'amount_desc')>Montant décroissant</option></select></div>
                <div class="flex gap-2 xl:col-span-12"><button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Appliquer</button><a href="{{ route('admin.payments.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Effacer</a></div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-sm font-semibold text-slate-900">Transactions</h2></div>
            @if ($payments->isEmpty())
                <div class="px-5 py-14 text-center"><h3 class="text-sm font-semibold text-slate-900">Aucune transaction trouvée</h3><p class="mt-1 text-sm text-slate-500">Aucun paiement ne correspond aux critères sélectionnés.</p></div>
            @else
                <div class="overflow-x-auto"><table class="min-w-[1120px] w-full divide-y divide-slate-100 text-left"><thead class="bg-slate-50"><tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500"><th class="px-4 py-3">Paiement</th><th class="px-4 py-3">Utilisateur</th><th class="px-4 py-3">CV / version</th><th class="px-4 py-3">Montant</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Création</th><th class="px-4 py-3">Paiement</th><th class="px-4 py-3"></th></tr></thead><tbody class="divide-y divide-slate-100">
                    @foreach ($payments as $payment)
                        <tr class="hover:bg-slate-50/70"><td class="px-4 py-3"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.payments.show', $payment) }}">#{{ $payment->id }}</a><div class="mt-1 max-w-48 truncate text-xs text-slate-500">{{ $payment->transaction_id ?: 'Référence indisponible' }}</div></td><td class="px-4 py-3"><div class="text-sm font-medium text-slate-800">{{ $payment->user?->name ?? 'Utilisateur indisponible' }}</div><div class="text-xs text-slate-500">{{ $payment->user?->email ?? '—' }}</div></td><td class="px-4 py-3"><div class="max-w-52 truncate text-sm text-slate-700">{{ $payment->resume?->title ?? 'CV indisponible' }}</div><div class="text-xs text-slate-500">{{ $payment->resumeVersion ? 'Version #'.$payment->resumeVersion->version_number.' · ID '.$payment->resume_version_id : 'Version indisponible' }}</div></td><td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-slate-700">{{ number_format((float) $payment->amount, 0, ',', ' ') }} {{ $payment->currency }}</td><td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$payment->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $statusLabels[$payment->status] ?? $payment->status }}</span>@if (! $payment->admin_coherent)<div class="mt-1 text-[10px] font-semibold text-rose-700">Liens incohérents</div>@endif</td><td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $payment->created_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="px-4 py-3 text-right"><a href="{{ route('admin.payments.show', $payment) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Consulter</a></td></tr>
                    @endforeach
                </tbody></table></div>
                @if ($payments->hasPages())<div class="border-t border-slate-100 px-4 py-4 sm:px-6">{{ $payments->links() }}</div>@endif
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-sm font-semibold text-slate-900">Dernières transactions</h2></div><div class="divide-y divide-slate-100">@forelse ($recentPayments as $recent)<a href="{{ route('admin.payments.show', $recent) }}" class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 hover:bg-slate-50 sm:px-6"><span><span class="text-sm font-semibold text-slate-800">#{{ $recent->id }} · {{ $recent->user?->name ?? 'Utilisateur indisponible' }}</span><span class="block text-xs text-slate-500">{{ $recent->resume?->title ?? 'CV indisponible' }} · {{ $recent->created_at?->format('d/m/Y H:i') ?? '—' }}</span></span><span class="text-sm font-semibold tabular-nums text-slate-700">{{ number_format((float) $recent->amount, 0, ',', ' ') }} {{ $recent->currency }} · {{ $statusLabels[$recent->status] ?? $recent->status }}</span></a>@empty<p class="px-5 py-8 text-center text-sm text-slate-500">Aucune transaction enregistrée.</p>@endforelse</div></section>
    </div>
@endsection
