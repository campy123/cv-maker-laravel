
<div class="bg-white shadow-lg border rounded-lg overflow-hidden">

    {{-- ============================================================
         HEADER
         ============================================================ --}}
    <div class="p-8 border-b">

        @if($resume->personalInformation)

            {{-- Full name --}}
            <h1 class="text-3xl font-bold text-gray-900">
                {{ $resume->personalInformation->first_name }}
                {{ $resume->personalInformation->last_name }}
            </h1>

            {{-- Professional title --}}
            @if($resume->personalInformation->professional_title)
                <p class="text-blue-600 font-medium mt-2">
                    {{ $resume->personalInformation->professional_title }}
                </p>
            @endif

            {{-- Contact information --}}
            <div class="flex flex-wrap gap-3 mt-4 text-xs text-gray-500">

                @if($resume->personalInformation->email)
                    <span>
                        {{ $resume->personalInformation->email }}
                    </span>
                @endif

                @if($resume->personalInformation->phone)
                    <span>
                        {{ $resume->personalInformation->phone }}
                    </span>
                @endif

                @if($resume->personalInformation->address)
                    <span>
                        {{ $resume->personalInformation->address }}
                    </span>
                @endif

                @if($resume->personalInformation->city)
                    <span>
                        {{ $resume->personalInformation->city }}
                    </span>
                @endif

                @if($resume->personalInformation->country)
                    <span>
                        {{ $resume->personalInformation->country }}
                    </span>
                @endif

            </div>

            {{-- LinkedIn and website --}}
            <div class="flex flex-wrap gap-4 mt-3 text-xs">

                @if($resume->personalInformation->linkedin)

                    <a
                        href="{{ $resume->personalInformation->linkedin }}"
                        target="_blank"
                        class="text-blue-600 hover:underline"
                    >
                        LinkedIn
                    </a>

                @endif

                @if($resume->personalInformation->website)

                    <a
                        href="{{ $resume->personalInformation->website }}"
                        target="_blank"
                        class="text-blue-600 hover:underline"
                    >
                        Website
                    </a>

                @endif

            </div>

        @else

            {{-- Default information when the CV is empty --}}
            <h1 class="text-3xl font-bold text-gray-300">
                Your Name
            </h1>

            <p class="text-gray-400 mt-2">
                Your Professional Title
            </p>

            <p class="text-xs text-gray-300 mt-4">
                email@example.com · +000 000 000 · Location
            </p>

        @endif

    </div>


    {{-- ============================================================
         PROFILE / SUMMARY
         ============================================================ --}}
    @if($resume->personalInformation?->summary)

        <div class="p-8 border-b">

            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">
                Profile
            </h2>

            <p class="text-sm text-gray-600 mt-3 leading-6 whitespace-pre-line">
                {{ $resume->personalInformation->summary }}
            </p>

        </div>

    @endif


    {{-- ============================================================
         EXPERIENCE
         ============================================================ --}}
    @if($resume->experiences->count())

        <div class="p-8 border-b">

            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">
                Experience
            </h2>

            <div class="mt-5 space-y-6">

                @foreach($resume->experiences as $experience)

                    <div>

                        {{-- Experience header --}}
                        <div class="flex justify-between gap-4">

                            <div>

                                <h3 class="font-semibold text-gray-900">
                                    {{ $experience->job_title }}
                                </h3>

                                <p class="text-sm text-blue-600">
                                    {{ $experience->company }}
                                </p>

                                @if($experience->location)

                                    <p class="text-xs text-gray-500 mt-1">
                                        {{ $experience->location }}
                                    </p>

                                @endif

                            </div>

                            {{-- Experience dates --}}
                            <span class="text-xs text-gray-500 whitespace-nowrap">

                                @if($experience->start_date)
                                    {{ $experience->start_date->format('M Y') }}
                                @endif

                                @if($experience->end_date)

                                    – {{ $experience->end_date->format('M Y') }}

                                @elseif($experience->is_current)

                                    – Present

                                @endif

                            </span>

                        </div>


                        {{-- Experience description --}}
                        @if($experience->description)

                            <p class="text-sm text-gray-600 mt-2 leading-6 whitespace-pre-line">
                                {{ $experience->description }}
                            </p>

                        @endif

                    </div>

                @endforeach

            </div>

        </div>

    @endif


    {{-- ============================================================
         EDUCATION
         ============================================================ --}}
    @if($resume->educations->count())

        <div class="p-8 border-b">

            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">
                Education
            </h2>

            <div class="mt-5 space-y-5">

                @foreach($resume->educations as $education)

                    <div>

                        {{-- Degree --}}
                        <h3 class="font-semibold text-gray-900">
                            {{ $education->degree }}
                        </h3>

                        {{-- Institution --}}
                        <p class="text-sm text-blue-600">
                            {{ $education->institution }}
                        </p>

                        {{-- Location --}}
                        @if($education->location)

                            <p class="text-xs text-gray-500 mt-1">
                                {{ $education->location }}
                            </p>

                        @endif

                        {{-- Education dates --}}
                        @if($education->start_date || $education->end_date)

                            <p class="text-xs text-gray-500 mt-1">

                                @if($education->start_date)
                                    {{ $education->start_date->format('M Y') }}
                                @endif

                                @if($education->end_date)

                                    – {{ $education->end_date->format('M Y') }}

                                @elseif($education->is_current)

                                    – Present

                                @endif

                            </p>

                        @endif

                        {{-- Education description --}}
                        @if($education->description)

                            <p class="text-sm text-gray-600 mt-2 leading-6 whitespace-pre-line">
                                {{ $education->description }}
                            </p>

                        @endif

                    </div>

                @endforeach

            </div>

        </div>

    @endif


    {{-- ============================================================
         SKILLS
         ============================================================ --}}
    @if($resume->skills->count())

        <div class="p-8 border-b">

            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">
                Skills
            </h2>

            <div class="flex flex-wrap gap-2 mt-4">

                @foreach($resume->skills as $skill)

                    <span class="px-3 py-1 bg-gray-100 rounded-md text-xs text-gray-700">

                        {{ $skill->name }}

                        @if($skill->level)
                            <span class="text-gray-400">
                                · {{ $skill->level }}
                            </span>
                        @endif

                    </span>

                @endforeach

            </div>

        </div>

    @endif


    {{-- ============================================================
         LANGUAGES
         ============================================================ --}}
    @if($resume->languages->count())

        <div class="p-8 border-b">

            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">
                Languages
            </h2>

            <div class="mt-4 space-y-2">

                @foreach($resume->languages as $language)

                    <div class="flex justify-between text-sm">

                        <span class="text-gray-700">
                            {{ $language->name }}
                        </span>

                        <span class="text-gray-500">
                            {{ $language->level }}
                        </span>

                    </div>

                @endforeach

            </div>

        </div>

    @endif


    {{-- ============================================================
         CUSTOM SECTIONS
         ============================================================ --}}
    @if($resume->customSections->count())

        @foreach($resume->customSections as $section)

            <div class="p-8 border-b">

                {{-- Custom section title --}}
                <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">
                    {{ $section->title }}
                </h2>


                {{-- Custom section items --}}
                @if($section->items->count())

                    <div class="mt-5 space-y-5">

                        @foreach($section->items as $item)

                            <div>

                                {{-- Item title --}}
                                @if($item->title)

                                    <h3 class="font-semibold text-gray-900">
                                        {{ $item->title }}
                                    </h3>

                                @endif


                                {{-- Item content --}}
                                @if($item->content)

                                    <p class="text-sm text-gray-600 mt-2 leading-6 whitespace-pre-line">
                                        {{ $item->content }}
                                    </p>

                                @endif

                            </div>

                        @endforeach

                    </div>

                @else

                    {{-- Message when the section has no items --}}
                    <p class="text-sm text-gray-400 mt-4">
                        No content added yet.
                    </p>

                @endif

            </div>

        @endforeach

    @endif


    {{-- ============================================================
         EMPTY CV MESSAGE
         ============================================================ --}}
    @if(
        !$resume->personalInformation &&
        !$resume->experiences->count() &&
        !$resume->educations->count() &&
        !$resume->skills->count() &&
        !$resume->languages->count() &&
        !$resume->customSections->count()
    )

        <div class="p-8 text-center">

            <p class="text-sm text-gray-400">
                Start adding information to build your CV.
            </p>

        </div>

    @endif

</div>

