{{-- ============================================================
     ATS FRIENDLY CV TEMPLATE
     ============================================================ --}}

<div class="bg-white mx-auto max-w-4xl px-12 py-10">

    {{-- ========================================================
         HEADER
         ======================================================== --}}

    @if($resume->personalInformation)

        <header class="text-center pb-6 border-b border-gray-300">

            <h1 class="text-3xl font-bold text-gray-900">

                {{ $resume->personalInformation->first_name }}

                {{ $resume->personalInformation->last_name }}

            </h1>


            @if($resume->personalInformation->professional_title)

                <p class="mt-2 text-lg text-gray-700">

                    {{ $resume->personalInformation->professional_title }}

                </p>

            @endif


            <div class="mt-3 text-sm text-gray-600">

                @if($resume->personalInformation->email)

                    {{ $resume->personalInformation->email }}

                @endif


                @if(
                    $resume->personalInformation->email &&
                    $resume->personalInformation->phone
                )

                    |
                    
                @endif


                @if($resume->personalInformation->phone)

                    {{ $resume->personalInformation->phone }}

                @endif


                @if($resume->personalInformation->city)

                    |

                    {{ $resume->personalInformation->city }}

                @endif

            </div>

        </header>

    @endif


    {{-- ========================================================
         PROFESSIONAL SUMMARY
         ======================================================== --}}

    @if(
        $resume->personalInformation &&
        $resume->personalInformation->summary
    )

        <section class="mt-7">

            <h2 class="text-lg font-bold text-gray-900">

                PROFESSIONAL SUMMARY

            </h2>

            <p class="mt-2 text-gray-700 leading-7">

                {{ $resume->personalInformation->summary }}

            </p>

        </section>

    @endif


    {{-- ========================================================
         EXPERIENCE
         ======================================================== --}}

    @if($resume->experiences->count())

        <section class="mt-7">

            <h2 class="text-lg font-bold text-gray-900">

                EXPERIENCE

            </h2>


            <div class="mt-4 space-y-6">

                @foreach($resume->experiences as $experience)

                    <article>

                        <h3 class="font-bold text-gray-900">

                            {{ $experience->job_title }}

                        </h3>


                        <p class="text-gray-700">

                            {{ $experience->company }}

                        </p>


                        <p class="text-sm text-gray-600">

                            @if($experience->start_date)

                                {{ $experience->start_date->format('M Y') }}

                            @endif


                            @if($experience->end_date)

                                -
                                {{ $experience->end_date->format('M Y') }}

                            @elseif($experience->is_current)

                                - Present

                            @endif

                        </p>


                        @if($experience->location)

                            <p class="text-sm text-gray-600">

                                {{ $experience->location }}

                            </p>

                        @endif


                        @if($experience->description)

                            <p class="mt-2 text-gray-700 leading-7">

                                {{ $experience->description }}

                            </p>

                        @endif

                    </article>

                @endforeach

            </div>

        </section>

    @endif


    {{-- ========================================================
         EDUCATION
         ======================================================== --}}

    @if($resume->educations->count())

        <section class="mt-7">

            <h2 class="text-lg font-bold text-gray-900">

                EDUCATION

            </h2>


            <div class="mt-4 space-y-5">

                @foreach($resume->educations as $education)

                    <article>

                        <h3 class="font-bold text-gray-900">

                            {{ $education->degree }}

                        </h3>


                        <p class="text-gray-700">

                            {{ $education->institution }}

                        </p>


                        <p class="text-sm text-gray-600">

                            @if($education->start_date)

                                {{ $education->start_date->format('M Y') }}

                            @endif


                            @if($education->end_date)

                                -
                                {{ $education->end_date->format('M Y') }}

                            @elseif($education->is_current)

                                - Present

                            @endif

                        </p>


                        @if($education->description)

                            <p class="mt-2 text-gray-700">

                                {{ $education->description }}

                            </p>

                        @endif

                    </article>

                @endforeach

            </div>

        </section>

    @endif


    {{-- ========================================================
         SKILLS
         ======================================================== --}}

    @if($resume->skills->count())

        <section class="mt-7">

            <h2 class="text-lg font-bold text-gray-900">

                SKILLS

            </h2>


            <ul class="mt-3 list-disc list-inside space-y-1">

                @foreach($resume->skills as $skill)

                    <li class="text-gray-700">

                        {{ $skill->name }}

                        @if($skill->level)

                            — {{ $skill->level }}

                        @endif

                    </li>

                @endforeach

            </ul>

        </section>

    @endif


    {{-- ========================================================
         LANGUAGES
         ======================================================== --}}

    @if($resume->languages->count())

        <section class="mt-7">

            <h2 class="text-lg font-bold text-gray-900">

                LANGUAGES

            </h2>


            <ul class="mt-3 space-y-1">

                @foreach($resume->languages as $language)

                    <li class="text-gray-700">

                        <strong>
                            {{ $language->name }}
                        </strong>

                        —
                        {{ $language->level }}

                    </li>

                @endforeach

            </ul>

        </section>

    @endif


    {{-- ========================================================
         CUSTOM SECTIONS
         ======================================================== --}}

    @foreach($resume->customSections as $section)

        <section class="mt-7">

            <h2 class="text-lg font-bold text-gray-900">

                {{ strtoupper($section->title) }}

            </h2>


            <div class="mt-3 space-y-4">

                @foreach($section->items as $item)

                    <article>

                        @if($item->title)

                            <h3 class="font-semibold text-gray-900">

                                {{ $item->title }}

                            </h3>

                        @endif


                        @if($item->content)

                            <p class="mt-1 text-gray-700 leading-7">

                                {{ $item->content }}

                            </p>

                        @endif

                    </article>

                @endforeach

            </div>

        </section>

    @endforeach

</div>