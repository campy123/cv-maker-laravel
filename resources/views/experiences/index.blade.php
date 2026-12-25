<x-app-layout>

    <x-slot name="header">

        <div class="flex items-center justify-between">

            <div>

                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Expérience professionnelle
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $resume->title }}
                </p>

            </div>

            <a
                href="{{ route('dashboard') }}"
                class="text-sm text-gray-600 hover:text-gray-900"
            >
                ← Retour aux CV
            </a>

        </div>

    </x-slot>


    <div class="py-12">

        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))

                <div class="mb-6 p-4 bg-green-100 border border-green-200 text-green-700 rounded-lg">
                    {{ session('success') }}
                </div>

            @endif


            @if ($errors->any())

                <div class="mb-6 p-4 bg-red-100 border border-red-200 text-red-700 rounded-lg">

                    <ul class="list-disc list-inside">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif


            <!-- Expériences existantes -->

            <div class="bg-white shadow-sm sm:rounded-lg mb-8">

                <div class="p-8">

                    <div class="mb-6">

                        <h1 class="text-2xl font-bold text-gray-900">
                            Mes expériences
                        </h1>

                        <p class="mt-2 text-gray-600">
                            Ajoutez vos expériences professionnelles.
                        </p>

                    </div>


                    @if ($experiences->count() > 0)

                        <div class="space-y-5">

                            @foreach ($experiences as $experience)

                                <div class="border border-gray-200 rounded-xl p-6">

                                    <div class="flex justify-between gap-4">

                                        <div>

                                            <h3 class="text-lg font-bold text-gray-900">
                                                {{ $experience->job_title }}
                                            </h3>

                                            <p class="text-blue-600 font-medium">
                                                {{ $experience->company }}
                                            </p>

                                            @if ($experience->location)

                                                <p class="text-sm text-gray-500 mt-1">
                                                    {{ $experience->location }}
                                                </p>

                                            @endif

                                            <p class="text-sm text-gray-500 mt-2">

                                                @if ($experience->start_date)
                                                    {{ $experience->start_date->format('m/Y') }}
                                                @endif

                                                -

                                                @if ($experience->is_current)
                                                    Aujourd'hui
                                                @elseif ($experience->end_date)
                                                    {{ $experience->end_date->format('m/Y') }}
                                                @else
                                                    Non précisé
                                                @endif

                                            </p>

                                        </div>


                                        <form
                                            method="POST"
                                            action="{{ route('resumes.experiences.destroy', [$resume, $experience]) }}"
                                        >

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="text-red-600 hover:text-red-800 text-sm font-medium"
                                                onclick="return confirm('Voulez-vous supprimer cette expérience ?')"
                                            >
                                                Supprimer
                                            </button>

                                        </form>

                                    </div>


                                    @if ($experience->description)

                                        <p class="mt-4 text-gray-600 whitespace-pre-line">
                                            {{ $experience->description }}
                                        </p>

                                    @endif

                                </div>

                            @endforeach

                        </div>

                    @else

                        <div class="text-center py-10">

                            <div class="text-5xl mb-4">
                                💼
                            </div>

                            <h3 class="text-lg font-semibold text-gray-900">
                                Aucune expérience ajoutée
                            </h3>

                            <p class="text-gray-500 mt-2">
                                Ajoutez votre première expérience professionnelle ci-dessous.
                            </p>

                        </div>

                    @endif

                </div>

            </div>


            <!-- Ajouter une expérience -->

            <div class="bg-white shadow-sm sm:rounded-lg">

                <div class="p-8">

                    <h2 class="text-xl font-bold text-gray-900 mb-6">
                        Ajouter une expérience
                    </h2>


                    <form
                        method="POST"
                        action="{{ route('resumes.experiences.store', $resume) }}"
                    >

                        @csrf


                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <!-- Poste -->

                            <div>

                                <label
                                    for="job_title"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Poste
                                </label>

                                <input
                                    type="text"
                                    id="job_title"
                                    name="job_title"
                                    value="{{ old('job_title') }}"
                                    placeholder="Exemple : Data Analyst"
                                    required
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            <!-- Entreprise -->

                            <div>

                                <label
                                    for="company"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Entreprise
                                </label>

                                <input
                                    type="text"
                                    id="company"
                                    name="company"
                                    value="{{ old('company') }}"
                                    placeholder="Exemple : Huawei"
                                    required
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            <!-- Localisation -->

                            <div>

                                <label
                                    for="location"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Localisation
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


                            <!-- Date début -->

                            <div>

                                <label
                                    for="start_date"
                                    class="block text-sm font-medium text-gray-700 mb-2"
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


                            <!-- Date fin -->

                            <div>

                                <label
                                    for="end_date"
                                    class="block text-sm font-medium text-gray-700 mb-2"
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


                        <!-- Poste actuel -->

                        <div class="mt-6">

                            <label class="inline-flex items-center">

                                <input
                                    type="checkbox"
                                    name="is_current"
                                    value="1"
                                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                >

                                <span class="ml-2 text-sm text-gray-700">
                                    J'occupe actuellement ce poste
                                </span>

                            </label>

                        </div>


                        <!-- Description -->

                        <div class="mt-6">

                            <label
                                for="description"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="6"
                                placeholder="Décrivez vos responsabilités, réalisations et résultats..."
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >{{ old('description') }}</textarea>

                        </div>


                        <!-- Bouton -->

                        <div class="mt-8 flex justify-end">

                            <button
                                type="submit"
                                class="px-5 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700"
                            >
                                + Ajouter cette expérience
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>