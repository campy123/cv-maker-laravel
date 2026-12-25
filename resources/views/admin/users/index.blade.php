@extends('layouts.admin')

@section('title', 'Utilisateurs')

@section('content')
    <div class="space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Administration</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Utilisateurs</h1>
                <p class="mt-2 text-sm text-slate-500">Consultation des comptes et de leur activité sur la plateforme.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-sm">
                <span class="font-semibold text-slate-900">{{ number_format($users->total(), 0, ',', ' ') }}</span>
                <span class="text-slate-500"> résultat(s)</span>
            </div>
        </header>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="xl:col-span-4">
                    <label for="user-search" class="mb-1.5 block text-xs font-semibold text-slate-600">Recherche</label>
                    <input id="user-search" name="search" type="search" value="{{ $search }}" maxlength="100" placeholder="Nom ou adresse e-mail" class="w-full rounded-lg border-slate-300 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="xl:col-span-2">
                    <label for="user-role" class="mb-1.5 block text-xs font-semibold text-slate-600">Rôle</label>
                    <select id="user-role" name="role" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="all" @selected($role === 'all')>Tous</option>
                        <option value="admin" @selected($role === 'admin')>Administrateurs</option>
                        <option value="user" @selected($role === 'user')>Utilisateurs</option>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label for="account-status" class="mb-1.5 block text-xs font-semibold text-slate-600">État du compte</label>
                    <select id="account-status" name="account_status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                        <option value="all" @selected($accountStatus === 'all')>Tous</option>
                        <option value="active" @selected($accountStatus === 'active')>Actifs</option>
                        <option value="pending_deletion" @selected($accountStatus === 'pending_deletion')>Suppression demandée</option>
                        <option value="expired" @selected($accountStatus === 'expired')>Échéance expirée</option>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label for="user-sort" class="mb-1.5 block text-xs font-semibold text-slate-600">Inscription</label>
                    <select id="user-sort" name="sort" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="newest" @selected($sort === 'newest')>Plus récents</option>
                        <option value="oldest" @selected($sort === 'oldest')>Plus anciens</option>
                    </select>
                </div>
                <div class="flex gap-2 xl:col-span-2">
                    <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Filtrer</button>
                    @if ($search !== '' || $role !== 'all' || $accountStatus !== 'all' || $sort !== 'newest')
                        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50" aria-label="Effacer les filtres">Effacer</a>
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="users-table-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-4 sm:px-6">
                <h2 id="users-table-heading" class="text-sm font-semibold text-slate-900">Comptes enregistrés</h2>
                @if ($users->total() > 0)
                    <p class="text-xs text-slate-500">Affichage {{ number_format($users->firstItem(), 0, ',', ' ') }}–{{ number_format($users->lastItem(), 0, ',', ' ') }} sur {{ number_format($users->total(), 0, ',', ' ') }}</p>
                @endif
            </div>

            @if ($users->isEmpty())
                <div class="px-5 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-500" aria-hidden="true">♙</span>
                    <h3 class="mt-4 text-sm font-semibold text-slate-900">Aucun utilisateur trouvé</h3>
                    <p class="mt-1 text-sm text-slate-500">Essayez de modifier la recherche ou les filtres.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-[1050px] w-full divide-y divide-slate-100 text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="px-5 py-3.5">ID</th>
                                <th scope="col" class="px-5 py-3.5">Nom complet</th>
                                <th scope="col" class="px-5 py-3.5">Adresse e-mail</th>
                                <th scope="col" class="px-5 py-3.5">Rôle</th>
                                <th scope="col" class="px-5 py-3.5">État</th>
                                <th scope="col" class="px-5 py-3.5">Inscription</th>
                                <th scope="col" class="px-5 py-3.5">CV créés</th>
                                <th scope="col" class="px-5 py-3.5">Dernière mise à jour</th>
                                <th scope="col" class="px-5 py-3.5"><span class="sr-only">Action</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($users as $listedUser)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-4 text-xs tabular-nums text-slate-500">#{{ $listedUser->id }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-800">{{ $listedUser->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $listedUser->email }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($listedUser->isAdmin())
                                            <span class="inline-flex rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">Administrateur</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Utilisateur</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">
                                        {{ $listedUser->account_status === 'pending_deletion' ? 'Suppression demandée' : ucfirst($listedUser->account_status) }}
                                        @if ($deletionPolicyEnabled && $listedUser->scheduled_deletion_at && $listedUser->scheduled_deletion_at->isPast())
                                            <span class="block font-semibold text-rose-700">Échéance expirée</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $listedUser->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm tabular-nums text-slate-700">{{ number_format($listedUser->resumes_count, 0, ',', ' ') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $listedUser->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <a href="{{ route('admin.users.show', $listedUser) }}" class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">Consulter</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="border-t border-slate-100 px-4 py-4 sm:px-6">
                        {{ $users->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
