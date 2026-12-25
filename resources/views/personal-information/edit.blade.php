<x-app-layout>

    <x-slot name="header">

        <div class="flex items-center justify-between">

            <div>

                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Informations personnelles
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $resume->title }}
                </p>

            </div>

            <a
                href="{{ route('resumes.builder', $resume) }}"
                class="text-sm text-gray-600 hover:text-gray-900"
            >
                ← Retour au Builder
            </a>

        </div>

    </x-slot>


    <div class="py-12">

        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            {{-- Success message --}}
            @if (session('success'))

                <div class="mb-6 rounded-lg bg-green-100 border border-green-200 px-4 py-3 text-green-700">

                    {{ session('success') }}

                </div>

            @endif


            {{-- Validation errors --}}
            @if ($errors->any())

                <div class="mb-6 rounded-lg bg-red-100 border border-red-200 px-4 py-3 text-red-700">

                    <p class="font-semibold mb-2">
                        Veuillez corriger les erreurs suivantes :
                    </p>

                    <ul class="list-disc list-inside text-sm">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif


            <div class="bg-white shadow-sm sm:rounded-lg">

                <div class="p-8">

                    {{-- Page title --}}
                    <div class="mb-8">

                        <h1 class="text-2xl font-bold text-gray-900">
                            Informations personnelles
                        </h1>

                        <p class="mt-2 text-gray-600">
                            Ces informations seront utilisées automatiquement
                            dans les différents modèles de votre CV.
                        </p>

                    </div>


                    {{-- Form --}}
                    <form
                        method="POST"
                        action="{{ route('resumes.builder.personal.update', $resume) }}"
                    >

                        @csrf
                        @method('PUT')


                        {{-- Prénom / Nom --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                            <div>

                                <label
                                    for="first_name"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Prénom
                                </label>

                                <input
                                    type="text"
                                    id="first_name"
                                    name="first_name"
                                    value="{{ old('first_name', $personalInformation?->first_name) }}"
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                                @error('first_name')
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            <div>

                                <label
                                    for="last_name"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Nom
                                </label>

                                <input
                                    type="text"
                                    id="last_name"
                                    name="last_name"
                                    value="{{ old('last_name', $personalInformation?->last_name) }}"
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                                @error('last_name')
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>

                        </div>


                        {{-- Titre professionnel --}}
                        <div class="mb-6">

                            <label
                                for="professional_title"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Titre professionnel
                            </label>

                            <input
                                type="text"
                                id="professional_title"
                                name="professional_title"
                                placeholder="Exemple : Data Analyst | IT Engineer"
                                value="{{ old('professional_title', $personalInformation?->professional_title) }}"
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >

                            @error('professional_title')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Email / Téléphone --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                            <div>

                                <label
                                    for="email"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Email
                                </label>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email', $personalInformation?->email) }}"
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                                @error('email')
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            <div>

                                <label
                                    for="phone"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Téléphone
                                </label>

                                <input
                                    type="text"
                                    id="phone"
                                    name="phone"
                                    value="{{ old('phone', $personalInformation?->phone) }}"
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                                @error('phone')
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>

                        </div>


                        {{-- Adresse --}}
                        <div class="mb-6">

                            <label
                                for="address"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Adresse
                            </label>

                            <input
                                type="text"
                                id="address"
                                name="address"
                                value="{{ old('address', $personalInformation?->address) }}"
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >

                            @error('address')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Ville / Pays --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                            <div>

                                <label
                                    for="city"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Ville
                                </label>

                                <input
                                    type="text"
                                    id="city"
                                    name="city"
                                    value="{{ old('city', $personalInformation?->city) }}"
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                                @error('city')
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            <div>

                                <label
                                    for="country"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Pays
                                </label>

                                <input
                                    type="text"
                                    id="country"
                                    name="country"
                                    value="{{ old('country', $personalInformation?->country) }}"
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                                @error('country')
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>

                        </div>


                        {{-- LinkedIn --}}
                        <div class="mb-6">

                            <label
                                for="linkedin"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                LinkedIn
                            </label>

                            <input
                                type="url"
                                id="linkedin"
                                name="linkedin"
                                placeholder="https://www.linkedin.com/in/..."
                                value="{{ old('linkedin', $personalInformation?->linkedin) }}"
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >

                            @error('linkedin')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Website --}}
                        <div class="mb-6">

                            <label
                                for="website"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Site web
                            </label>

                            <input
                                type="url"
                                id="website"
                                name="website"
                                placeholder="https://example.com"
                                value="{{ old('website', $personalInformation?->website) }}"
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >

                            @error('website')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Résumé professionnel --}}
                        <div class="mb-8">

                            <label
                                for="summary"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Résumé professionnel
                            </label>

                            <textarea
                                id="summary"
                                name="summary"
                                rows="6"
                                maxlength="3000"
                                placeholder="Présentez brièvement votre profil professionnel..."
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >{{ old('summary', $personalInformation?->summary) }}</textarea>

                            <p class="mt-2 text-sm text-gray-500">
                                Maximum 3000 caractères.
                            </p>

                            @error('summary')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Boutons --}}
                        <div class="flex justify-end gap-4">

                            <a
                                href="{{ route('resumes.builder', $resume) }}"
                                class="px-5 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50"
                            >
                                Annuler
                            </a>

                            <button
                                type="submit"
                                class="px-5 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700"
                            >
                                Enregistrer
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>