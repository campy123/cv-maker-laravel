{{-- Utilise le layout principal de l'application --}}
<x-app-layout>

    {{-- En-tête de la page --}}
    <x-slot name="header">

        {{-- Conteneur de l'en-tête --}}
        <div class="flex items-center justify-between">

            {{-- Titre de la page --}}
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Custom Sections
            </h2>

            {{-- Retour vers le Builder principal --}}
            <a
                href="{{ route('resumes.builder', $resume) }}"
                class="text-sm text-indigo-600 hover:text-indigo-800"
            >
                ← Back to CV Builder
            </a>

        </div>

    </x-slot>


    {{-- Contenu principal --}}
    <div class="py-8">

        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Message de succès --}}
            @if (session('success'))

                <div class="mb-6 rounded-lg bg-green-100 p-4 text-green-800">
                    {{ session('success') }}
                </div>

            @endif


            {{-- Formulaire pour créer une nouvelle section --}}
            <div class="bg-white shadow-sm rounded-xl p-6 mb-8">

                {{-- Titre du bloc --}}
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    Add a custom section
                </h3>

                {{-- 
                    Le formulaire envoie les données vers
                    CustomSectionController@storeSection
                --}}
                <form
                    method="POST"
                    action="{{ route('resumes.custom-sections.store', $resume) }}"
                    class="flex flex-col sm:flex-row gap-3"
                >

                    {{-- Protection CSRF obligatoire pour Laravel --}}
                    @csrf

                    {{-- Nom de la nouvelle section --}}
                    <input
                        type="text"
                        name="title"
                        placeholder="Example: Hobbies, Certifications, References..."
                        value="{{ old('title') }}"
                        required
                        class="flex-1 rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >

                    {{-- Bouton de création --}}
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-lg bg-indigo-600 text-white font-medium hover:bg-indigo-700"
                    >
                        + Add Section
                    </button>

                </form>


                {{-- Affiche les erreurs de validation --}}
                @error('title')

                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>

                @enderror

            </div>


            {{-- Liste des sections existantes --}}
            <div class="space-y-6">

                @forelse ($sections as $section)

                    {{-- Une section personnalisée --}}
                    <div class="bg-white shadow-sm rounded-xl p-6">

                        {{-- En-tête de la section --}}
                        <div class="flex items-center justify-between mb-5">

                            {{-- Nom de la section --}}
                            <h3 class="text-xl font-semibold text-gray-900">
                                {{ $section->title }}
                            </h3>


                            {{-- Formulaire de suppression --}}
                            <form
                                method="POST"
                                action="{{ route(
                                    'resumes.custom-sections.destroy',
                                    [$resume, $section]
                                ) }}"
                            >

                                {{-- Protection CSRF --}}
                                @csrf

                                {{-- Méthode HTTP DELETE --}}
                                @method('DELETE')

                                {{-- Bouton supprimer --}}
                                <button
                                    type="submit"
                                    onclick="return confirm('Delete this section?')"
                                    class="text-sm text-red-600 hover:text-red-800"
                                >
                                    Delete
                                </button>

                            </form>

                        </div>


                        {{-- Liste des éléments de cette section --}}
                        <div class="space-y-3 mb-6">

                            @forelse ($section->items as $item)

                                {{-- Un élément --}}
                                <div class="border rounded-lg p-4">

                                    {{-- Titre de l'élément --}}
                                    <div class="flex items-start justify-between">

                                        <div>

                                            <h4 class="font-medium text-gray-900">
                                                {{ $item->title }}
                                            </h4>

                                            {{-- Description facultative --}}
                                            @if ($item->content)
                                                <p class="text-gray-600 mt-1">
                                                    {{ $item->content }}
                                                </p>
                                            @endif

                                        </div>


                                        {{-- Suppression de l'élément --}}
                                        <form
                                            method="POST"
                                            action="{{ route(
                                                'resumes.custom-sections.items.destroy',
                                                [$resume, $section, $item]
                                            ) }}"
                                        >

                                            {{-- Protection CSRF --}}
                                            @csrf

                                            {{-- Méthode DELETE --}}
                                            @method('DELETE')

                                            {{-- Bouton supprimer --}}
                                            <button
                                                type="submit"
                                                onclick="return confirm('Delete this item?')"
                                                class="text-sm text-red-600 hover:text-red-800"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            @empty

                                {{-- Message lorsqu'il n'y a aucun élément --}}
                                <p class="text-sm text-gray-500">
                                    No items added to this section yet.
                                </p>

                            @endforelse

                        </div>


                        {{-- Formulaire pour ajouter un élément --}}
                        <div class="border-t pt-5">

                            <h4 class="font-medium text-gray-900 mb-3">
                                Add an item
                            </h4>

                            <form
                                method="POST"
                                action="{{ route(
                                    'resumes.custom-sections.items.store',
                                    [$resume, $section]
                                ) }}"
                                class="space-y-3"
                            >

                                {{-- Protection CSRF --}}
                                @csrf

                                {{-- Titre de l'élément --}}
                                <input
                                    type="text"
                                    name="title"
                                    placeholder="Title"
                                    required
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                {{-- Description --}}
                                
                                <textarea
                                    name="content"
                                    placeholder="Description / Content (optional)"
                                    rows="3"
                                    class="w-full border-gray-300 rounded-lg mb-3"
                                ></textarea>

                                {{-- Bouton ajouter --}}
                                <button
                                    type="submit"
                                    class="px-4 py-2 rounded-lg bg-gray-900 text-white text-sm font-medium hover:bg-gray-800"
                                >
                                    + Add Item
                                </button>

                            </form>

                        </div>

                    </div>

                @empty

                    {{-- Message lorsqu'aucune section n'existe --}}
                    <div class="bg-white rounded-xl shadow-sm p-10 text-center">

                        <div class="text-4xl mb-3">
                            📄
                        </div>

                        <h3 class="text-lg font-semibold text-gray-900">
                            No custom sections yet
                        </h3>

                        <p class="mt-2 text-sm text-gray-500">
                            Create a section such as Hobbies, Certifications,
                            References or Projects.
                        </p>

                    </div>

                @endforelse

            </div>

        </div>

    </div>

</x-app-layout>