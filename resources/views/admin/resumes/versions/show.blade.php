@extends('layouts.admin')

@section('title', 'Détail de la version')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
            <a href="{{ route('admin.resumes.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-700">Retour à la liste des CV</a>
            <a href="{{ route('admin.resumes.show', $resume) }}" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 transition hover:text-indigo-800">Voir le CV associé</a>
        </div>

        <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-indigo-600">Détail de version · #{{ $version->id }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Version {{ $version->version_number }}</h1>
                    <p class="mt-2 text-sm text-slate-500">CV : <a href="{{ route('admin.resumes.show', $resume) }}" class="font-medium text-indigo-700 hover:underline">{{ $resume->title }}</a> · Propriétaire : {{ $resume->user?->name ?? 'Compte indisponible' }}</p>
                </div>
                @if ($isPaid)
                    <span class="inline-flex w-fit rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">Version payée</span>
                @else
                    <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">Version non payée</span>
                @endif
            </div>
        </header>

        <section aria-labelledby="version-information-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="version-information-heading" class="text-sm font-semibold text-slate-900">Informations de la version</h2>
            </div>
            <dl class="grid grid-cols-1 gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-3">
                <div class="bg-white px-5 py-4 sm:px-6"><dt class="text-xs font-medium text-slate-500">Identifiant</dt><dd class="mt-1.5 text-sm font-semibold text-slate-800">#{{ $version->id }}</dd></div>
                <div class="bg-white px-5 py-4 sm:px-6"><dt class="text-xs font-medium text-slate-500">CV associé</dt><dd class="mt-1.5 text-sm font-semibold text-slate-800">#{{ $resume->id }} · {{ $resume->title }}</dd></div>
                <div class="bg-white px-5 py-4 sm:px-6"><dt class="text-xs font-medium text-slate-500">Propriétaire</dt><dd class="mt-1.5 text-sm font-semibold text-slate-800">{{ $resume->user?->name ?? 'Compte indisponible' }} · {{ $resume->user?->email ?? '—' }}</dd></div>
                <div class="bg-white px-5 py-4 sm:px-6">
                    <dt class="text-xs font-medium text-slate-500">Type</dt>
                    <dd class="mt-1.5 text-sm font-semibold text-slate-800">{{ $version->source === 'legacy_baseline' ? 'legacy_baseline · référence historique' : 'Version normale' }}</dd>
                </div>
                <div class="bg-white px-5 py-4 sm:px-6"><dt class="text-xs font-medium text-slate-500">Créée le</dt><dd class="mt-1.5 text-sm font-semibold text-slate-800">{{ $version->created_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div class="min-w-0 bg-white px-5 py-4 sm:px-6"><dt class="text-xs font-medium text-slate-500">Hash SHA-256</dt><dd class="mt-1.5 break-all font-mono text-xs leading-5 text-slate-700">{{ $version->content_hash }}</dd></div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="payment-history-heading">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
                <h2 id="payment-history-heading" class="text-sm font-semibold text-slate-900">Historique des tentatives de paiement</h2>
                <p class="mt-1 text-xs text-slate-500">Une version ne contribue au revenu admissible qu’une seule fois.</p>
            </div>

            @if ($paymentHistory->isEmpty())
                <div class="px-5 py-12 text-center">
                    <h3 class="text-sm font-semibold text-slate-900">Aucune tentative de paiement</h3>
                    <p class="mt-1 text-sm text-slate-500">Aucun paiement n’est associé à cette version.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-[850px] w-full divide-y divide-slate-100 text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="px-5 py-3.5">Tentative</th>
                                <th scope="col" class="px-5 py-3.5">Statut</th>
                                <th scope="col" class="px-5 py-3.5">Montant</th>
                                <th scope="col" class="px-5 py-3.5">Devise</th>
                                <th scope="col" class="px-5 py-3.5">Créée le</th>
                                <th scope="col" class="px-5 py-3.5">Payée le</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($paymentHistory as $entry)
                                @php($payment = $entry['payment'])
                                <tr class="hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-slate-700">#{{ $payment->id }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($entry['display_status'] === 'paid' && $entry['eligible_paid'])
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Confirmé</span>
                                        @elseif ($entry['display_status'] === 'paid_incoherent')
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Payé · non admissible</span>
                                        @elseif ($payment->status === 'pending')
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">En attente</span>
                                        @elseif ($payment->status === 'failed')
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Échoué</span>
                                        @elseif ($payment->status === 'cancelled')
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Annulé</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $payment->status }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ number_format((float) $payment->amount, 0, ',', ' ') }} FCFA</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $payment->currency }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $payment->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $payment->paid_at?->format('d/m/Y H:i') ?? 'Non renseignée' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($version->source === 'legacy_baseline' && $eligiblePayment && ! $eligiblePayment->paid_at)
            <aside class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">
                Cette version est une référence historique. La date de confirmation d’un paiement antérieur n’est pas disponible ; aucune date n’est déduite de la date de création du snapshot.
            </aside>
        @endif

        <aside class="rounded-xl border border-slate-200 bg-slate-100/70 px-4 py-3 text-xs leading-5 text-slate-600">
            Cette page est en consultation uniquement. Le contenu du snapshot, les paiements et les versions ne peuvent pas être modifiés depuis l’administration.
        </aside>
    </div>
@endsection
