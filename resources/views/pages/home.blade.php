<x-app-layout>
    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-8 text-center">

                    <h1 class="text-3xl font-bold text-gray-900 mb-4">
                        CV Maker
                    </h1>

                    <p class="text-gray-600 mb-6">
                        Créez votre CV professionnel facilement et rapidement.
                    </p>

                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700"
                        >
                            Accéder à mon espace
                        </a>
                    @else
                        <div class="flex justify-center gap-4">
                            <a
                                href="{{ route('login') }}"
                                class="px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700"
                            >
                                Se connecter
                            </a>

                            <a
                                href="{{ route('register') }}"
                                class="px-6 py-3 bg-gray-200 text-gray-800 rounded-lg font-semibold hover:bg-gray-300"
                            >
                                Créer un compte
                            </a>
                        </div>
                    @endauth

                </div>
            </div>

        </div>
    </div>
</x-app-layout>