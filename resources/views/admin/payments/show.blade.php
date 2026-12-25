@extends('layouts.admin')

@section('title', 'Paiement #'.$payment->id)

@section('content')
    @php
        $statusLabels = ['paid' => 'Confirmé', 'pending' => 'En attente', 'failed' => 'Échoué', 'cancelled' => 'Annulé'];
        $statusStyles = ['paid' => 'bg-emerald-50 text-emerald-700', 'pending' => 'bg-amber-50 text-amber-700', 'failed' => 'bg-rose-50 text-rose-700', 'cancelled' => 'bg-slate-100 text-slate-600'];
    @endphp
    <div class="space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><a href="{{ route('admin.payments.index') }}" class="text-sm font-semibold text-indigo-700 hover:underline">← Tous les paiements</a><p class="mt-3 text-sm font-medium text-indigo-600">Détail de transaction</p><h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Paiement #{{ $payment->id }}</h1></div><span class="w-fit rounded-full px-3 py-1.5 text-sm font-semibold {{ $statusStyles[$payment->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $statusLabels[$payment->status] ?? $payment->status }}</span></header>

        <section class="grid gap-5 xl:grid-cols-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-base font-semibold text-slate-900">Informations de transaction</h2><dl class="mt-5 grid grid-cols-1 gap-x-5 gap-y-4 sm:grid-cols-2">
                @foreach ([['ID', '#'.$payment->id], ['Référence', $payment->transaction_id ?: 'Non disponible'], ['Statut', $statusLabels[$payment->status] ?? $payment->status], ['Montant', number_format((float) $payment->amount, 0, ',', ' ').' '.$payment->currency], ['Création', $payment->created_at?->format('d/m/Y H:i:s') ?? 'Non disponible'], ['Dernière mise à jour', $payment->updated_at?->format('d/m/Y H:i:s') ?? 'Non disponible'], ['Confirmation', $payment->paid_at?->format('d/m/Y H:i:s') ?? 'Non disponible'], ['Fournisseur enregistré', $payment->provider ?: 'Non disponible']] as [$label, $value])
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt><dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $value }}</dd></div>
                @endforeach
            </dl></article>

            <article class="rounded-2xl border {{ $coherent ? 'border-emerald-200 bg-emerald-50/50' : 'border-rose-200 bg-rose-50/60' }} p-5 shadow-sm sm:p-6"><div class="flex items-start justify-between gap-3"><h2 class="text-base font-semibold text-slate-900">Cohérence des relations</h2><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $coherent ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $coherent ? 'Cohérentes' : 'À vérifier' }}</span></div><p class="mt-2 text-sm text-slate-600">{{ $coherent ? 'Le compte, le CV et la version liés à cette transaction concordent.' : 'Au moins une relation attendue est absente ou incohérente.' }}</p>
                <dl class="mt-5 space-y-4">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Utilisateur</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $payment->user?->name ?? 'Utilisateur indisponible' }} · {{ $payment->user?->email ?? 'E-mail indisponible' }} <span class="text-slate-500">(ID {{ $payment->user_id }})</span></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">CV</dt><dd class="mt-1 text-sm font-medium text-slate-800">@if ($payment->resume)<a class="text-indigo-700 hover:underline" href="{{ route('admin.resumes.show', $payment->resume) }}">{{ $payment->resume->title }}</a> <span class="text-slate-500">(ID {{ $payment->resume_id }})</span>@else CV indisponible (ID {{ $payment->resume_id }}) @endif</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Version</dt><dd class="mt-1 text-sm font-medium text-slate-800">@if ($payment->resumeVersion && $payment->resume)<a class="text-indigo-700 hover:underline" href="{{ route('admin.resumes.versions.show', [$payment->resume, $payment->resumeVersion]) }}">Version {{ $payment->resumeVersion->version_number }}</a><span class="text-slate-500"> · ID {{ $payment->resume_version_id }} · {{ $payment->resumeVersion->source }}</span><div class="mt-1 break-all font-mono text-xs text-slate-500">{{ $payment->resumeVersion->content_hash }}</div><div class="mt-1 text-xs text-slate-500">Créée le {{ $payment->resumeVersion->created_at?->format('d/m/Y H:i') ?? 'date indisponible' }}</div>@elseif ($payment->resumeVersion) Version {{ $payment->resumeVersion->version_number }} · ID {{ $payment->resume_version_id }} · {{ $payment->resumeVersion->source }}<div class="mt-1 break-all font-mono text-xs text-slate-500">{{ $payment->resumeVersion->content_hash }}</div>@else Version indisponible (ID {{ $payment->resume_version_id ?? '—' }}) @endif</dd></div>
                </dl>
            </article>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-base font-semibold text-slate-900">Admissibilité au revenu</h2>@if ($eligibleRevenue)<p class="mt-2 text-sm text-emerald-800">Cette transaction satisfait les critères de paiement confirmé cohérent en XOF au tarif de 1 000 FCFA.</p>@else<p class="mt-2 text-sm text-slate-600">Cette transaction n’est pas retenue dans le revenu admissible. Le statut, le montant, la devise ou les relations ne satisfont pas tous les critères.</p>@endif<p class="mt-3 text-xs text-slate-500">Les revenus sont agrégés une seule fois par version. Cette page est en lecture seule.</p></section>
    </div>
@endsection
