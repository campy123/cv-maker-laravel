<x-app-layout>

    {{-- Navigation principale du CV Builder --}}
    <x-builder-navigation :resume="$resume" />

    <div class="min-h-screen bg-gray-100">

        {{-- Header --}}
        <div class="bg-white border-b">

            <div class="max-w-7xl mx-auto px-6 py-6">

                <div class="flex items-center justify-between">

                    <div>

                        <p class="text-sm text-gray-500">
                            CV Builder
                        </p>

                        <h1 class="text-2xl font-bold text-gray-900">
                            Experience
                        </h1>

                        <p class="text-sm text-gray-500 mt-1">
                            Add your professional experience.
                        </p>

                    </div>

                   
                </div>

            </div>

        </div>


        {{-- Progress --}}
        <div class="bg-white border-b">

            <div class="max-w-7xl mx-auto px-6">

                <div class="flex items-center gap-8 py-4 text-sm">

                    {{-- Personal --}}
                    <a
                        href="{{ route('resumes.builder.personal', $resume) }}"
                        class="text-gray-500 hover:text-blue-600"
                    >
                        1. Personal
                    </a>

                    {{-- Current step --}}
                    <span class="font-semibold text-blue-600">
                        2. Experience
                    </span>

                    {{-- Next steps --}}
                    <span class="text-gray-400">
                        3. Education
                    </span>

                    <span class="text-gray-400">
                        4. Skills
                    </span>

                    <span class="text-gray-400">
                        5. Languages
                    </span>

                    <span class="text-gray-400">
                        6. Custom Sections
                    </span>

                </div>

            </div>

        </div>


        {{-- Main --}}
        <div class="max-w-7xl mx-auto px-6 py-8">

            {{-- Success message --}}
            @if(session('success'))

                <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-green-700">
                    {{ session('success') }}
                </div>

            @endif


            {{-- Validation errors --}}
            @if($errors->any())

                <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-red-700">

                    <ul class="list-disc ml-5 text-sm">

                        @foreach($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            @endif


            {{-- ============================================================
                 CONTENT
                 ============================================================ --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">


                {{-- ============================================================
                     LEFT : FORM + EXPERIENCES
                     ============================================================ --}}
                <div class="space-y-6">


                    {{-- Add experience --}}
                    <div class="bg-white rounded-xl shadow-sm border p-6">

                        <h2 class="text-lg font-semibold text-gray-900">
                            Add Experience
                        </h2>

                        <p class="text-sm text-gray-500 mt-1 mb-6">
                            Add a professional position to your CV.
                        </p>


                        {{-- Experience form --}}
                        <form
                            method="POST"
                            action="{{ route('resumes.builder.experiences.store', $resume) }}"
                            class="space-y-5"
                        >

                            @csrf


                            {{-- Job title --}}
                            <div>

                                <label
                                    for="job_title"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Job Title
                                </label>

                                <input
                                    id="job_title"
                                    name="job_title"
                                    type="text"
                                    value="{{ old('job_title') }}"
                                    placeholder="e.g. Data Analyst"
                                    required
                                    class="mt-1 block w-full rounded-lg border-gray-300
                                           focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            {{-- Company --}}
                            <div>

                                <label
                                    for="company"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Company
                                </label>

                                <input
                                    id="company"
                                    name="company"
                                    type="text"
                                    value="{{ old('company') }}"
                                    placeholder="e.g. Huawei"
                                    required
                                    class="mt-1 block w-full rounded-lg border-gray-300
                                           focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            {{-- Location --}}
                            <div>

                                <label
                                    for="location"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Location
                                </label>

                                <input
                                    id="location"
                                    name="location"
                                    type="text"
                                    value="{{ old('location') }}"
                                    placeholder="e.g. Bamako, Mali"
                                    class="mt-1 block w-full rounded-lg border-gray-300
                                           focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            {{-- Dates --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                {{-- Start date --}}
                                <div>

                                    <label
                                        for="start_date"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Start Date
                                    </label>

                                    <input
                                        id="start_date"
                                        name="start_date"
                                        type="date"
                                        value="{{ old('start_date') }}"
                                        class="mt-1 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                    >

                                </div>


                                {{-- End date --}}
                                <div>

                                    <label
                                        for="end_date"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        End Date
                                    </label>

                                    <input
                                        id="end_date"
                                        name="end_date"
                                        type="date"
                                        value="{{ old('end_date') }}"
                                        class="mt-1 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                    >

                                </div>

                            </div>


                            {{-- Current position --}}
                            <div class="flex items-center gap-3">

                                <input
                                    id="is_current"
                                    name="is_current"
                                    type="checkbox"
                                    value="1"
                                    {{ old('is_current') ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-blue-600
                                           focus:ring-blue-500"
                                >

                                <label
                                    for="is_current"
                                    class="text-sm text-gray-700"
                                >
                                    I currently work here
                                </label>

                            </div>


                            {{-- Description --}}
                            <div>

                                <label
                                    for="description"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Description
                                </label>

                                <textarea
                                    id="description"
                                    name="description"
                                    rows="6"
                                    placeholder="Describe your responsibilities, achievements and technologies used..."
                                    class="mt-1 block w-full rounded-lg border-gray-300
                                           focus:border-blue-500 focus:ring-blue-500"
                                >{{ old('description') }}</textarea>

                            </div>


                            {{-- Submit --}}
                            <div class="flex justify-end">

                                <button
                                    type="submit"
                                    class="inline-flex items-center px-5 py-2.5
                                           bg-blue-600 text-white rounded-lg
                                           font-semibold text-sm
                                           hover:bg-blue-700 transition"
                                >
                                    Add Experience
                                </button>

                            </div>

                        </form>

                    </div>


                    {{-- ============================================================
                         EXISTING EXPERIENCES
                         ============================================================ --}}
                    <div class="bg-white rounded-xl shadow-sm border p-6">

                        <h2 class="text-lg font-semibold text-gray-900">
                            Your Experiences
                        </h2>


                        @if($resume->experiences->count())

                            <div class="mt-5 space-y-4">

                                @foreach($resume->experiences as $experience)

                                    {{-- Experience card --}}
                                    <div class="border rounded-lg p-4">

                                        <div class="flex items-start justify-between gap-4">

                                            <div>

                                                {{-- Job title --}}
                                                <h3 class="font-semibold text-gray-900">
                                                    {{ $experience->job_title }}
                                                </h3>

                                                {{-- Company --}}
                                                <p class="text-sm text-blue-600">
                                                    {{ $experience->company }}
                                                </p>

                                                {{-- Location --}}
                                                @if($experience->location)

                                                    <p class="text-xs text-gray-500 mt-1">
                                                        {{ $experience->location }}
                                                    </p>

                                                @endif

                                                {{-- Dates --}}
                                                <p class="text-xs text-gray-500 mt-2">

                                                    @if($experience->start_date)

                                                        {{ $experience->start_date->format('M Y') }}

                                                    @endif

                                                    @if($experience->end_date)

                                                        – {{ $experience->end_date->format('M Y') }}

                                                    @elseif($experience->is_current)

                                                        – Present

                                                    @endif

                                                </p>

                                            </div>


                                            {{-- Delete experience --}}
                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'resumes.builder.experiences.destroy',
                                                    [$resume, $experience]
                                                ) }}"
                                                onsubmit="return confirm('Delete this experience?');"
                                            >

                                                @csrf

                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="text-sm text-red-600
                                                           hover:text-red-800"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>


                                        {{-- Experience description --}}
                                        @if($experience->description)

                                            <p class="text-sm text-gray-600 mt-3 leading-6">
                                                {{ $experience->description }}
                                            </p>

                                        @endif

                                    </div>

                                @endforeach

                            </div>

                        @else

                            {{-- No experience --}}
                            <div class="mt-5 rounded-lg bg-gray-50 p-5 text-sm text-gray-500">
                                No experience added yet.
                            </div>

                        @endif

                    </div>

                </div>


                {{-- ============================================================
                     RIGHT : CV PREVIEW
                     ============================================================ --}}
                <div>

                    <div class="sticky top-6">

                        <div class="mb-3">

                            <h2 class="text-lg font-semibold text-gray-900">
                                CV Preview
                            </h2>

                            <p class="text-sm text-gray-500">
                                Your CV preview will update after saving your experience.
                            </p>

                        </div>

                        {{-- CV preview component --}}
                        <x-resume-preview :resume="$resume" />

                    </div>

                </div>

            </div>


            {{-- ============================================================
                 BUILDER NAVIGATION
                 ============================================================ --}}
            <div class="mt-8">

                <x-builder-actions
                    :resume="$resume"
                    :previous="'resumes.builder.personal'"
                    :next="'resumes.builder.educations'"
                    next-text="Next →"
                />

            </div>

        </div>

    </div>

</x-app-layout>