<x-app-layout>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Langues
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    CV : {{ $resume->title }}
                </p>
            </div>

            <a
                href="{{ route('dashboard') }}"
                class="text-sm text-blue-600 hover:text-blue-800"
            >
                ← Retour au dashboard
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            {{-- Message de succès --}}
            @if (session('success'))
                <div class="mb-6 rounded-lg bg-green-100 border border-green-300 px-4 py-3 text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Erreurs --}}
            @if ($errors->any())
                <div class="mb-6 rounded-lg bg-red-100 border border-red-300 px-4 py-3 text-red-800">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Langues existantes --}}
            <div class="bg-white shadow-sm rounded-xl p-6 mb-8">

                <h3 class="text-lg font-semibold text-gray-800 mb-6">
                    Mes langues
                </h3>

                @if ($languages->count() > 0)

                    <div class="space-y-4">

                        @foreach ($languages as $language)

                            <div class="border border-gray-200 rounded-lg p-5">

                                <div class="flex items-center justify-between gap-4">

                                    <div>

                                        <h4 class="text-lg font-semibold text-gray-900">
                                            {{ $language->name }}
                                        </h4>

                                        @if ($language->level)
                                            <p class="text-sm text-gray-500 mt-1">
                                                Niveau : {{ $language->level }}
                                            </p>
                                        @endif

                                    </div>

                                    {{-- Suppression --}}
                                    <form
                                        method="POST"
                                        action="{{ route('resumes.languages.destroy', [$resume, $language]) }}"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cette langue ?');"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="text-red-600 hover:text-red-800 text-sm font-medium"
                                        >
                                            Supprimer
                                        </button>
                                    </form>

                                </div>

                            </div>

                        @endforeach

                    </div>

                @else

                    <div class="text-center py-8 text-gray-500">
                        <p>Aucune langue ajoutée pour le moment.</p>
                    </div>

                @endif

            </div>


            {{-- Ajouter une langue --}}
            <div class="bg-white shadow-sm rounded-xl p-6">

                <h3 class="text-lg font-semibold text-gray-800 mb-6">
                    Ajouter une langue
                </h3>

                <form
                    method="POST"
                    action="{{ route('resumes.languages.store', $resume) }}"
                    class="space-y-6"
                >

                    @csrf

                    {{-- Langue --}}
                    <div>
                        <label
                            for="name"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Langue
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Exemple : Français"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    {{-- Niveau --}}
                    <div>
                        <label
                            for="level"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Niveau
                        </label>

                        <select
                            id="level"
                            name="level"
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">
                                Sélectionner un niveau
                            </option>

                            <option value="A1" {{ old('level') === 'A1' ? 'selected' : '' }}>
                                A1 — Débutant
                            </option>

                            <option value="A2" {{ old('level') === 'A2' ? 'selected' : '' }}>
                                A2 — Élémentaire
                            </option>

                            <option value="B1" {{ old('level') === 'B1' ? 'selected' : '' }}>
                                B1 — Intermédiaire
                            </option>

                            <option value="B2" {{ old('level') === 'B2' ? 'selected' : '' }}>
                                B2 — Intermédiaire avancé
                            </option>

                            <option value="C1" {{ old('level') === 'C1' ? 'selected' : '' }}>
                                C1 — Avancé
                            </option>

                            <option value="C2" {{ old('level') === 'C2' ? 'selected' : '' }}>
                                C2 — Maîtrise
                            </option>

                            <option value="Langue maternelle" {{ old('level') === 'Langue maternelle' ? 'selected' : '' }}>
                                Langue maternelle
                            </option>

                        </select>
                    </div>

                    {{-- Bouton --}}
                    <div class="flex justify-end">

                        <button
                            type="submit"
                            class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            + Ajouter la langue
                        </button>

                    </div>

                </form>

            </div>

        </div>
    </div>

</x-app-layout>