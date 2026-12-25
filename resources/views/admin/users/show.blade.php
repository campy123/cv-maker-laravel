@extends('layouts.admin')

@section('title', 'Compte utilisateur')

@section('content')
    <div class="space-y-6">
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-700">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14 18-6-6 6-6M8 12h12" /></svg>
            Retour aux utilisateurs
        </a>

        <header class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-lg font-bold text-indigo-700" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-indigo-600">Compte utilisateur · #{{ $user->id }}</p>
                    <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-slate-900">{{ $user->name }}</h1>
                    <p class="mt-1 break-all text-sm text-slate-500">{{ $user->email }}</p>
                </div>
            </div>
            @if ($user->isAdmin())
                <span class="inline-flex w-fit rounded-full bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700">Administrateur</span>
            @else
                <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">Utilisateur</span>
            @endif
        </header>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="account-lifecycle-heading">
            <h2 id="account-lifecycle-heading" class="text-sm font-semibold text-slate-900">Cycle de vie du compte</h2>
            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div><dt class="text-xs text-slate-500">Statut</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $user->account_status === 'pending_deletion' ? 'Suppression demandée' : ucfirst($user->account_status) }}</dd></div>
                <div><dt class="text-xs text-slate-500">Demande reçue</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $user->deletion_requested_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Suppression programmée</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $user->scheduled_deletion_at?->format('d/m/Y H:i') ?? 'Non programmée' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Finalisation</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $user->deletion_completed_at?->format('d/m/Y H:i') ?? 'Non finalisée' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Politique</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $deletionPolicyEnabled ? 'Activée explicitement' : 'Inactive — validation juridique en attente' }}</dd></div>
            </dl>
        </section>

        <section aria-labelledby="account-info-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="account-info-heading" class="text-sm font-semibold text-slate-900">Informations générales</h2>
            </div>
            <dl class="grid grid-cols-1 gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-4">
                <div class="bg-white px-5 py-4 sm:px-6">
                    <dt class="text-xs font-medium text-slate-500">Nom</dt>
                    <dd class="mt-1.5 break-words text-sm font-semibold text-slate-800">{{ $user->name }}</dd>
                </div>
                <div class="bg-white px-5 py-4 sm:px-6">
                    <dt class="text-xs font-medium text-slate-500">Adresse e-mail</dt>
                    <dd class="mt-1.5 break-all text-sm font-semibold text-slate-800">{{ $user->email }}</dd>
                </div>
                <div class="bg-white px-5 py-4 sm:px-6">
                    <dt class="text-xs font-medium text-slate-500">Compte créé le</dt>
                    <dd class="mt-1.5 text-sm font-semibold text-slate-800">{{ $user->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
                <div class="bg-white px-5 py-4 sm:px-6">
                    <dt class="text-xs font-medium text-slate-500">Dernière mise à jour</dt>
                    <dd class="mt-1.5 text-sm font-semibold text-slate-800">{{ $user->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="account-activity-heading" class="space-y-4">
            <div>
                <h2 id="account-activity-heading" class="text-base font-semibold text-slate-900">Activité sur la plateforme</h2>
                <p class="mt-1 text-xs text-slate-500">Les paiements admissibles sont confirmés, en XOF, au tarif prévu et reliés à une version et à son CV.</p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">CV créés</p>
                    <p class="mt-3 text-3xl font-bold tabular-nums text-slate-900">{{ number_format($stats['resumes'], 0, ',', ' ') }}</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Versions créées</p>
                    <p class="mt-3 text-3xl font-bold tabular-nums text-slate-900">{{ number_format($stats['versions'], 0, ',', ' ') }}</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Versions payées</p>
                    <p class="mt-3 text-3xl font-bold tabular-nums text-emerald-700">{{ number_format($stats['paid_versions'], 0, ',', ' ') }}</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Tentatives de paiement</p>
                    <p class="mt-3 text-3xl font-bold tabular-nums text-slate-900">{{ number_format($stats['payment_attempts'], 0, ',', ' ') }}</p>
                </article>
                <article class="rounded-2xl border border-indigo-200 bg-indigo-700 p-5 text-white shadow-sm sm:col-span-2 xl:col-span-1">
                    <p class="text-xs font-medium text-indigo-100">Total admissible</p>
                    <p class="mt-3 text-2xl font-bold tabular-nums">{{ number_format($stats['eligible_payments_total'], 0, ',', ' ') }} <span class="text-sm">FCFA</span></p>
                    <p class="mt-1 text-[11px] text-indigo-100">Versions payées distinctes</p>
                </article>
            </div>
        </section>

        <aside class="rounded-xl border border-slate-200 bg-slate-100/70 px-4 py-3 text-xs leading-5 text-slate-600">
            Cette page est en consultation uniquement. Les informations d’authentification et les actions de modification ne sont pas exposées.
        </aside>
    </div>
@endsection
