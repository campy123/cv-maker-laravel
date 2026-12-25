{{-- ============================================================
     FINAL CV PREVIEW
     This page displays the selected CV template.
     ============================================================ --}}

@php
    /*
    |--------------------------------------------------------------------------
    | Determine the selected template
    |--------------------------------------------------------------------------
    */

    $template = $renderTemplate;


    /*
    |--------------------------------------------------------------------------
    | Available templates
    |--------------------------------------------------------------------------
    */

@endphp


<x-app-layout>

    {{-- ========================================================
         PAGE HEADER
         ======================================================== --}}

    <x-slot name="header">

        <div class="flex items-center justify-between">

            <div>

                <h2 class="font-semibold text-xl text-gray-800">
                    CV Preview
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $resume->title }}
                </p>

            </div>


            {{-- Edit CV --}}

        </div>

        @if ($resume->template === 'executive')
            <p class="mt-3 text-sm text-amber-800">
                Le choix historique Executive est conservé; cet aperçu utilise le modèle Professionnel compatible.
            </p>
        @endif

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
                 BUILDER PROGRESS
            ================================================== --}}

            <div class="bg-white rounded-xl shadow-sm p-4 mb-8">

                <div class="flex flex-wrap gap-2 text-sm">


                    {{-- 1. Personal --}}

                    <a
                        href="{{ route(
                            'resumes.builder.personal',
                            $resume
                        ) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        1. Personal
                    </a>


                    {{-- 2. Experience --}}

                    <a
                        href="{{ route(
                            'resumes.builder.experiences',
                            $resume
                        ) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        2. Experience
                    </a>


                    {{-- 3. Education --}}

                    <a
                        href="{{ route(
                            'resumes.builder.educations',
                            $resume
                        ) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        3. Education
                    </a>


                    {{-- 4. Skills --}}

                    <a
                        href="{{ route(
                            'resumes.builder.skills',
                            $resume
                        ) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        4. Skills
                    </a>


                    {{-- 5. Languages --}}

                    <a
                        href="{{ route(
                            'resumes.builder.languages',
                            $resume
                        ) }}"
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


                    {{-- 7. Template --}}

                    <a
                        href="{{ route(
                            'resumes.templates',
                            $resume
                        ) }}"
                        class="px-3 py-2 rounded-lg bg-gray-100
                               hover:bg-gray-200"
                    >
                        7. Template
                    </a>


                    {{-- 8. Current step --}}

                    <span
                        class="px-3 py-2 rounded-lg bg-indigo-600
                               text-white font-medium"
                    >
                        8. Final Preview
                    </span>

                </div>

            </div>


            {{-- =================================================
                 PAGE INTRODUCTION
            ================================================== --}}

            <div class="mb-6">

                <h1 class="text-2xl font-bold text-gray-900">
                    Final CV Preview
                </h1>

                <p class="text-gray-600 mt-2">
                    Review your CV before proceeding to the next step.
                </p>

            </div>


            {{-- =================================================
                 TEMPLATE INFORMATION
            ================================================== --}}

            <div class="mb-6 bg-white rounded-xl shadow-sm p-5">

                <div class="flex items-center justify-between
                            flex-wrap gap-4">

                    <div>

                        <h3 class="font-semibold text-gray-900">
                            Current Template
                        </h3>

                        <p class="text-sm text-gray-500 mt-1">

                            @if($template === 'modern')

                                Modern

                            @elseif($template === 'professional')

                                Professional

                            @elseif($template === 'ats')

                                ATS Friendly

                            @endif

                        </p>

                    </div>


                    {{-- Change template --}}

                    <a
                        href="{{ route(
                            'resumes.templates',
                            $resume
                        ) }}"
                        class="inline-flex items-center
                               px-4 py-2
                               bg-gray-800
                               text-white
                               rounded-md
                               font-semibold
                               text-sm
                               hover:bg-gray-700"
                    >
                        Change Template
                    </a>

                </div>

            </div>


            {{-- =================================================
                 RENDER SELECTED TEMPLATE
            ================================================== --}}

            <div class="bg-white rounded-xl shadow-sm p-4">

                @include(
                    'resumes.templates.' . $template,
                    [
                        'resume' => $resume
                    ]
                )

            </div>


            {{-- =================================================
            FINAL NAVIGATION
            ================================================== --}}

            <div
                class="mt-10 flex flex-wrap
                    justify-between items-center
                    gap-4"
            >

                {{-- Previous step --}}

                <a
                    href="{{ route(
                        'resumes.templates',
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
                    ← Previous: Template
                </a>


                {{-- Download --}}

                <a
                    href="{{ route(
                        'resumes.download.page',
                        $resume
                    ) }}"
                    class="inline-flex items-center
                        px-6 py-3
                        bg-blue-600
                        text-white
                        rounded-md
                        font-semibold
                        hover:bg-blue-700"
                >
                    Download CV →
                </a>

            </div>

        </div>

    </div>

</x-app-layout>
