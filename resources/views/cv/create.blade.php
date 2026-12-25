<x-app-layout>

    <x-slot name="header">

        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Créer un CV
        </h2>

    </x-slot>


    <div class="py-12">

        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg">

                <div class="p-8">

                    <div class="mb-8">

                        <h1 class="text-3xl font-bold text-gray-900">
                            Créer un nouveau CV
                        </h1>

                        <p class="mt-2 text-gray-600">
                            Commencez par choisir les informations principales de votre CV.
                        </p>

                    </div>


                    <form
                        method="POST"
                        action="{{ route('resumes.store') }}"
                    >

                        @csrf


                        <!-- Nom du CV -->

                        <div class="mb-6">

                            <label
                                for="title"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Nom du CV
                            </label>

                            <input
                                type="text"
                                id="title"
                                name="title"
                                value="{{ old('title') }}"
                                placeholder="Exemple : CV Data Analyst"
                                required
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >

                            @error('title')

                                <p class="mt-2 text-sm text-red-600">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>


                        <!-- Langue -->

                        <div class="mb-6">

                            <label
                                for="language"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Langue du CV
                            </label>

                            <select
                                id="language"
                                name="language"
                                required
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >

                                <option value="fr">
                                    Français
                                </option>

                                <option value="en">
                                    English
                                </option>

                            </select>

                        </div>


                        <!-- Template -->

                        <div class="mb-8">

                            <label
                                for="template"
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Modèle du CV
                            </label>

                            <select
                                id="template"
                                name="template"
                                required
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            >

                                @foreach ($templates as $template)
                                    <option value="{{ $template }}">
                                        {{ match ($template) {
                                            'modern' => 'Moderne',
                                            'professional' => 'Professionnel',
                                            'ats' => 'ATS Friendly',
                                            'executive' => 'Executive (rendu compatible Professional)',
                                        } }}
                                    </option>
                                @endforeach

                            </select>

                            <p class="mt-2 text-sm text-gray-500">
                                Executive est conservé comme choix historique et sera rendu avec le modèle Professionnel.
                            </p>

                        </div>


                        <!-- Buttons -->

                        <div class="flex justify-end gap-4">

                            <a
                                href="{{ route('dashboard') }}"
                                class="px-5 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50"
                            >
                                Annuler
                            </a>

                            <button
                                type="submit"
                                class="px-5 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700"
                            >
                                Créer mon CV
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>
