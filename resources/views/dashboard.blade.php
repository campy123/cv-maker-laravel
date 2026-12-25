```blade
<x-app-layout>

    <x-slot name="header">

        <div class="flex justify-between items-center">

            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Dashboard') }}
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Gérez vos CV professionnels
                </p>
            </div>

            <a
                href="{{ route('resumes.create') }}"
                class="inline-flex items-center px-4 py-2 bg-blue-600
                       border border-transparent rounded-md font-semibold
                       text-xs text-white uppercase tracking-widest
                       hover:bg-blue-700"
            >
                + Créer un CV
            </a>

        </div>

    </x-slot>


    <div class="py-12">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- Success message --}}
            @if (session('success'))

                <div class="mb-6 p-4 bg-green-100 border border-green-200
                            text-green-700 rounded-lg">

                    {{ session('success') }}

                </div>

            @endif


            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                <div class="p-6 text-gray-900">


                    {{-- Welcome --}}
                    <div class="mb-8">

                        <h1 class="text-3xl font-bold text-gray-900">
                            Bienvenue, {{ Auth::user()->name }} 👋
                        </h1>

                        <p class="mt-2 text-gray-600">
                            Créez et gérez vos CV professionnels depuis votre espace personnel.
                        </p>

                    </div>


                    {{-- My CVs --}}
                    <div class="mb-6">

                        <h2 class="text-2xl font-bold text-gray-900">
                            Mes CV
                        </h2>

                    </div>


                    @if (Auth::user()->resumes->count() > 0)

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                            @foreach (Auth::user()->resumes as $resume)

                                <div
                                    class="border border-gray-200 rounded-xl p-6
                                           hover:shadow-md transition"
                                >

                                    {{-- Icon --}}
                                    <div class="text-4xl mb-4">
                                        📄
                                    </div>


                                    {{-- Title --}}
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        {{ $resume->title }}
                                    </h3>


                                    {{-- Language --}}
                                    <p class="text-sm text-gray-500 mt-2">
                                        Langue :
                                        {{ $resume->language === 'fr' ? 'Français' : 'English' }}
                                    </p>


                                    {{-- Template --}}
                                    <p class="text-sm text-gray-500 mt-1">
                                        Modèle :
                                        {{ ucfirst($resume->template) }}
                                    </p>


                                    {{-- Status --}}
                                    <span
                                        class="inline-block mt-4 px-3 py-1
                                               text-xs bg-gray-100 rounded-full"
                                    >
                                        {{ ucfirst($resume->status) }}
                                    </span>


                                    {{-- Actions --}}
                                    <div class="mt-5 flex flex-wrap gap-2">


                                        {{-- Modifier : ouvre Personal Information
                                             du CV existant --}}
                                        <a
                                            href="{{ route(
                                                'resumes.builder.personal',
                                                $resume
                                            ) }}"
                                            class="inline-flex items-center
                                                   px-4 py-2 bg-blue-600
                                                   text-white rounded-lg
                                                   text-sm font-semibold
                                                   hover:bg-blue-700"
                                        >
                                            Modifier
                                        </a>


                                        {{-- Delete --}}
                                        <form
                                            method="POST"
                                            action="{{ route(
                                                'resumes.destroy',
                                                $resume
                                            ) }}"
                                            onsubmit="return confirm(
                                                'Êtes-vous sûr de vouloir supprimer ce CV ? Cette action est irréversible.'
                                            );"
                                        >

                                            @csrf

                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="inline-flex items-center
                                                       px-4 py-2 bg-red-600
                                                       text-white rounded-lg
                                                       text-sm font-semibold
                                                       hover:bg-red-700"
                                            >
                                                Supprimer
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            @endforeach

                        </div>


                    @else

                        {{-- No CV --}}
                        <div class="text-center py-16">

                            <div class="text-6xl mb-5">
                                📄
                            </div>

                            <h3 class="text-xl font-semibold text-gray-900">
                                Vous n'avez pas encore créé de CV
                            </h3>

                            <p class="mt-2 text-gray-500 mb-6">
                                Commencez maintenant et créez votre premier CV professionnel.
                            </p>

                            <a
                                href="{{ route('resumes.create') }}"
                                class="inline-flex items-center
                                       px-5 py-3 bg-blue-600
                                       text-white rounded-lg
                                       font-semibold hover:bg-blue-700"
                            >
                                Créer mon premier CV
                            </a>

                        </div>

                    @endif

                </div>

            </div>

        </div>

    </div>

</x-app-layout>
```
