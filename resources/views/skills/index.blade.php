<x-app-layout>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Compétences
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

            {{-- Compétences existantes --}}
            <div class="bg-white shadow-sm rounded-xl p-6 mb-8">

                <h3 class="text-lg font-semibold text-gray-800 mb-6">
                    Mes compétences
                </h3>

                @if ($skills->count() > 0)

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        @foreach ($skills as $skill)

                            <div class="border border-gray-200 rounded-lg p-5">

                                <div class="flex items-start justify-between gap-4">

                                    <div class="flex-1">

                                        <h4 class="text-lg font-semibold text-gray-900">
                                            {{ $skill->name }}
                                        </h4>

                                        @if ($skill->category)
                                            <p class="text-sm text-gray-500 mt-1">
                                                {{ $skill->category }}
                                            </p>
                                        @endif

                                        @if ($skill->level)
                                            <span class="inline-block mt-3 px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium">
                                                {{ $skill->level }}
                                            </span>
                                        @endif

                                    </div>

                                    {{-- Suppression --}}
                                    <form
                                        method="POST"
                                        action="{{ route('resumes.skills.destroy', [$resume, $skill]) }}"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cette compétence ?');"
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
                        <p>Aucune compétence ajoutée pour le moment.</p>
                    </div>

                @endif

            </div>


            {{-- Ajouter une compétence --}}
            <div class="bg-white shadow-sm rounded-xl p-6">

                <h3 class="text-lg font-semibold text-gray-800 mb-6">
                    Ajouter une compétence
                </h3>

                <form
                    method="POST"
                    action="{{ route('resumes.skills.store', $resume) }}"
                    class="space-y-6"
                >

                    @csrf

                    {{-- Nom --}}
                    <div>
                        <label
                            for="name"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Compétence
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Exemple : Laravel"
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
                            <option value="">Sélectionner un niveau</option>
                            <option value="Débutant" {{ old('level') === 'Débutant' ? 'selected' : '' }}>
                                Débutant
                            </option>
                            <option value="Intermédiaire" {{ old('level') === 'Intermédiaire' ? 'selected' : '' }}>
                                Intermédiaire
                            </option>
                            <option value="Avancé" {{ old('level') === 'Avancé' ? 'selected' : '' }}>
                                Avancé
                            </option>
                            <option value="Expert" {{ old('level') === 'Expert' ? 'selected' : '' }}>
                                Expert
                            </option>
                        </select>
                    </div>

                    {{-- Catégorie --}}
                    <div>
                        <label
                            for="category"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Catégorie
                        </label>

                        <input
                            type="text"
                            id="category"
                            name="category"
                            value="{{ old('category') }}"
                            placeholder="Exemple : Développement Web"
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    {{-- Bouton --}}
                    <div class="flex justify-end">

                        <button
                            type="submit"
                            class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            + Ajouter la compétence
                        </button>

                    </div>

                </form>

            </div>

        </div>
    </div>

</x-app-layout>