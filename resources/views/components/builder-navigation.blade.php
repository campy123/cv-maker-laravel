@php
    // ID du CV actuellement en cours de modification.
    $resumeId = $resume->id;

    // Liste des différentes étapes du CV Builder.
    $steps = [
        [
            'name' => 'Personal',
            'route' => 'resumes.builder.personal',
        ],
        [
            'name' => 'Experience',
            'route' => 'resumes.builder.experiences',
        ],
        [
            'name' => 'Education',
            'route' => 'resumes.builder.educations',
        ],
        [
            'name' => 'Skills',
            'route' => 'resumes.builder.skills',
        ],
        [
            'name' => 'Languages',
            'route' => 'resumes.builder.languages',
        ],
        [
            'name' => 'Custom Sections',
            'route' => 'resumes.builder.custom-sections',
        ],
        [
            'name' => 'Template',
            'route' => 'resumes.templates',
        ],
    ];
@endphp

<div class="bg-white border-b border-gray-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">

        {{-- Navigation horizontale sur ordinateur --}}
        <div class="hidden md:flex items-center justify-between">

            @foreach ($steps as $index => $step)

                @php
                    // Vérifie si cette étape est actuellement ouverte.
                    $isCurrent = request()->routeIs($step['route']);
                @endphp

                <div class="flex items-center">

                    {{-- Étape --}}
                    <a
                        href="{{ route($step['route'], $resume) }}"
                        class="
                            flex items-center gap-2
                            px-3 py-2
                            rounded-lg
                            transition
                            {{ $isCurrent
                                ? 'bg-blue-600 text-white'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'
                            }}
                        "
                    >

                        {{-- Numéro de l'étape --}}
                        <span
                            class="
                                flex items-center justify-center
                                w-7 h-7
                                rounded-full
                                text-xs font-bold
                                {{ $isCurrent
                                    ? 'bg-white text-blue-600'
                                    : 'bg-gray-200 text-gray-700'
                                }}
                            "
                        >
                            {{ $index + 1 }}
                        </span>

                        {{-- Nom de l'étape --}}
                        <span class="text-sm font-medium whitespace-nowrap">
                            {{ $step['name'] }}
                        </span>

                    </a>

                    {{-- Ligne entre les étapes --}}
                    @if (!$loop->last)
                        <div class="w-6 lg:w-10 h-px bg-gray-300 mx-1"></div>
                    @endif

                </div>

            @endforeach

            {{-- Preview final --}}
            <div class="ml-2">
                <a
                    href="{{ route('resumes.preview', $resume) }}"
                    class="
                        inline-flex items-center gap-2
                        px-4 py-2
                        rounded-lg
                        bg-gray-900
                        text-white
                        text-sm font-medium
                        hover:bg-gray-700
                        transition
                    "
                >
                    👁 Preview
                </a>
            </div>

        </div>

        {{-- Version mobile --}}
        <div class="md:hidden">

            <label
                for="builder-step"
                class="block text-sm font-medium text-gray-700 mb-2"
            >
                CV Builder Navigation
            </label>

            <select
                id="builder-step"
                class="w-full border-gray-300 rounded-lg shadow-sm"
                onchange="if (this.value) window.location.href = this.value"
            >

                @foreach ($steps as $step)

                    <option
                        value="{{ route($step['route'], $resume) }}"
                        {{ request()->routeIs($step['route']) ? 'selected' : '' }}
                    >
                        {{ $step['name'] }}
                    </option>

                @endforeach

                <option value="{{ route('resumes.preview', $resume) }}">
                    Preview
                </option>

            </select>

        </div>

    </div>
</div>