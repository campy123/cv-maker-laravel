@extends('layouts.admin')

@section('title', 'CV')

@section('content')
    <div class="space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Administration</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">CV de la plateforme</h1>
                <p class="mt-2 text-sm text-slate-500">Consultation des CV, de leurs propriétaires et de leur historique de versions.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-sm">
                <span class="font-semibold text-slate-900">{{ number_format($resumes->total(), 0, ',', ' ') }}</span>
                <span class="text-slate-500"> résultat(s)</span>
            </div>
        </header>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <form method="GET" action="{{ route('admin.resumes.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="xl:col-span-5">
                    <label for="resume-search" class="mb-1.5 block text-xs font-semibold text-slate-600">Recherche</label>
                    <input id="resume-search" name="search" type="search" value="{{ $search }}" maxlength="100" placeholder="Titre, nom ou adresse e-mail du propriétaire" class="w-full rounded-lg border-slate-300 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="xl:col-span-3">
                    <label for="resume-version-filter" class="mb-1.5 block text-xs font-semibold text-slate-600">Versions</label>
                    <select id="resume-version-filter" name="versions" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="all" @selected($versionFilter === 'all')>Tous les CV</option>
                        <option value="with" @selected($versionFilter === 'with')>Avec versions</option>
                        <option value="without" @selected($versionFilter === 'without')>Sans version</option>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label for="resume-sort" class="mb-1.5 block text-xs font-semibold text-slate-600">Tri</label>
                    <select id="resume-sort" name="sort" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="newest" @selected($sort === 'newest')>Création récente</option>
                        <option value="oldest" @selected($sort === 'oldest')>Création ancienne</option>
                        <option value="updated_newest" @selected($sort === 'updated_newest')>Modification récente</option>
                        <option value="updated_oldest" @selected($sort === 'updated_oldest')>Modification ancienne</option>
                    </select>
                </div>
                <div class="flex gap-2 xl:col-span-2">
                    <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Filtrer</button>
                    @if ($search !== '' || $versionFilter !== 'all' || $sort !== 'newest')
                        <a href="{{ route('admin.resumes.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50" aria-label="Effacer les filtres">Effacer</a>
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="resumes-table-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-4 sm:px-6">
                <h2 id="resumes-table-heading" class="text-sm font-semibold text-slate-900">CV enregistrés</h2>
                @if ($resumes->total() > 0)
                    <p class="text-xs text-slate-500">Affichage {{ number_format($resumes->firstItem(), 0, ',', ' ') }}–{{ number_format($resumes->lastItem(), 0, ',', ' ') }} sur {{ number_format($resumes->total(), 0, ',', ' ') }}</p>
                @endif
            </div>

            @if ($resumes->isEmpty())
                <div class="px-5 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-500" aria-hidden="true">▤</span>
                    <h3 class="mt-4 text-sm font-semibold text-slate-900">Aucun CV trouvé</h3>
                    <p class="mt-1 text-sm text-slate-500">Aucun CV ne correspond à votre recherche ou à vos filtres.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-[1000px] w-full divide-y divide-slate-100 text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="px-5 py-3.5">ID</th>
                                <th scope="col" class="px-5 py-3.5">Titre du CV</th>
                                <th scope="col" class="px-5 py-3.5">Propriétaire</th>
                                <th scope="col" class="px-5 py-3.5">Adresse e-mail</th>
                                <th scope="col" class="px-5 py-3.5">Versions</th>
                                <th scope="col" class="px-5 py-3.5">Création</th>
                                <th scope="col" class="px-5 py-3.5">Dernière modification</th>
                                <th scope="col" class="px-5 py-3.5"><span class="sr-only">Action</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($resumes as $listedResume)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-4 text-xs tabular-nums text-slate-500">#{{ $listedResume->id }}</td>
                                    <td class="max-w-56 truncate px-5 py-4 text-sm font-semibold text-slate-800">{{ $listedResume->title }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-slate-700">{{ $listedResume->user?->name ?? 'Compte indisponible' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $listedResume->user?->email ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm tabular-nums text-slate-700">{{ number_format($listedResume->versions_count, 0, ',', ' ') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $listedResume->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $listedResume->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <a href="{{ route('admin.resumes.show', $listedResume) }}" class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">Consulter</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($resumes->hasPages())
                    <div class="border-t border-slate-100 px-4 py-4 sm:px-6">
                        {{ $resumes->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
