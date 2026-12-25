<x-app-layout>

    <div class="min-h-screen bg-gray-50">

        {{-- Header --}}
        <div class="bg-white border-b">
            <div class="max-w-7xl mx-auto px-6 py-5">

                <div class="flex items-center justify-between">

                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">
                            Build your CV
                        </h1>

                        <p class="text-sm text-gray-500 mt-1">
                            {{ $resume->title }}
                        </p>
                    </div>

                    <a href="{{ route('dashboard') }}"
                       class="text-sm text-gray-600 hover:text-gray-900">
                        ← Back to dashboard
                    </a>

                </div>

            </div>
        </div>


        {{-- Progress --}}
        <div class="bg-white border-b">

            <div class="max-w-7xl mx-auto px-6">

                <div class="flex items-center overflow-x-auto">

                    @php
                        $steps = [
                            [
                                'number' => 1,
                                'name' => 'Personal',
                                'route' => route('resumes.personal-information.edit', $resume),
                            ],
                            [
                                'number' => 2,
                                'name' => 'Experience',
                                'route' => route('resumes.experiences.index', $resume),
                            ],
                            [
                                'number' => 3,
                                'name' => 'Education',
                                'route' => route('resumes.educations.index', $resume),
                            ],
                            [
                                'number' => 4,
                                'name' => 'Skills',
                                'route' => route('resumes.skills.index', $resume),
                            ],
                            [
                                'number' => 5,
                                'name' => 'Languages',
                                'route' => route('resumes.languages.index', $resume),
                            ],
                            [
                                'number' => 6,
                                'name' => 'Other',
                                'route' => route('resumes.custom-sections.index', $resume),
                            ],
                            [
                                'number' => 7,
                                'name' => 'Preview',
                                'route' => '#',
                            ],
                        ];
                    @endphp


                    @foreach($steps as $step)

                        <a href="{{ $step['route'] }}"
                           class="flex items-center gap-2 px-5 py-4 whitespace-nowrap
                                  text-sm font-medium text-gray-500
                                  hover:text-blue-600">

                            <span class="flex items-center justify-center
                                         w-7 h-7 rounded-full
                                         bg-gray-100 text-gray-600 text-xs font-bold">

                                {{ $step['number'] }}

                            </span>

                            {{ $step['name'] }}

                        </a>

                    @endforeach

                </div>

            </div>

        </div>


        {{-- Main content --}}
        <div class="max-w-7xl mx-auto px-6 py-8">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">


                {{-- LEFT : Sections --}}
                <div>

                    <div class="bg-white rounded-xl shadow-sm border p-6">

                        <h2 class="text-xl font-bold text-gray-900">
                            Let's build your CV
                        </h2>

                        <p class="text-gray-500 mt-2 mb-6">
                            Complete each section step by step.
                        </p>


                        {{-- Personal --}}
                        <a href="{{ route('resumes.personal-information.edit', $resume) }}"
                           class="block border rounded-lg p-4 mb-3 hover:border-blue-500 hover:bg-blue-50 transition">

                            <div class="flex items-center justify-between">

                                <div class="flex items-center gap-4">

                                    <div class="w-10 h-10 rounded-full bg-blue-100
                                                flex items-center justify-center
                                                text-blue-600 font-bold">
                                        1
                                    </div>

                                    <div>
                                        <h3 class="font-semibold text-gray-900">
                                            Personal Information
                                        </h3>

                                        <p class="text-sm text-gray-500">
                                            Name, email, phone, location and profile
                                        </p>
                                    </div>

                                </div>

                                <span class="text-gray-400">
                                    →
                                </span>

                            </div>

                        </a>


                        {{-- Experience --}}
                        <a href="{{ route('resumes.experiences.index', $resume) }}"
                           class="block border rounded-lg p-4 mb-3 hover:border-blue-500 hover:bg-blue-50 transition">

                            <div class="flex items-center justify-between">

                                <div class="flex items-center gap-4">

                                    <div class="w-10 h-10 rounded-full bg-blue-100
                                                flex items-center justify-center
                                                text-blue-600 font-bold">
                                        2
                                    </div>

                                    <div>
                                        <h3 class="font-semibold text-gray-900">
                                            Experience
                                        </h3>

                                        <p class="text-sm text-gray-500">
                                            Add your professional experience
                                        </p>
                                    </div>

                                </div>

                                <span class="text-gray-400">
                                    →
                                </span>

                            </div>

                        </a>


                        {{-- Education --}}
                        <a href="{{ route('resumes.educations.index', $resume) }}"
                           class="block border rounded-lg p-4 mb-3 hover:border-blue-500 hover:bg-blue-50 transition">

                            <div class="flex items-center justify-between">

                                <div class="flex items-center gap-4">

                                    <div class="w-10 h-10 rounded-full bg-blue-100
                                                flex items-center justify-center
                                                text-blue-600 font-bold">
                                        3
                                    </div>

                                    <div>
                                        <h3 class="font-semibold text-gray-900">
                                            Education
                                        </h3>

                                        <p class="text-sm text-gray-500">
                                            Add your degrees and education
                                        </p>
                                    </div>

                                </div>

                                <span class="text-gray-400">
                                    →
                                </span>

                            </div>

                        </a>


                        {{-- Skills --}}
                        <a href="{{ route('resumes.skills.index', $resume) }}"
                           class="block border rounded-lg p-4 mb-3 hover:border-blue-500 hover:bg-blue-50 transition">

                            <div class="flex items-center justify-between">

                                <div class="flex items-center gap-4">

                                    <div class="w-10 h-10 rounded-full bg-blue-100
                                                flex items-center justify-center
                                                text-blue-600 font-bold">
                                        4
                                    </div>

                                    <div>
                                        <h3 class="font-semibold text-gray-900">
                                            Skills
                                        </h3>

                                        <p class="text-sm text-gray-500">
                                            Add your technical and soft skills
                                        </p>
                                    </div>

                                </div>

                                <span class="text-gray-400">
                                    →
                                </span>

                            </div>

                        </a>


                        {{-- Languages --}}
                        <a href="{{ route('resumes.languages.index', $resume) }}"
                           class="block border rounded-lg p-4 mb-3 hover:border-blue-500 hover:bg-blue-50 transition">

                            <div class="flex items-center justify-between">

                                <div class="flex items-center gap-4">

                                    <div class="w-10 h-10 rounded-full bg-blue-100
                                                flex items-center justify-center
                                                text-blue-600 font-bold">
                                        5
                                    </div>

                                    <div>
                                        <h3 class="font-semibold text-gray-900">
                                            Languages
                                        </h3>

                                        <p class="text-sm text-gray-500">
                                            Add the languages you speak
                                        </p>
                                    </div>

                                </div>

                                <span class="text-gray-400">
                                    →
                                </span>

                            </div>

                        </a>


                        {{-- Other --}}
                        <a href="{{ route('resumes.custom-sections.index', $resume) }}"
                           class="block border rounded-lg p-4 hover:border-blue-500 hover:bg-blue-50 transition">

                            <div class="flex items-center justify-between">

                                <div class="flex items-center gap-4">

                                    <div class="w-10 h-10 rounded-full bg-blue-100
                                                flex items-center justify-center
                                                text-blue-600 font-bold">
                                        6
                                    </div>

                                    <div>
                                        <h3 class="font-semibold text-gray-900">
                                            Other Sections
                                        </h3>

                                        <p class="text-sm text-gray-500">
                                            Hobbies, references, certifications and more
                                        </p>
                                    </div>

                                </div>

                                <span class="text-gray-400">
                                    →
                                </span>

                            </div>

                        </a>

                    </div>

                </div>


                {{-- RIGHT : Preview --}}
                <div>

                    <div class="sticky top-6">

                        <div class="bg-white rounded-xl shadow-sm border p-5">

                            <div class="flex items-center justify-between mb-4">

                                <div>
                                    <h2 class="font-bold text-gray-900">
                                        CV Preview
                                    </h2>

                                    <p class="text-xs text-gray-500">
                                        Your CV will appear here
                                    </p>
                                </div>

                                <span class="px-3 py-1 text-xs rounded-full
                                             bg-gray-100 text-gray-600">
                                    Draft
                                </span>

                            </div>

                           <x-resume-preview :resume="$resume" />

                    </div>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>