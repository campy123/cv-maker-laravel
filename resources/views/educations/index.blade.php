<x-app-layout>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Formation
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

            {{-- Formations existantes --}}
            <div class="bg-white shadow-sm rounded-xl p-6 mb-8">

                <h3 class="text-lg font-semibold text-gray-800 mb-6">
                    Mes formations
                </h3>

                @if ($educations->count() > 0)

                    <div class="space-y-6">

                        @foreach ($educations as $education)

                            <div class="border border-gray-200 rounded-lg p-5">

                                <div class="flex items-start justify-between gap-4">

                                    <div class="flex-1">

                                        <h4 class="text-lg font-semibold text-gray-900">
                                            {{ $education->degree }}
                                        </h4>

                                        <p class="text-blue-600 font-medium mt-1">
                                            {{ $education->institution }}
                                        </p>

                                        @if ($education->location)
                                            <p class="text-sm text-gray-500 mt-1">
                                                📍 {{ $education->location }}
                                            </p>
                                        @endif

                                        <p class="text-sm text-gray-500 mt-2">

                                            @if ($education->start_date)
                                                {{ $education->start_date->format('m/Y') }}
                                            @endif

                                            -

                                            @if ($education->is_current)
                                                Aujourd'hui
                                            @elseif ($education->end_date)
                                                {{ $education->end_date->format('m/Y') }}
                                            @else
                                                Présent
                                            @endif

                                        </p>

                                        @if ($education->description)
                                            <p class="text-gray-700 mt-3 whitespace-pre-line">
                                                {{ $education->description }}
                                            </p>
                                        @endif

                                    </div>

                                    {{-- Suppression --}}
                                    <form
                                        method="POST"
                                        action="{{ route('resumes.educations.destroy', [$resume, $education]) }}"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cette formation ?');"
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
                        <p>Aucune formation ajoutée pour le moment.</p>
                    </div>

                @endif

            </div>


            {{-- Ajouter une formation --}}
            <div class="bg-white shadow-sm rounded-xl p-6">

                <h3 class="text-lg font-semibold text-gray-800 mb-6">
                    Ajouter une formation
                </h3>

                <form
                    method="POST"
                    action="{{ route('resumes.educations.store', $resume) }}"
                    class="space-y-6"
                >

                    @csrf

                    {{-- Diplôme --}}
                    <div>
                        <label
                            for="degree"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Diplôme / Formation
                        </label>

                        <input
                            type="text"
                            id="degree"
                            name="degree"
                            value="{{ old('degree') }}"
                            placeholder="Exemple : Master en Informatique"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    {{-- Établissement --}}
                    <div>
                        <label
                            for="institution"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Établissement
                        </label>

                        <input
                            type="text"
                            id="institution"
                            name="institution"
                            value="{{ old('institution') }}"
                            placeholder="Exemple : ENI-ABT"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    {{-- Localisation --}}
                    <div>
                        <label
                            for="location"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Ville / Pays
                        </label>

                        <input
                            type="text"
                            id="location"
                            name="location"
                            value="{{ old('location') }}"
                            placeholder="Exemple : Bamako, Mali"
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    {{-- Dates --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <div>
                            <label
                                for="start_date"
                                class="block text-sm font-medium text-gray-700 mb-1"
                            >
                                Date de début
                            </label>

                            <input
                                type="date"
                                id="start_date"
                                name="start_date"
                                value="{{ old('start_date') }}"
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>

                        <div>
                            <label
                                for="end_date"
                                class="block text-sm font-medium text-gray-700 mb-1"
                            >
                                Date de fin
                            </label>

                            <input
                                type="date"
                                id="end_date"
                                name="end_date"
                                value="{{ old('end_date') }}"
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>

                    </div>

                    {{-- Formation actuelle --}}
                    <div class="flex items-center">

                        <input
                            type="checkbox"
                            id="is_current"
                            name="is_current"
                            value="1"
                            {{ old('is_current') ? 'checked' : '' }}
                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        >

                        <label
                            for="is_current"
                            class="ml-2 text-sm text-gray-700"
                        >
                            Je suis actuellement cette formation
                        </label>

                    </div>

                    {{-- Description --}}
                    <div>
                        <label
                            for="description"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="5"
                            placeholder="Décrivez votre formation, spécialisation, projets importants, etc."
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('description') }}</textarea>
                    </div>

                    {{-- Bouton --}}
                    <div class="flex justify-end">

                        <button
                            type="submit"
                            class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            + Ajouter la formation
                        </button>

                    </div>

                </form>

            </div>

        </div>
    </div>

</x-app-layout>