<x-app-layout>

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
                            Education
                        </h1>

                        <p class="text-sm text-gray-500 mt-1">
                            Add your academic background.
                        </p>

                    </div>

                   
                </div>

            </div>

        </div>


        {{-- Progress --}}
        <div class="bg-white border-b">

            <div class="max-w-7xl mx-auto px-6">

                <div class="flex items-center gap-8 py-4 text-sm overflow-x-auto">

                    <a
                        href="{{ route('resumes.builder.personal', $resume) }}"
                        class="text-gray-500 hover:text-blue-600 whitespace-nowrap"
                    >
                        1. Personal
                    </a>

                    <a
                        href="{{ route('resumes.builder.experiences', $resume) }}"
                        class="text-gray-500 hover:text-blue-600 whitespace-nowrap"
                    >
                        2. Experience
                    </a>

                    <span class="font-semibold text-blue-600 whitespace-nowrap">
                        3. Education
                    </span>

                    <span class="text-gray-400 whitespace-nowrap">
                        4. Skills
                    </span>

                    <span class="text-gray-400 whitespace-nowrap">
                        5. Languages
                    </span>

                    <span class="text-gray-400 whitespace-nowrap">
                        6. Custom Sections
                    </span>

                </div>

            </div>

        </div>


        {{-- Main --}}
        <div class="max-w-7xl mx-auto px-6 py-8">

            {{-- Success --}}
            @if(session('success'))

                <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-green-700">
                    {{ session('success') }}
                </div>

            @endif


            {{-- Errors --}}
            @if($errors->any())

                <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-red-700">

                    <ul class="list-disc ml-5 text-sm">

                        @foreach($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif


            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">


                {{-- LEFT --}}
                <div class="space-y-6">


                    {{-- Add Education --}}
                    <div class="bg-white rounded-xl shadow-sm border p-6">

                        <h2 class="text-lg font-semibold text-gray-900">
                            Add Education
                        </h2>

                        <p class="text-sm text-gray-500 mt-1 mb-6">
                            Add a degree, certification or academic qualification.
                        </p>


                        <form
                            method="POST"
                            action="{{ route('resumes.builder.educations.store', $resume) }}"
                            class="space-y-5"
                        >

                            @csrf


                            {{-- Degree --}}
                            <div>

                                <label
                                    for="degree"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Degree / Qualification
                                </label>

                                <input
                                    id="degree"
                                    name="degree"
                                    type="text"
                                    value="{{ old('degree') }}"
                                    placeholder="e.g. Master of Computer Science"
                                    required
                                    class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            {{-- Institution --}}
                            <div>

                                <label
                                    for="institution"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Institution
                                </label>

                                <input
                                    id="institution"
                                    name="institution"
                                    type="text"
                                    value="{{ old('institution') }}"
                                    placeholder="e.g. ENI-ABT"
                                    required
                                    class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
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
                                    class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            {{-- Dates --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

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
                                        class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                    >

                                </div>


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
                                        class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                    >

                                </div>

                            </div>


                            {{-- Current --}}
                            <div class="flex items-center gap-3">

                                <input
                                    id="is_current"
                                    name="is_current"
                                    type="checkbox"
                                    value="1"
                                    {{ old('is_current') ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                >

                                <label
                                    for="is_current"
                                    class="text-sm text-gray-700"
                                >
                                    I am currently studying here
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
                                    placeholder="Describe your studies, specialization, projects or achievements..."
                                    class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >{{ old('description') }}</textarea>

                            </div>


                            {{-- Submit --}}
                            <div class="flex justify-end">

                                <button
                                    type="submit"
                                    class="inline-flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-lg font-semibold text-sm hover:bg-blue-700"
                                >
                                    Add Education
                                </button>

                            </div>

                        </form>

                    </div>


                    {{-- Existing Education --}}
                    <div class="bg-white rounded-xl shadow-sm border p-6">

                        <h2 class="text-lg font-semibold text-gray-900">
                            Your Education
                        </h2>


                        @if($resume->educations->count())

                            <div class="mt-5 space-y-4">

                                @foreach($resume->educations as $education)

                                    <div class="border rounded-lg p-4">

                                        <div class="flex items-start justify-between gap-4">

                                            <div>

                                                <h3 class="font-semibold text-gray-900">
                                                    {{ $education->degree }}
                                                </h3>

                                                <p class="text-sm text-blue-600">
                                                    {{ $education->institution }}
                                                </p>

                                                @if($education->location)

                                                    <p class="text-xs text-gray-500 mt-1">
                                                        {{ $education->location }}
                                                    </p>

                                                @endif


                                                <p class="text-xs text-gray-500 mt-2">

                                                    @if($education->start_date)
                                                        {{ $education->start_date->format('M Y') }}
                                                    @endif

                                                    @if($education->end_date)

                                                        – {{ $education->end_date->format('M Y') }}

                                                    @elseif($education->is_current)

                                                        – Present

                                                    @endif

                                                </p>

                                            </div>


                                            <form
                                                method="POST"
                                                action="{{ route('resumes.builder.educations.destroy', [$resume, $education]) }}"
                                                onsubmit="return confirm('Delete this education?');"
                                            >

                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="text-sm text-red-600 hover:text-red-800"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>


                                        @if($education->description)

                                            <p class="text-sm text-gray-600 mt-3 leading-6">
                                                {{ $education->description }}
                                            </p>

                                        @endif

                                    </div>

                                @endforeach

                            </div>

                        @else

                            <div class="mt-5 rounded-lg bg-gray-50 p-5 text-sm text-gray-500">
                                No education added yet.
                            </div>

                        @endif

                    </div>

                </div>


                {{-- RIGHT --}}
                <div>

                    <div class="sticky top-6">

                        <div class="mb-3">

                            <h2 class="text-lg font-semibold text-gray-900">
                                CV Preview
                            </h2>

                            <p class="text-sm text-gray-500">
                                Your CV preview will update after saving your education.
                            </p>

                        </div>

                        <x-resume-preview :resume="$resume" />

                    </div>

                </div>


            </div>


            {{-- Navigation --}}
            <div class="mt-10 flex items-center justify-between border-t pt-6">

                {{-- Previous --}}
                <a
                    href="{{ route('resumes.builder.experiences', $resume) }}"
                    class="inline-flex items-center px-5 py-2.5 bg-white border border-gray-300 rounded-lg font-semibold text-sm text-gray-700 hover:bg-gray-50"
                >
                    ← Previous
                </a>


                {{-- Next --}}
                <a
                    href="{{ route('resumes.builder.skills', $resume) }}"
                    class="inline-flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-lg font-semibold text-sm hover:bg-blue-700"
                >
                    Next →
                </a>

            </div>

        </div>

    </div>

</x-app-layout>
