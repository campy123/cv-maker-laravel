<x-app-layout>


<x-slot name="header">

    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        Télécharger votre CV
    </h2>

</x-slot>


<div class="min-h-screen bg-gray-100 py-12">

    <div class="max-w-4xl mx-auto px-6">


        {{-- Header --}}

        <div class="text-center mb-10">

            <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-100 text-blue-600 rounded-full mb-4">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-8 h-8"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a2 2 0 011.414.586l4.414 4.414A2 2 0 0119 9v10a2 2 0 01-2 2z"
                    />
                </svg>

            </div>

            <h1 class="text-3xl font-bold text-gray-900">
                Télécharger votre CV
            </h1>

            <p class="mt-3 text-gray-600">
                Votre CV est prêt à être téléchargé au format PDF.
            </p>

        </div>


        {{-- CV Card --}}

        <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">


            {{-- CV information --}}

            <div class="p-8">

                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">


                    <div>

                        <p class="text-sm text-gray-500">
                            Votre CV
                        </p>

                        <h2 class="text-2xl font-bold text-gray-900 mt-1">
                            {{ $resume->title }}
                        </h2>

                        <div class="flex flex-wrap gap-3 mt-4">

                            <span class="px-3 py-1 rounded-full bg-gray-100 text-gray-700 text-sm">
                                {{ strtoupper($resume->language) }}
                            </span>

                            <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-700 text-sm">
                                {{ ucfirst($resume->template) }}
                            </span>

                        </div>

                        <p class="mt-3 text-sm text-gray-600">
                            Version {{ $version->version_number }}
                            @if($version->source === 'legacy_baseline')
                                · version historique de référence
                            @endif
                        </p>

                        <p class="mt-1 text-sm font-medium {{ $paid ? 'text-green-700' : ($pendingPayment ? 'text-amber-700' : 'text-gray-700') }}">
                            {{ $paid ? 'Version payée et téléchargeable' : ($pendingPayment ? 'Paiement en attente' : 'Paiement requis pour cette version') }}
                        </p>

                    </div>


                    <div class="text-right">

                        <p class="text-sm text-gray-500">
                            Prix du téléchargement
                        </p>

                        <p class="text-3xl font-bold text-gray-900">
                            1 000 XOF
                        </p>

                    </div>

                </div>

            </div>


            {{-- Divider --}}

            <div class="border-t"></div>


            {{-- Steps --}}

            <div class="p-8">

                <h3 class="text-lg font-semibold text-gray-900 mb-6">
                    Comment ça fonctionne ?
                </h3>


                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">


                    {{-- Step 1 --}}

                    <div class="flex gap-4">

                        <div class="flex-shrink-0 w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                            1
                        </div>

                        <div>

                            <h4 class="font-semibold text-gray-900">
                                Vérifiez votre CV
                            </h4>

                            <p class="text-sm text-gray-500 mt-1">
                                Consultez l'aperçu final avant le téléchargement.
                            </p>

                        </div>

                    </div>


                    {{-- Step 2 --}}

                    <div class="flex gap-4">

                        <div class="flex-shrink-0 w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                            2
                        </div>

                        <div>

                            <h4 class="font-semibold text-gray-900">
                                Effectuez le paiement
                            </h4>

                            <p class="text-sm text-gray-500 mt-1">
                                Une simulation serveur permet de tester le paiement. Aucun paiement réel n'est effectué.
                            </p>

                        </div>

                    </div>


                    {{-- Step 3 --}}

                    <div class="flex gap-4">

                        <div class="flex-shrink-0 w-10 h-10 rounded-full bg-green-100 text-green-600 flex items-center justify-center font-bold">
                            3
                        </div>

                        <div>

                            <h4 class="font-semibold text-gray-900">
                                Téléchargez le PDF
                            </h4>

                            <p class="text-sm text-gray-500 mt-1">
                                Recevez immédiatement votre CV au format PDF.
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            {{-- Actions --}}

            <div class="bg-gray-50 border-t px-8 py-6">

                <div class="flex flex-col sm:flex-row justify-between items-center gap-4">


                    {{-- Back to preview --}}

                    <a
                        href="{{ url('/resumes/' . $resume->id . '/preview') }}"
                        class="w-full sm:w-auto text-center px-5 py-3 border border-gray-300 rounded-lg text-gray-700 font-medium hover:bg-white transition"
                    >
                        ← Retour à l'aperçu
                    </a>


                    {{-- Continue to payment --}}

                    @if($paid)
                        <a href="{{ route('resumes.versions.download', [$resume, $version]) }}" class="w-full sm:w-auto text-center px-6 py-3 bg-green-700 text-white rounded-lg font-semibold hover:bg-green-800 transition">
                            Télécharger la version {{ $version->version_number }}
                        </a>
                    @endif

                    <a
                        href="{{ $paid ? route('resumes.versions.download', [$resume, $version]) : ($pendingPayment ? route('payments.show', $pendingPayment) : route('payments.create', ['resume' => $resume, 'version_id' => $version->id])) }}"
                        class="{{ $paid ? 'hidden' : '' }} w-full sm:w-auto text-center px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition"
                    >
                        Continuer vers le paiement →
                    </a>

                </div>

            </div>

        </div>


        <div class="mt-5 text-center">
            <a href="{{ route('resumes.versions.index', $resume) }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">
                Consulter l'historique des versions
            </a>
        </div>

        {{-- Security note --}}

        <div class="text-center mt-6">

            <p class="text-xs text-gray-500">
                🔒 Votre paiement est associé uniquement à votre CV.
            </p>

        </div>

    </div>

</div>


</x-app-layout>
