<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Historique des versions</h2>
            <a href="{{ route('resumes.download.page', $resume) }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">
                Retour au téléchargement
            </a>
        </div>
    </x-slot>

    <main class="min-h-screen bg-gray-100 py-8 sm:py-12">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 rounded-xl border bg-white p-5 shadow-sm sm:p-7">
                <p class="text-sm text-gray-500">CV</p>
                <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $resume->title }}</h1>
                <p class="mt-2 text-sm text-gray-600">Chaque version conserve son propre contenu et son statut de paiement.</p>
            </div>

            @if($versions->isEmpty())
                <div class="rounded-xl border bg-white p-8 text-center text-gray-600 shadow-sm">
                    Aucune version préparée. Préparez le téléchargement PDF pour créer la première version.
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($versions as $version)
                        @php
                            $paid = $version->payments->contains('status', 'paid');
                            $pending = $version->payments->contains('status', 'pending');
                            $failed = $version->payments->contains('status', 'failed');
                            $cancelled = $version->payments->contains('status', 'cancelled');
                        @endphp
                        <article class="flex flex-col rounded-xl border bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold text-gray-900">Version {{ $version->version_number }}</h2>
                                    <p class="mt-1 text-sm text-gray-500">{{ $version->created_at?->format('d/m/Y H:i') }}</p>
                                </div>
                                @if($paid)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">Payée</span>
                                @elseif($pending)
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">En attente</span>
                                @elseif($failed)
                                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">Échec</span>
                                @elseif($cancelled)
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">Annulée</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">À payer</span>
                                @endif
                            </div>

                            <div class="mt-5 flex items-center justify-between border-t pt-4 text-sm">
                                <span class="text-gray-500">Montant</span>
                                <span class="font-semibold text-gray-900">1 000 XOF</span>
                            </div>

                            @if($version->source === 'legacy_baseline')
                                <p class="mt-4 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                                    Version historique de référence. Son snapshot correspond au contenu capturé lors de la migration, pas nécessairement au contenu exact du paiement d’origine.
                                </p>
                            @endif

                            <div class="mt-auto flex flex-col gap-3 pt-5 sm:flex-row">
                                @if($paid)
                                    <a href="{{ route('resumes.versions.download', [$resume, $version]) }}" class="inline-flex flex-1 justify-center rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-800">
                                        Télécharger cette version
                                    </a>
                                @else
                                    @if($pending)
                                        @php($pendingAttempt = $version->payments->firstWhere('status', 'pending'))
                                        <a href="{{ route('payments.show', $pendingAttempt) }}" class="inline-flex flex-1 justify-center rounded-lg bg-amber-600 px-4 py-3 text-sm font-semibold text-white hover:bg-amber-700">
                                            Reprendre le paiement
                                        </a>
                                    @else
                                        <a href="{{ route('payments.create', ['resume' => $resume, 'version_id' => $version->id]) }}" class="inline-flex flex-1 justify-center rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-800">
                                            Payer 1 000 XOF
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </main>
</x-app-layout>
