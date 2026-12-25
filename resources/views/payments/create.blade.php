<x-app-layout>

    <x-slot name="header">

        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Paiement du téléchargement
        </h2>

    </x-slot>


    <div class="py-12">

        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg">

                <div class="p-8">

                    {{-- Header --}}
                    <div class="text-center mb-8">

                        <div class="mx-auto flex items-center justify-center
                                    w-16 h-16 rounded-full bg-blue-100">

                            <svg
                                class="w-8 h-8 text-blue-600"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 15v2m0-6V9m0-6a9 9 0 100 18 9 9 0 000-18z"
                                />
                            </svg>

                        </div>

                        <h1 class="mt-4 text-2xl font-bold text-gray-900">
                            Téléchargez votre CV
                        </h1>

                        <p class="mt-2 text-gray-500">
                            Effectuez le paiement pour télécharger votre CV au format PDF.
                        </p>

                    </div>


                    {{-- CV information --}}
                    <div class="bg-gray-50 rounded-xl border p-6 mb-8">

                        <p class="text-sm text-gray-500">
                            CV sélectionné
                        </p>

                        <h2 class="text-lg font-semibold text-gray-900 mt-1">
                            {{ $resume->title }}
                        </h2>

                        <div class="mt-4 flex flex-wrap gap-3 text-sm">

                            <span class="px-3 py-1 bg-white border rounded-full">
                                {{ strtoupper($resume->language) }}
                            </span>

                            <span class="px-3 py-1 bg-white border rounded-full">
                                {{ $template === 'executive'
                                    ? 'Executive (rendu compatible Professional)'
                                    : ucfirst($template) }}
                            </span>

                        </div>

                    </div>


                    {{-- Price --}}
                    <div class="text-center mb-8">

                        <p class="text-sm text-gray-500">
                            Prix du téléchargement
                        </p>

                        <div class="mt-2">

                            <span class="text-4xl font-bold text-gray-900">
                                {{ number_format($amount, 0, ',', ' ') }}
                            </span>

                            <span class="text-lg text-gray-500">
                                FCFA
                            </span>

                        </div>

                    </div>


                    {{-- Success message --}}
                    @if(session('success'))

                        <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-green-700">

                            {{ session('success') }}

                        </div>

                    @endif


                    {{-- Errors --}}
                    @if($errors->any())

                        <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-red-700">

                            <ul class="list-disc ml-5 text-sm">

                                @foreach($errors->all() as $error)

                                    <li>{{ $error }}</li>

                                @endforeach

                            </ul>

                        </div>

                    @endif


                    {{-- Payment form --}}
                    <form
                        method="POST"
                        action="{{ route('payments.store', $resume) }}"
                    >

                        @csrf

                        <input type="hidden" name="version_id" value="{{ $version->id }}">

                        <p class="mb-6 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                            Paiement de test uniquement. Aucun paiement Wave ou Orange Money réel ne sera effectué.
                            Version {{ $version->version_number }}.
                        </p>


                        <div class="mb-6">

                            <label class="block text-sm font-medium text-gray-700 mb-3">
                                Simulation
                            </label>


                            <div class="hidden grid grid-cols-1 md:grid-cols-2 gap-4" aria-hidden="true">


                                {{-- Wave --}}
                                <label class="cursor-pointer">

                                    <input
                                        type="radio"
                                        name="provider"
                                        value="wave"
                                        class="peer sr-only"
                                        disabled
                                    >

                                    <div class="border-2 border-gray-200 rounded-xl p-5
                                                peer-checked:border-blue-600
                                                peer-checked:bg-blue-50
                                                hover:border-blue-300 transition">

                                        <div class="flex items-center gap-4">

                                            <div class="w-12 h-12 rounded-lg
                                                        bg-blue-100 flex items-center
                                                        justify-center">

                                                <span class="font-bold text-blue-600">
                                                    W
                                                </span>

                                            </div>

                                            <div>

                                                <h3 class="font-semibold text-gray-900">
                                                    Wave
                                                </h3>

                                                <p class="text-sm text-gray-500">
                                                    Paiement mobile
                                                </p>

                                            </div>

                                        </div>

                                    </div>

                                </label>


                                {{-- Orange Money --}}
                                <label class="cursor-pointer">

                                    <input
                                        type="radio"
                                        name="provider"
                                        value="orange_money"
                                        class="peer sr-only"
                                        disabled
                                    >

                                    <div class="border-2 border-gray-200 rounded-xl p-5
                                                peer-checked:border-orange-500
                                                peer-checked:bg-orange-50
                                                hover:border-orange-300 transition">

                                        <div class="flex items-center gap-4">

                                            <div class="w-12 h-12 rounded-lg
                                                        bg-orange-100 flex items-center
                                                        justify-center">

                                                <span class="font-bold text-orange-600">
                                                    OM
                                                </span>

                                            </div>

                                            <div>

                                                <h3 class="font-semibold text-gray-900">
                                                    Orange Money
                                                </h3>

                                                <p class="text-sm text-gray-500">
                                                    Paiement mobile
                                                </p>

                                            </div>

                                        </div>

                                    </div>

                                </label>


                            </div>

                        </div>


                        {{-- Submit --}}
                        <button
                            type="submit"
                            class="w-full px-6 py-3 bg-blue-600
                                   text-white rounded-lg font-semibold
                                   hover:bg-blue-700 transition"
                        >

                            Continuer vers le paiement

                        </button>

                    </form>


                    {{-- Security information --}}
                    <div class="mt-6 text-center">

                        <p class="text-xs text-gray-500">
                            🔒 Votre paiement sera traité de manière sécurisée.
                        </p>

                    </div>


                    {{-- Back --}}
                    <div class="mt-6 text-center">

                        <a
                            href="{{ route('resumes.builder', $resume) }}"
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
