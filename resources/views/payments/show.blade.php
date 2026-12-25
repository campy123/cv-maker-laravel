<x-app-layout>

    <x-slot name="header">

        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Paiement
        </h2>

    </x-slot>


    <div class="py-12">

        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg">

                <div class="p-8">


                    {{-- Success message --}}
                    @if(session('success'))

                        <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-green-700">

                            {{ session('success') }}

                        </div>

                    @endif


                    {{-- Header --}}
                    <div class="text-center mb-8">

                        <div class="mx-auto flex items-center justify-center
                                    w-16 h-16 rounded-full bg-yellow-100">

                            <svg
                                class="w-8 h-8 text-yellow-600"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>

                        </div>

                        <h1 class="mt-4 text-2xl font-bold text-gray-900">
                            Paiement en attente
                        </h1>

                        <p class="mt-2 text-gray-500">
                            Votre demande de paiement a bien été enregistrée.
                        </p>

                    </div>


                    {{-- Payment information --}}
                    <div class="border rounded-xl overflow-hidden mb-8">

                        <div class="bg-gray-50 px-6 py-4 border-b">

                            <h2 class="font-semibold text-gray-900">
                                Informations du paiement
                            </h2>

                        </div>


                        <div class="p-6 space-y-4">


                            {{-- CV --}}
                            <div class="flex justify-between gap-4">

                                <span class="text-sm text-gray-500">
                                    CV
                                </span>

                                <span class="text-sm font-medium text-gray-900">
                                    {{ $payment->resume->title }}
                                </span>

                            </div>

                            {{-- Version --}}
                            <div class="flex justify-between gap-4">
                                <span class="text-sm text-gray-500">Version du CV</span>
                                <span class="text-sm font-medium text-gray-900">
                                    Version {{ $payment->resumeVersion->version_number }}
                                </span>
                            </div>


                            {{-- Amount --}}
                            <div class="flex justify-between gap-4">

                                <span class="text-sm text-gray-500">
                                    Montant
                                </span>

                                <span class="text-sm font-semibold text-gray-900">
                                    {{ number_format($payment->amount, 0, ',', ' ') }}
                                    {{ $payment->currency }}
                                </span>

                            </div>


                            {{-- Provider --}}
                            <div class="flex justify-between gap-4">

                                <span class="text-sm text-gray-500">
                                    Moyen de paiement
                                </span>

                                <span class="text-sm font-medium text-gray-900">

                                    @if($payment->provider === 'wave')

                                        Wave

                                    @elseif($payment->provider === 'orange_money')

                                        Orange Money

                                    @else

                                        {{ $payment->provider }}

                                    @endif

                                </span>

                            </div>


                            {{-- Status --}}
                            <div class="flex justify-between items-center gap-4">

                                <span class="text-sm text-gray-500">
                                    Statut
                                </span>


                                @if($payment->status === 'pending')

                                    <span class="inline-flex items-center px-3 py-1
                                                 rounded-full text-xs font-medium
                                                 bg-yellow-100 text-yellow-800">

                                        En attente

                                    </span>

                                @elseif($payment->status === 'paid')

                                    <span class="inline-flex items-center px-3 py-1
                                                 rounded-full text-xs font-medium
                                                 bg-green-100 text-green-800">

                                        Payé

                                    </span>

                                @elseif($payment->status === 'failed')

                                    <span class="inline-flex items-center px-3 py-1
                                                 rounded-full text-xs font-medium
                                                 bg-red-100 text-red-800">

                                        Échec

                                    </span>

                                @elseif($payment->status === 'cancelled')

                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        Annulé
                                    </span>

                                @endif

                            </div>


                            {{-- Payment ID --}}
                            <div class="flex justify-between gap-4">

                                <span class="text-sm text-gray-500">
                                    Référence interne
                                </span>

                                <span class="text-sm font-mono text-gray-700">
                                    #{{ $payment->id }}
                                </span>

                            </div>


                        </div>

                    </div>


                    {{-- Pending --}}
                    @if($payment->status === 'pending')

                        <div class="rounded-xl bg-blue-50 border border-blue-200 p-6 mb-6">

                            <h3 class="font-semibold text-blue-900">
                                Prochaine étape
                            </h3>

                            <p class="text-sm text-blue-800 mt-2 leading-6">

                                Cette tentative est simulée côté serveur. Choisissez un résultat de test ci-dessous.

                            </p>

                        </div>


                        {{-- Temporary test button --}}
                        @if(app()->environment(['local', 'testing']))
                            <div class="border-t pt-6">

                            <p class="text-xs text-gray-500 mb-3 text-center">
                                Mode développement — test uniquement
                            </p>

                            <form method="POST" action="{{ route('payments.test-paid', $payment) }}" class="grid gap-3">
                                @csrf
                                <button name="scenario" value="succeeded" type="submit" class="w-full px-6 py-3 bg-green-600 text-white rounded-lg font-semibold hover:bg-green-700 transition">
                                    Simuler une réussite
                                </button>
                                <button name="scenario" value="failed" type="submit" class="w-full px-6 py-3 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700 transition">
                                    Simuler un échec
                                </button>
                                <button name="scenario" value="cancelled" type="submit" class="w-full px-6 py-3 bg-gray-600 text-white rounded-lg font-semibold hover:bg-gray-700 transition">
                                    Simuler une annulation
                                </button>
                                <button name="scenario" value="pending" type="submit" class="w-full px-6 py-3 bg-yellow-600 text-white rounded-lg font-semibold hover:bg-yellow-700 transition">
                                    Laisser en attente
                                </button>
                            </form>

                            </div>
                        @endif

                    @endif


                    {{-- Paid --}}
                    @if($payment->status === 'paid')

                        <div class="rounded-xl bg-green-50 border border-green-200 p-6 mb-6">

                            <h3 class="font-semibold text-green-900">
                                Paiement confirmé
                            </h3>

                            <p class="text-sm text-green-800 mt-2">
                                Votre paiement a été confirmé.
                                Vous pouvez maintenant télécharger votre CV.
                            </p>

                        </div>

                            <a
                                href="{{ route('resumes.versions.download', [$payment->resume, $payment->resumeVersion]) }}"
                                class="block w-full text-center px-6 py-3
                                    bg-blue-600 text-white rounded-lg
                                    font-semibold hover:bg-blue-700 transition"
                            >
                                Télécharger mon CV
                            </a>

                    @endif


                    {{-- Failed --}}
                    @if($payment->status === 'failed')

                        <div class="rounded-xl bg-red-50 border border-red-200 p-6 mb-6">

                            <h3 class="font-semibold text-red-900">
                                Paiement échoué
                            </h3>

                            <p class="text-sm text-red-800 mt-2">
                                Le paiement n'a pas pu être confirmé.
                                Vous pouvez réessayer.
                            </p>

                        </div>


                        <a
                            href="{{ route('payments.create', ['resume' => $payment->resume, 'version_id' => $payment->resume_version_id]) }}"
                            class="block w-full text-center px-6 py-3
                                   bg-blue-600 text-white rounded-lg
                                   font-semibold hover:bg-blue-700 transition"
                        >
                            Réessayer le paiement
                        </a>

                    @endif

                    @if($payment->status === 'cancelled')
                        <div class="rounded-xl bg-gray-50 border border-gray-200 p-6 mb-6">
                            <h3 class="font-semibold text-gray-900">Paiement annulé</h3>
                            <p class="mt-2 text-sm text-gray-700">Aucun téléchargement n'a été débloqué. Vous pouvez relancer une tentative pour cette même version.</p>
                        </div>
                        <a href="{{ route('payments.create', ['resume' => $payment->resume, 'version_id' => $payment->resume_version_id]) }}" class="block w-full rounded-lg bg-blue-700 px-6 py-3 text-center font-semibold text-white hover:bg-blue-800">
                            Réessayer pour la version {{ $payment->resumeVersion->version_number }}
                        </a>
                    @endif


                    {{-- Back --}}
                    <div class="mt-6 text-center">

                        <a
                            href="{{ route('resumes.builder', $payment->resume) }}"
                            class="text-sm text-gray-500 hover:text-gray-800"
                        >
                            ← Retour au CV Builder
                        </a>

                    </div>


                </div>

            </div>

        </div>

    </div>

</x-app-layout>
