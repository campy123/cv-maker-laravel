{{-- ============================================================
     MODERN CV TEMPLATE
     ============================================================ --}}

<div class="bg-white shadow-xl mx-auto max-w-4xl">

    {{-- ========================================================
         HEADER
         ======================================================== --}}

    <div class="bg-gray-900 text-white px-10 py-10">

        @if($resume->personalInformation)

            <h1 class="text-4xl font-bold tracking-tight">

                {{ $resume->personalInformation->first_name }}

                {{ $resume->personalInformation->last_name }}

            </h1>


            @if($resume->personalInformation->professional_title)

                <p class="text-lg text-blue-300 mt-2">

                    {{ $resume->personalInformation->professional_title }}

                </p>

            @endif


            {{-- Contact information --}}

            <div class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-300">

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


                @if($resume->personalInformation->city)

                    <span>

                        {{ $resume->personalInformation->city }}

                        @if($resume->personalInformation->country)
                            , {{ $resume->personalInformation->country }}
                        @endif

                    </span>

                @endif

            </div>

        @endif

    </div>


    {{-- ========================================================
         CONTENT
         ======================================================== --}}

    <div class="p-10">


        {{-- ====================================================
             SUMMARY
             ==================================================== --}}

        @if(
            $resume->personalInformation &&
            $resume->personalInformation->summary
        )

            <section class="mb-10">

                <h2 class="text-sm font-bold uppercase
                           tracking-widest text-gray-900
                           border-b border-gray-200 pb-2">

                    Profile

                </h2>

                <p class="mt-4 text-gray-700 leading-7">

                    {{ $resume->personalInformation->summary }}

                </p>

            </section>

        @endif


        {{-- ====================================================
             EXPERIENCE
             ==================================================== --}}

        @if($resume->experiences->count())

            <section class="mb-10">

                <h2 class="text-sm font-bold uppercase
                           tracking-widest text-gray-900
                           border-b border-gray-200 pb-2">

                    Experience

                </h2>


                <div class="mt-5 space-y-7">

                    @foreach($resume->experiences as $experience)

                        <div>

                            <h3 class="text-lg font-semibold text-gray-900">

                                {{ $experience->job_title }}

                            </h3>


                            <p class="text-blue-600 font-medium">

                                {{ $experience->company }}

                            </p>


                            @if($experience->location)

                                <p class="text-sm text-gray-500">

                                    {{ $experience->location }}

                                </p>

                            @endif


                            <p class="text-sm text-gray-500 mt-1">

                                @if($experience->start_date)

                                    {{ $experience->start_date->format('M Y') }}

                                @endif


                                @if($experience->end_date)

                                    –
                                    {{ $experience->end_date->format('M Y') }}

                                @elseif($experience->is_current)

                                    – Present

                                @endif

                            </p>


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


        {{-- ====================================================
             EDUCATION
             ==================================================== --}}

        @if($resume->educations->count())

            <section class="mb-10">

                <h2 class="text-sm font-bold uppercase
                           tracking-widest text-gray-900
                           border-b border-gray-200 pb-2">

                    Education

                </h2>


                <div class="mt-5 space-y-6">

                    @foreach($resume->educations as $education)

                        <div>

                            <h3 class="text-lg font-semibold text-gray-900">

                                {{ $education->degree }}

                            </h3>


                            <p class="text-blue-600 font-medium">

                                {{ $education->institution }}

                            </p>


                            @if($education->location)

                                <p class="text-sm text-gray-500">

                                    {{ $education->location }}

                                </p>

                            @endif


                            @if(
                                $education->start_date ||
                                $education->end_date
                            )

                                <p class="text-sm text-gray-500 mt-1">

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

                            @endif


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


        {{-- ====================================================
             SKILLS
             ==================================================== --}}

        @if($resume->skills->count())

            <section class="mb-10">

                <h2 class="text-sm font-bold uppercase
                           tracking-widest text-gray-900
                           border-b border-gray-200 pb-2">

                    Skills

                </h2>


                <div class="mt-5 grid grid-cols-1
                            sm:grid-cols-2 gap-4">

                    @foreach($resume->skills as $skill)

                        <div>

                            <p class="font-medium text-gray-900">

                                {{ $skill->name }}

                            </p>


                            @if($skill->level)

                                <p class="text-sm text-gray-500">

                                    {{ $skill->level }}

                                </p>

                            @endif

                        </div>

                    @endforeach

                </div>

            </section>

        @endif


        {{-- ====================================================
             LANGUAGES
             ==================================================== --}}

        @if($resume->languages->count())

            <section class="mb-10">

                <h2 class="text-sm font-bold uppercase
                           tracking-widest text-gray-900
                           border-b border-gray-200 pb-2">

                    Languages

                </h2>


                <div class="mt-5 grid grid-cols-1
                            sm:grid-cols-2 gap-4">

                    @foreach($resume->languages as $language)

                        <div>

                            <p class="font-medium text-gray-900">

                                {{ $language->name }}

                            </p>


                            <p class="text-sm text-gray-500">

                                {{ $language->level }}

                            </p>

                        </div>

                    @endforeach

                </div>

            </section>

        @endif


        {{-- ====================================================
             CUSTOM SECTIONS
             ==================================================== --}}

        @if($resume->customSections->count())

            @foreach($resume->customSections as $section)

                <section class="mb-10">

                    <h2 class="text-sm font-bold uppercase
                               tracking-widest text-gray-900
                               border-b border-gray-200 pb-2">

                        {{ $section->title }}

                    </h2>


                    <div class="mt-5 space-y-5">

                        @foreach($section->items as $item)

                            <div>

                                @if($item->title)

                                    <h3 class="font-semibold text-gray-900">

                                        {{ $item->title }}

                                    </h3>

                                @endif


                                @if($item->content)

                                    <p class="mt-2 text-gray-700
                                              leading-7">

                                        {{ $item->content }}

                                    </p>

                                @endif

                            </div>

                        @endforeach

                    </div>

                </section>

            @endforeach

        @endif


    </div>

</div>