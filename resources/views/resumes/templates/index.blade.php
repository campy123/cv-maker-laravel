{{-- ============================================================
     TEMPLATE SELECTION PAGE
     ============================================================ --}}

<x-app-layout>

    @if ($resume->template === 'executive')
        <div class="mx-auto mt-6 max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Ce CV conserve son choix historique « Executive ». En l’absence de PDF Executive dédié,
                son rendu et son aperçu utilisent explicitement le modèle Professionnel. Choisissez un autre modèle ci-dessous pour le modifier.
            </p>
        </div>
    @endif

    <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-lg border border-slate-200 bg-white p-4 sm:flex sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-slate-900">Executive (compatibilité Professional)</h2>
                <p class="mt-1 text-sm text-slate-600">Cette valeur historique est conservée en base; aperçu et PDF utilisent le modèle Professionnel.</p>
            </div>
            <form method="POST" action="{{ route('resumes.templates.update', $resume) }}" class="mt-3 sm:mt-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="template" value="executive">
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    {{ $resume->template === 'executive' ? 'Selected' : 'Use Executive compatibility' }}
                </button>
            </form>
        </div>
    </div>

    <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-lg border border-slate-200 bg-white p-4 sm:flex sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-slate-900">Executive (compatibilité Professional)</h2>
                <p class="mt-1 text-sm text-slate-600">Cette valeur historique est conservée en base; aperçu et PDF utilisent le modèle Professionnel.</p>
            </div>
            <form method="POST" action="{{ route('resumes.templates.update', $resume) }}" class="mt-3 sm:mt-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="template" value="executive">
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    {{ $resume->template === 'executive' ? 'Selected' : 'Use Executive compatibility' }}
                </button>
            </form>
        </div>
    </div>

    {{-- ========================================================
         PAGE HEADER
         ======================================================== --}}

    <x-slot name="header">

        <div class="flex items-center justify-between">

            <div>

                <h2 class="font-semibold text-xl text-gray-800">
                    Choose Your CV Template
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Select a design for "{{ $resume->title }}"
                </p>

            </div>


            {{-- Back to Builder --}}

            <a
                href="{{ route('resumes.builder', $resume) }}"
                class="inline-flex items-center px-4 py-2
                       bg-gray-800 border border-transparent
                       rounded-md font-semibold text-xs
                       text-white uppercase tracking-widest
                       hover:bg-gray-700"
            >
                ← Back to Builder
            </a>

        </div>

    </x-slot>


    {{-- ========================================================
         BUILDER NAVIGATION
         ======================================================== --}}

    <x-builder-navigation :resume="$resume" />


    {{-- ========================================================
         PAGE CONTENT
         ======================================================== --}}

    <div class="py-10 bg-gray-100">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">


            {{-- =================================================
                 SUCCESS MESSAGE
                 ================================================= --}}

            @if(session('success'))

                <div class="mb-6 bg-green-100
                            border border-green-300
                            text-green-800
                            px-4 py-3 rounded-lg">

                    {{ session('success') }}

                </div>

            @endif


            {{-- =================================================
                 INTRODUCTION
                 ================================================= --}}

            <div class="bg-white rounded-xl shadow-sm p-6 mb-6">

                <div class="flex items-center justify-between gap-4">

                    <div>

                        <p class="text-sm text-gray-500">
                            CV Builder
                        </p>

                        <h1 class="text-2xl font-bold text-gray-900">
                            Choose a template
                        </h1>

                        <p class="mt-2 text-gray-600">
                            Your CV information will remain the same.
                            Only the visual design will change.
                        </p>

                    </div>

                </div>

            </div>


            {{-- =================================================
                 BUILDER PROGRESS
                 ================================================= --}}

            <div class="bg-white rounded-xl shadow-sm p-4 mb-8">

                <div class="flex flex-wrap gap-2 text-sm">

                    {{-- 1. Personal --}}
                    <a
                        href="{{ route('resumes.builder.personal', $resume) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        1. Personal
                    </a>


                    {{-- 2. Experience --}}
                    <a
                        href="{{ route('resumes.builder.experiences', $resume) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        2. Experience
                    </a>


                    {{-- 3. Education --}}
                    <a
                        href="{{ route('resumes.builder.educations', $resume) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        3. Education
                    </a>


                    {{-- 4. Skills --}}
                    <a
                        href="{{ route('resumes.builder.skills', $resume) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        4. Skills
                    </a>


                    {{-- 5. Languages --}}
                    <a
                        href="{{ route('resumes.builder.languages', $resume) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        5. Languages
                    </a>


                    {{-- 6. Custom Sections --}}
                    <a
                        href="{{ route(
                            'resumes.builder.custom-sections',
                            $resume
                        ) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        6. Custom Sections
                    </a>


                    {{-- 7. Current step --}}
                    <span
                        class="px-3 py-2 rounded-lg bg-indigo-600
                               text-white font-medium"
                    >
                        7. Template
                    </span>


                    {{-- 8. Final Preview --}}
                    <span
                        class="px-3 py-2 rounded-lg bg-gray-100
                               text-gray-500"
                    >
                        8. Final Preview
                    </span>

                </div>

            </div>


            {{-- =================================================
                 TEMPLATE GRID
                 ================================================= --}}

            <div class="grid grid-cols-1
                        md:grid-cols-2
                        xl:grid-cols-3
                        gap-8">


                {{-- =================================================
                     MODERN TEMPLATE
                     ================================================= --}}

                <div class="bg-white rounded-xl shadow-md
                            overflow-hidden
                            border-2
                            {{ $resume->template === 'modern'
                                ? 'border-blue-600'
                                : 'border-transparent' }}">


                    {{-- Template preview thumbnail --}}

                    <div class="h-72 bg-gray-50
                                overflow-hidden p-4">

                        <div class="bg-white shadow
                                    h-full
                                    overflow-hidden">

                            <div class="bg-gray-900
                                        text-white
                                        px-5 py-4">

                                <div class="text-lg font-bold">

                                    {{ $resume->personalInformation->first_name ?? 'John' }}

                                    {{ $resume->personalInformation->last_name ?? 'Doe' }}

                                </div>

                                <div class="text-xs text-blue-300 mt-1">

                                    {{ $resume->personalInformation->professional_title
                                        ?? 'Professional Title' }}

                                </div>

                            </div>


                            <div class="p-5">

                                <div class="h-2 bg-gray-800
                                            w-24 mb-3"></div>

                                <div class="h-2 bg-gray-200
                                            w-full mb-2"></div>

                                <div class="h-2 bg-gray-200
                                            w-5/6 mb-5"></div>


                                <div class="h-2 bg-gray-800
                                            w-32 mb-3"></div>

                                <div class="h-2 bg-gray-200
                                            w-full mb-2"></div>

                                <div class="h-2 bg-gray-200
                                            w-4/5 mb-4"></div>

                            </div>

                        </div>

                    </div>


                    {{-- Template information --}}

                    <div class="p-5">

                        <div class="flex items-center justify-between">

                            <h2 class="text-lg font-bold text-gray-900">
                                Modern
                            </h2>


                            @if($resume->template === 'modern')

                                <span class="text-xs font-semibold
                                             bg-blue-100
                                             text-blue-700
                                             px-3 py-1 rounded-full">
                                    Selected
                                </span>

                            @endif

                        </div>


                        <p class="mt-2 text-sm text-gray-600">
                            A modern and elegant design for
                            professional CVs.
                        </p>


                        {{-- Select button --}}

                        <form
                            method="POST"
                            action="{{ route(
                                'resumes.templates.update',
                                $resume
                            ) }}"
                            class="mt-5"
                        >

                            @csrf

                            @method('PUT')

                            <input
                                type="hidden"
                                name="template"
                                value="modern"
                            >

                            <button
                                type="submit"
                                class="w-full inline-flex
                                       justify-center
                                       items-center
                                       px-4 py-2
                                       bg-gray-900
                                       text-white
                                       rounded-md
                                       font-semibold
                                       text-sm
                                       hover:bg-gray-700"
                            >

                                {{ $resume->template === 'modern'
                                    ? 'Selected'
                                    : 'Use Modern' }}

                            </button>

                        </form>

                    </div>

                </div>


                {{-- =================================================
                     PROFESSIONAL TEMPLATE
                     ================================================= --}}

                <div class="bg-white rounded-xl shadow-md
                            overflow-hidden
                            border-2
                            {{ $resume->template === 'professional'
                                ? 'border-blue-600'
                                : 'border-transparent' }}">


                    {{-- Preview --}}

                    <div class="h-72 bg-gray-50
                                overflow-hidden p-4">

                        <div class="bg-white shadow
                                    h-full
                                    overflow-hidden">

                            <div class="px-5 py-5
                                        border-b-4
                                        border-gray-800">

                                <div class="text-lg font-bold
                                            text-gray-900">

                                    {{ $resume->personalInformation->first_name ?? 'John' }}

                                    {{ $resume->personalInformation->last_name ?? 'Doe' }}

                                </div>

                                <div class="text-xs text-gray-600 mt-1">

                                    {{ $resume->personalInformation->professional_title
                                        ?? 'Professional Title' }}

                                </div>

                            </div>


                            <div class="p-5">

                                <div class="text-xs font-bold
                                            text-gray-900
                                            border-b
                                            border-gray-300
                                            pb-2">

                                    PROFESSIONAL PROFILE

                                </div>

                                <div class="h-2 bg-gray-200
                                            w-full mt-3 mb-2"></div>

                                <div class="h-2 bg-gray-200
                                            w-5/6 mb-5"></div>


                                <div class="text-xs font-bold
                                            text-gray-900
                                            border-b
                                            border-gray-300
                                            pb-2">

                                    EXPERIENCE

                                </div>

                                <div class="h-2 bg-gray-200
                                            w-full mt-3 mb-2"></div>

                                <div class="h-2 bg-gray-200
                                            w-4/5"></div>

                            </div>

                        </div>

                    </div>


                    {{-- Information --}}

                    <div class="p-5">

                        <div class="flex items-center justify-between">

                            <h2 class="text-lg font-bold text-gray-900">
                                Professional
                            </h2>


                            @if($resume->template === 'professional')

                                <span class="text-xs font-semibold
                                             bg-blue-100
                                             text-blue-700
                                             px-3 py-1 rounded-full">

                                    Selected

                                </span>

                            @endif

                        </div>


                        <p class="mt-2 text-sm text-gray-600">

                            A classic professional design suitable
                            for corporate applications.

                        </p>


                        <form
                            method="POST"
                            action="{{ route(
                                'resumes.templates.update',
                                $resume
                            ) }}"
                            class="mt-5"
                        >

                            @csrf

                            @method('PUT')

                            <input
                                type="hidden"
                                name="template"
                                value="professional"
                            >

                            <button
                                type="submit"
                                class="w-full inline-flex
                                       justify-center
                                       items-center
                                       px-4 py-2
                                       bg-gray-900
                                       text-white
                                       rounded-md
                                       font-semibold
                                       text-sm
                                       hover:bg-gray-700"
                            >

                                {{ $resume->template === 'professional'
                                    ? 'Selected'
                                    : 'Use Professional' }}

                            </button>

                        </form>

                    </div>

                </div>


                {{-- =================================================
                     ATS TEMPLATE
                     ================================================= --}}

                <div class="bg-white rounded-xl shadow-md
                            overflow-hidden
                            border-2
                            {{ $resume->template === 'ats'
                                ? 'border-blue-600'
                                : 'border-transparent' }}">


                    {{-- Preview --}}

                    <div class="h-72 bg-gray-50
                                overflow-hidden p-4">

                        <div class="bg-white shadow
                                    h-full
                                    overflow-hidden
                                    px-6 py-5">

                            <div class="text-center">

                                <div class="text-lg font-bold
                                            text-gray-900">

                                    {{ $resume->personalInformation->first_name ?? 'John' }}

                                    {{ $resume->personalInformation->last_name ?? 'Doe' }}

                                </div>

                                <div class="text-xs text-gray-600 mt-1">

                                    {{ $resume->personalInformation->professional_title
                                        ?? 'Professional Title' }}

                                </div>

                            </div>


                            <div class="border-t
                                        border-gray-300
                                        mt-4 pt-4">

                                <div class="text-xs font-bold">

                                    PROFESSIONAL SUMMARY

                                </div>

                                <div class="h-2 bg-gray-200
                                            w-full mt-3 mb-2"></div>

                                <div class="h-2 bg-gray-200
                                            w-5/6 mb-5"></div>


                                <div class="text-xs font-bold">

                                    EXPERIENCE

                                </div>

                                <div class="h-2 bg-gray-200
                                            w-full mt-3 mb-2"></div>

                                <div class="h-2 bg-gray-200
                                            w-4/5"></div>

                            </div>

                        </div>

                    </div>


                    {{-- Information --}}

                    <div class="p-5">

                        <div class="flex items-center justify-between">

                            <h2 class="text-lg font-bold text-gray-900">
                                ATS Friendly
                            </h2>


                            @if($resume->template === 'ats')

                                <span class="text-xs font-semibold
                                             bg-blue-100
                                             text-blue-700
                                             px-3 py-1 rounded-full">

                                    Selected

                                </span>

                            @endif

                        </div>


                        <p class="mt-2 text-sm text-gray-600">

                            A clean and simple layout designed
                            for ATS-friendly CVs.

                        </p>


                        <form
                            method="POST"
                            action="{{ route(
                                'resumes.templates.update',
                                $resume
                            ) }}"
                            class="mt-5"
                        >

                            @csrf

                            @method('PUT')

                            <input
                                type="hidden"
                                name="template"
                                value="ats"
                            >

                            <button
                                type="submit"
                                class="w-full inline-flex
                                       justify-center
                                       items-center
                                       px-4 py-2
                                       bg-gray-900
                                       text-white
                                       rounded-md
                                       font-semibold
                                       text-sm
                                       hover:bg-gray-700"
                            >

                                {{ $resume->template === 'ats'
                                    ? 'Selected'
                                    : 'Use ATS Friendly' }}

                            </button>

                        </form>

                    </div>

                </div>

            </div>


            {{-- =================================================
                 NAVIGATION
                 ================================================= --}}

            <div
                class="mt-10 flex flex-wrap
                       justify-between items-center
                       gap-4"
            >

                {{-- Previous --}}
                <a
                    href="{{ route(
                        'resumes.builder.custom-sections',
                        $resume
                    ) }}"
                    class="inline-flex items-center
                           px-6 py-3
                           bg-white
                           border border-gray-300
                           text-gray-700
                           rounded-md
                           font-semibold
                           hover:bg-gray-50"
                >
                    ← Previous: Custom Sections
                </a>


                {{-- Next --}}
                <a
                    href="{{ route(
                        'resumes.preview',
                        $resume
                    ) }}"
                    class="inline-flex items-center
                           px-6 py-3
                           bg-indigo-600
                           text-white
                           rounded-md
                           font-semibold
                           hover:bg-indigo-700"
                >
                    Next: Final Preview →
                </a>

            </div>

        </div>

    </div>

</x-app-layout>
