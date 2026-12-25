{{-- ============================================================
     PROFESSIONAL CV TEMPLATE
     ============================================================ --}}

<div class="bg-white shadow-xl mx-auto max-w-4xl">

    {{-- ========================================================
         HEADER
         ======================================================== --}}

    <div class="px-10 py-8 border-b-4 border-gray-800">

        @if($resume->personalInformation)

            <h1 class="text-3xl font-bold text-gray-900">

                {{ $resume->personalInformation->first_name }}

                {{ $resume->personalInformation->last_name }}

            </h1>


            @if($resume->personalInformation->professional_title)

                <p class="text-gray-600 text-lg mt-1">

                    {{ $resume->personalInformation->professional_title }}

                </p>

            @endif


            <div class="mt-4 text-sm text-gray-600 space-y-1">

                @if($resume->personalInformation->email)

                    <div>
                        Email:
                        {{ $resume->personalInformation->email }}
                    </div>

                @endif


                @if($resume->personalInformation->phone)

                    <div>
                        Phone:
                        {{ $resume->personalInformation->phone }}
                    </div>

                @endif


                @if($resume->personalInformation->city)

                    <div>

                        Location:
                        {{ $resume->personalInformation->city }}

                        @if($resume->personalInformation->country)

                            ,
                            {{ $resume->personalInformation->country }}

                        @endif

                    </div>

                @endif

            </div>

        @endif

    </div>


    {{-- ========================================================
         MAIN CONTENT
         ======================================================== --}}

    <div class="px-10 py-8">


        {{-- PROFILE --}}

        @if(
            $resume->personalInformation &&
            $resume->personalInformation->summary
        )

            <section class="mb-8">

                <h2 class="text-lg font-bold text-gray-900">

                    PROFESSIONAL PROFILE

                </h2>

                <div class="border-t border-gray-300 mt-2 pt-3">

                    <p class="text-gray-700 leading-7">

                        {{ $resume->personalInformation->summary }}

                    </p>

                </div>

            </section>

        @endif


        {{-- EXPERIENCE --}}

        @if($resume->experiences->count())

            <section class="mb-8">

                <h2 class="text-lg font-bold text-gray-900">

                    PROFESSIONAL EXPERIENCE

                </h2>

                <div class="border-t border-gray-300 mt-2 pt-4 space-y-6">

                    @foreach($resume->experiences as $experience)

                        <div>

                            <div class="flex justify-between gap-4">

                                <div>

                                    <h3 class="font-bold text-gray-900">

                                        {{ $experience->job_title }}

                                    </h3>

                                    <p class="text-gray-600">

                                        {{ $experience->company }}

                                    </p>

                                </div>


                                <div class="text-sm text-gray-500 text-right">

                                    @if($experience->start_date)

                                        {{ $experience->start_date->format('M Y') }}

                                    @endif

                                    @if($experience->end_date)

                                        –
                                        {{ $experience->end_date->format('M Y') }}

                                    @elseif($experience->is_current)

                                        – Present

                                    @endif

                                </div>

                            </div>


                            @if($experience->location)

                                <p class="text-sm text-gray-500 mt-1">

                                    {{ $experience->location }}

                                </p>

                            @endif


                            @if($experience->description)

                                <p class="mt-3 text-gray-700 leading-7">

                                    {{ $experience->description }}

                                </p>

                            @endif

                        </div>

                    @endforeach

                </div>

            </section>

        @endif


        {{-- EDUCATION --}}

        @if($resume->educations->count())

            <section class="mb-8">

                <h2 class="text-lg font-bold text-gray-900">

                    EDUCATION

                </h2>

                <div class="border-t border-gray-300 mt-2 pt-4 space-y-5">

                    @foreach($resume->educations as $education)

                        <div>

                            <h3 class="font-bold text-gray-900">

                                {{ $education->degree }}

                            </h3>

                            <p class="text-gray-600">

                                {{ $education->institution }}

                            </p>


                            <p class="text-sm text-gray-500">

                                @if($education->start_date)

                                    {{ $education->start_date->format('M Y') }}

                                @endif

                                @if($education->end_date)

                                    –
                                    {{ $education->end_date->format('M Y') }}

                                @elseif($education->is_current)

                                    – Present

                                @endif

                            </p>


                            @if($education->description)

                                <p class="mt-2 text-gray-700">

                                    {{ $education->description }}

                                </p>

                            @endif

                        </div>

                    @endforeach

                </div>

            </section>

        @endif


        {{-- SKILLS --}}

        @if($resume->skills->count())

            <section class="mb-8">

                <h2 class="text-lg font-bold text-gray-900">

                    SKILLS

                </h2>

                <div class="border-t border-gray-300 mt-2 pt-4">

                    <div class="flex flex-wrap gap-2">

                        @foreach($resume->skills as $skill)

                            <span class="px-3 py-1 bg-gray-100
                                         border border-gray-300
                                         text-sm text-gray-800">

                                {{ $skill->name }}

                                @if($skill->level)
                                    — {{ $skill->level }}
                                @endif

                            </span>

                        @endforeach

                    </div>

                </div>

            </section>

        @endif


        {{-- LANGUAGES --}}

        @if($resume->languages->count())

            <section class="mb-8">

                <h2 class="text-lg font-bold text-gray-900">

                    LANGUAGES

                </h2>

                <div class="border-t border-gray-300 mt-2 pt-4">

                    <div class="grid grid-cols-2 gap-3">

                        @foreach($resume->languages as $language)

                            <div>

                                <strong>
                                    {{ $language->name }}
                                </strong>

                                <span class="text-gray-500">

                                    —
                                    {{ $language->level }}

                                </span>

                            </div>

                        @endforeach

                    </div>

                </div>

            </section>

        @endif


        {{-- CUSTOM SECTIONS --}}

        @foreach($resume->customSections as $section)

            <section class="mb-8">

                <h2 class="text-lg font-bold text-gray-900">

                    {{ strtoupper($section->title) }}

                </h2>

                <div class="border-t border-gray-300 mt-2 pt-4 space-y-4">

                    @foreach($section->items as $item)

                        <div>

                            @if($item->title)

                                <h3 class="font-semibold text-gray-900">

                                    {{ $item->title }}

                                </h3>

                            @endif


                            @if($item->content)

                                <p class="mt-2 text-gray-700 leading-7">

                                    {{ $item->content }}

                                </p>

                            @endif

                        </div>

                    @endforeach

                </div>

            </section>

        @endforeach

    </div>

</div>