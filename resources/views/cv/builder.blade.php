<x-app-layout>

    <div class="min-h-screen bg-slate-100">

        {{-- TOP BAR --}}
        <div class="bg-white border-b border-slate-200">
            <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">

                <div class="h-16 flex items-center justify-between">

                    <div class="flex items-center gap-4">

                        <a
                            href="{{ route('dashboard') }}"
                            class="text-slate-500 hover:text-slate-800 transition"
                        >
                            ←
                        </a>

                        <div>
                            <h1 class="text-lg font-bold text-slate-900">
                                {{ $resume->title }}
                            </h1>

                            <p class="text-xs text-slate-500">
                                Créateur de CV
                            </p>
                        </div>

                    </div>

                    <div class="flex items-center gap-3">

                        <span
                            class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700"
                        >
                            Brouillon
                        </span>

                        <button
                            type="button"
                            class="inline-flex items-center px-4 py-2 bg-slate-900 text-white rounded-lg text-sm font-semibold hover:bg-slate-800 transition"
                        >
                            Aperçu
                        </button>

                    </div>

                </div>

            </div>
        </div>


        {{-- BUILDER --}}
        <div class="max-w-[1600px] mx-auto">

            <div class="grid grid-cols-1 lg:grid-cols-[260px_minmax(400px,1fr)_420px] min-h-[calc(100vh-4rem)]">


                {{-- LEFT SIDEBAR --}}
                <aside class="bg-white border-r border-slate-200 p-5">

                    <div class="mb-6">

                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Votre CV
                        </p>

                        <h2 class="mt-1 text-lg font-bold text-slate-900">
                            Sections
                        </h2>

                    </div>


                    {{-- PROGRESS --}}
                    @php
                        $completedSections = collect([
                            $resume->personalInformation,
                            $resume->experiences->count() > 0,
                            $resume->educations->count() > 0,
                            $resume->skills->count() > 0,
                            $resume->languages->count() > 0,
                        ])->filter()->count();

                        $totalSections = 5;

                        $progress = round(
                            ($completedSections / $totalSections) * 100
                        );
                    @endphp

                    <div class="mb-6 p-4 rounded-xl bg-slate-50 border border-slate-200">

                        <div class="flex items-center justify-between mb-2">

                            <span class="text-sm font-semibold text-slate-700">
                                Progression
                            </span>

                            <span class="text-sm font-bold text-blue-600">
                                {{ $progress }}%
                            </span>

                        </div>

                        <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">

                            <div
                                class="h-full bg-blue-600 rounded-full transition-all"
                                style="width: {{ $progress }}%"
                            ></div>

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            {{ $completedSections }} sur {{ $totalSections }} sections principales
                        </p>

                    </div>


                    {{-- NAVIGATION --}}
                    <nav class="space-y-1">

                        {{-- PERSONAL INFORMATION --}}
                        <a
                            href="{{ route('resumes.personal-information.edit', $resume) }}"
                            class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-slate-50 transition"
                        >

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                👤
                            </span>

                            <div class="flex-1 min-w-0">

                                <p class="text-sm font-semibold text-slate-800">
                                    Informations personnelles
                                </p>

                                <p class="text-xs text-slate-500">
                                    Nom, contact, profil
                                </p>

                            </div>

                            @if($resume->personalInformation)
                                <span class="text-emerald-500 text-sm">
                                    ✓
                                </span>
                            @endif

                        </a>


                        {{-- EXPERIENCE --}}
                        <a
                            href="{{ route('resumes.experiences.index', $resume) }}"
                            class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-slate-50 transition"
                        >

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                                💼
                            </span>

                            <div class="flex-1 min-w-0">

                                <p class="text-sm font-semibold text-slate-800">
                                    Expérience
                                </p>

                                <p class="text-xs text-slate-500">
                                    Parcours professionnel
                                </p>

                            </div>

                            @if($resume->experiences->count() > 0)
                                <span class="text-emerald-500 text-sm">
                                    ✓
                                </span>
                            @endif

                        </a>


                        {{-- EDUCATION --}}
                        <a
                            href="{{ route('resumes.educations.index', $resume) }}"
                            class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-slate-50 transition"
                        >

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                🎓
                            </span>

                            <div class="flex-1 min-w-0">

                                <p class="text-sm font-semibold text-slate-800">
                                    Formation
                                </p>

                                <p class="text-xs text-slate-500">
                                    Diplômes et études
                                </p>

                            </div>

                            @if($resume->educations->count() > 0)
                                <span class="text-emerald-500 text-sm">
                                    ✓
                                </span>
                            @endif

                        </a>


                        {{-- SKILLS --}}
                        <a
                            href="{{ route('resumes.skills.index', $resume) }}"
                            class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-slate-50 transition"
                        >

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-green-50 text-green-600">
                                ⚡
                            </span>

                            <div class="flex-1 min-w-0">

                                <p class="text-sm font-semibold text-slate-800">
                                    Compétences
                                </p>

                                <p class="text-xs text-slate-500">
                                    Vos compétences
                                </p>

                            </div>

                            @if($resume->skills->count() > 0)
                                <span class="text-emerald-500 text-sm">
                                    ✓
                                </span>
                            @endif

                        </a>


                        {{-- LANGUAGES --}}
                        <a
                            href="{{ route('resumes.languages.index', $resume) }}"
                            class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-slate-50 transition"
                        >

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-pink-50 text-pink-600">
                                🌐
                            </span>

                            <div class="flex-1 min-w-0">

                                <p class="text-sm font-semibold text-slate-800">
                                    Langues
                                </p>

                                <p class="text-xs text-slate-500">
                                    Langues parlées
                                </p>

                            </div>

                            @if($resume->languages->count() > 0)
                                <span class="text-emerald-500 text-sm">
                                    ✓
                                </span>
                            @endif

                        </a>


                        {{-- CUSTOM SECTIONS --}}
                        <a
                            href="{{ route('resumes.custom-sections.index', $resume) }}"
                            class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-slate-50 transition"
                        >

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                +
                            </span>

                            <div class="flex-1 min-w-0">

                                <p class="text-sm font-semibold text-slate-800">
                                    Sections supplémentaires
                                </p>

                                <p class="text-xs text-slate-500">
                                    Projets, certifications...
                                </p>

                            </div>

                        </a>

                    </nav>

                </aside>


                {{-- CENTER --}}
                <main class="p-6 lg:p-8">

                    <div class="max-w-3xl mx-auto">

                        <div class="mb-8">

                            <p class="text-sm font-medium text-blue-600">
                                Bienvenue dans votre CV Builder
                            </p>

                            <h2 class="mt-1 text-2xl font-bold text-slate-900">
                                Construisons votre CV
                            </h2>

                            <p class="mt-2 text-sm text-slate-500">
                                Complétez chaque section. Vous pourrez ensuite
                                choisir un modèle et télécharger votre CV.
                            </p>

                        </div>


                        {{-- MAIN CARD --}}
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

                            <div class="flex items-start gap-4">

                                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 text-xl">
                                    ✨
                                </div>

                                <div>

                                    <h3 class="text-lg font-bold text-slate-900">
                                        Commencez par vos informations personnelles
                                    </h3>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Ajoutez votre nom, votre titre professionnel,
                                        vos coordonnées et une courte présentation.
                                    </p>

                                </div>

                            </div>


                            <div class="mt-6">

                                <a
                                    href="{{ route('resumes.personal-information.edit', $resume) }}"
                                    class="inline-flex items-center justify-center px-5 py-3 bg-blue-600 text-white rounded-xl text-sm font-semibold hover:bg-blue-700 transition"
                                >
                                    {{ $resume->personalInformation
                                        ? 'Modifier mes informations'
                                        : 'Ajouter mes informations'
                                    }}
                                    →
                                </a>

                            </div>

                        </div>


                        {{-- QUICK SECTIONS --}}
                        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">

                            <a
                                href="{{ route('resumes.experiences.index', $resume) }}"
                                class="bg-white border border-slate-200 rounded-xl p-5 hover:border-blue-300 hover:shadow-sm transition"
                            >

                                <div class="text-2xl mb-3">
                                    💼
                                </div>

                                <h3 class="font-semibold text-slate-900">
                                    Expérience professionnelle
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $resume->experiences->count() }}
                                    expérience(s)
                                </p>

                            </a>


                            <a
                                href="{{ route('resumes.educations.index', $resume) }}"
                                class="bg-white border border-slate-200 rounded-xl p-5 hover:border-blue-300 hover:shadow-sm transition"
                            >

                                <div class="text-2xl mb-3">
                                    🎓
                                </div>

                                <h3 class="font-semibold text-slate-900">
                                    Formation
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $resume->educations->count() }}
                                    formation(s)
                                </p>

                            </a>


                            <a
                                href="{{ route('resumes.skills.index', $resume) }}"
                                class="bg-white border border-slate-200 rounded-xl p-5 hover:border-blue-300 hover:shadow-sm transition"
                            >

                                <div class="text-2xl mb-3">
                                    ⚡
                                </div>

                                <h3 class="font-semibold text-slate-900">
                                    Compétences
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $resume->skills->count() }}
                                    compétence(s)
                                </p>

                            </a>


                            <a
                                href="{{ route('resumes.languages.index', $resume) }}"
                                class="bg-white border border-slate-200 rounded-xl p-5 hover:border-blue-300 hover:shadow-sm transition"
                            >

                                <div class="text-2xl mb-3">
                                    🌐
                                </div>

                                <h3 class="font-semibold text-slate-900">
                                    Langues
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $resume->languages->count() }}
                                    langue(s)
                                </p>

                            </a>

                        </div>

                    </div>

                </main>


                {{-- RIGHT PREVIEW --}}
                <aside class="bg-slate-200/60 border-l border-slate-200 p-6">

                    <div class="sticky top-6">

                        <div class="flex items-center justify-between mb-4">

                            <div>

                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                    Aperçu
                                </p>

                                <h2 class="text-lg font-bold text-slate-900">
                                    Votre CV
                                </h2>

                            </div>

                            <span class="text-xs text-slate-500">
                                A4
                            </span>

                        </div>


                        {{-- CV PAPER --}}
                        <div class="bg-white shadow-xl rounded-sm min-h-[700px] p-8">

                            {{-- HEADER --}}
                            <div class="border-b border-slate-200 pb-5">

                                @if($resume->personalInformation)

                                    <h1 class="text-2xl font-bold text-slate-900">
                                        {{ $resume->personalInformation->first_name }}
                                        {{ $resume->personalInformation->last_name }}
                                    </h1>

                                    @if($resume->personalInformation->professional_title)

                                        <p class="mt-1 text-sm font-medium text-blue-600">
                                            {{ $resume->personalInformation->professional_title }}
                                        </p>

                                    @endif

                                    <div class="mt-3 text-xs text-slate-500 space-y-1">

                                        @if($resume->personalInformation->email)
                                            <div>
                                                {{ $resume->personalInformation->email }}
                                            </div>
                                        @endif

                                        @if($resume->personalInformation->phone)
                                            <div>
                                                {{ $resume->personalInformation->phone }}
                                            </div>
                                        @endif

                                        @if($resume->personalInformation->city)
                                            <div>
                                                {{ $resume->personalInformation->city }}
                                                @if($resume->personalInformation->country)
                                                    , {{ $resume->personalInformation->country }}
                                                @endif
                                            </div>
                                        @endif

                                    </div>

                                @else

                                    <div class="text-center py-8">

                                        <div class="text-3xl mb-3">
                                            👤
                                        </div>

                                        <p class="text-sm font-semibold text-slate-700">
                                            Votre nom apparaîtra ici
                                        </p>

                                        <p class="text-xs text-slate-500 mt-1">
                                            Ajoutez vos informations personnelles.
                                        </p>

                                    </div>

                                @endif

                            </div>


                            {{-- SUMMARY --}}
                            @if(
                                $resume->personalInformation &&
                                $resume->personalInformation->summary
                            )

                                <div class="mt-5">

                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                        Profil
                                    </h3>

                                    <p class="mt-2 text-xs leading-5 text-slate-600">
                                        {{ $resume->personalInformation->summary }}
                                    </p>

                                </div>

                            @endif


                            {{-- EXPERIENCE --}}
                            @if($resume->experiences->count() > 0)

                                <div class="mt-5">

                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                        Expérience
                                    </h3>

                                    @foreach($resume->experiences->take(3) as $experience)

                                        <div class="mt-3">

                                            <p class="text-xs font-bold text-slate-800">
                                                {{ $experience->job_title }}
                                            </p>

                                            <p class="text-[11px] text-blue-600">
                                                {{ $experience->company }}
                                            </p>

                                            <p class="text-[10px] text-slate-400 mt-1">
                                                {{ $experience->start_date?->format('M Y') }}
                                                -
                                                @if($experience->is_current)
                                                    Présent
                                                @elseif($experience->end_date)
                                                    {{ $experience->end_date->format('M Y') }}
                                                @endif
                                            </p>

                                        </div>

                                    @endforeach

                                </div>

                            @endif


                            {{-- EDUCATION --}}
                            @if($resume->educations->count() > 0)

                                <div class="mt-5">

                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                        Formation
                                    </h3>

                                    @foreach($resume->educations->take(3) as $education)

                                        <div class="mt-3">

                                            <p class="text-xs font-bold text-slate-800">
                                                {{ $education->degree }}
                                            </p>

                                            <p class="text-[11px] text-slate-600">
                                                {{ $education->institution }}
                                            </p>

                                        </div>

                                    @endforeach

                                </div>

                            @endif


                            {{-- SKILLS --}}
                            @if($resume->skills->count() > 0)

                                <div class="mt-5">

                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                        Compétences
                                    </h3>

                                    <div class="mt-2 flex flex-wrap gap-1">

                                        @foreach($resume->skills->take(8) as $skill)

                                            <span class="px-2 py-1 bg-slate-100 text-[10px] text-slate-600 rounded">
                                                {{ $skill->name }}
                                            </span>

                                        @endforeach

                                    </div>

                                </div>

                            @endif


                            {{-- EMPTY STATE --}}
                            @if(
                                !$resume->personalInformation &&
                                $resume->experiences->count() === 0 &&
                                $resume->educations->count() === 0 &&
                                $resume->skills->count() === 0
                            )

                                <div class="mt-10 text-center">

                                    <p class="text-xs text-slate-400">
                                        Votre CV se construira automatiquement
                                        à mesure que vous ajoutez vos informations.
                                    </p>

                                </div>

                            @endif

                        </div>

                    </div>

                </aside>

            </div>

        </div>

    </div>

</x-app-layout>