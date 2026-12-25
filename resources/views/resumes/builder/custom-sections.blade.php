{{-- =========================================================
     CUSTOM SECTIONS BUILDER
     This page allows the user to:
     - Create custom CV sections
     - Add items inside each section
     - Delete sections
     - Delete items
     - See the CV preview on the right
========================================================= --}}

<x-app-layout>

    {{-- Page header --}}
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Custom Sections
        </h2>
    </x-slot>

    {{-- Navigation du CV Builder --}}
    <x-builder-navigation :resume="$resume" />

    <div class="min-h-screen bg-gray-100">

        <div class="py-8">

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                {{-- =================================================
                     PAGE TITLE
                ================================================== --}}
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6">

                    <div class="flex items-center justify-between gap-4">

                        <div>
                            <p class="text-sm text-gray-500">
                                CV Builder
                            </p>

                            <h1 class="text-2xl font-bold text-gray-900">
                                Custom Sections
                            </h1>

                            <p class="text-sm text-gray-500 mt-1">
                                Add additional sections to your CV.
                            </p>
                        </div>

                        
                    </div>

                </div>


                {{-- Success message --}}
                @if (session('success'))
                    <div class="mb-6 bg-green-100 border border-green-200
                                text-green-800 px-4 py-3 rounded-lg">
                        {{ session('success') }}
                    </div>
                @endif


                {{-- Validation errors --}}
                @if ($errors->any())
                    <div class="mb-6 bg-red-100 border border-red-200
                                text-red-800 px-4 py-3 rounded-lg">

                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>

                    </div>
                @endif


                {{-- =================================================
                     BUILDER PROGRESS
                ================================================== --}}
                <div class="bg-white rounded-xl shadow-sm p-4 mb-6">

                    <div class="flex flex-wrap gap-2 text-sm">

                        {{-- Personal --}}
                        <a
                            href="{{ route('resumes.builder.personal', $resume) }}"
                            class="px-3 py-2 rounded-lg bg-gray-100
                                   hover:bg-gray-200"
                        >
                            1. Personal
                        </a>


                        {{-- Experience --}}
                        <a
                            href="{{ route('resumes.builder.experiences', $resume) }}"
                            class="px-3 py-2 rounded-lg bg-gray-100
                                   hover:bg-gray-200"
                        >
                            2. Experience
                        </a>


                        {{-- Education --}}
                        <a
                            href="{{ route('resumes.builder.educations', $resume) }}"
                            class="px-3 py-2 rounded-lg bg-gray-100
                                   hover:bg-gray-200"
                        >
                            3. Education
                        </a>


                        {{-- Skills --}}
                        <a
                            href="{{ route('resumes.builder.skills', $resume) }}"
                            class="px-3 py-2 rounded-lg bg-gray-100
                                   hover:bg-gray-200"
                        >
                            4. Skills
                        </a>


                        {{-- Languages --}}
                        <a
                            href="{{ route('resumes.builder.languages', $resume) }}"
                            class="px-3 py-2 rounded-lg bg-gray-100
                                   hover:bg-gray-200"
                        >
                            5. Languages
                        </a>


                        {{-- Current step --}}
                        <span
                            class="px-3 py-2 rounded-lg bg-indigo-600
                                   text-white font-medium"
                        >
                            6. Custom Sections
                        </span>


                        {{-- Templates --}}
                        <span
                            class="px-3 py-2 rounded-lg bg-gray-100
                                   text-gray-500"
                        >
                            7. Template
                        </span>

                    </div>

                </div>


                {{-- =================================================
                     TWO-COLUMN LAYOUT
                     Left  = Editor
                     Right = CV Preview
                ================================================== --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">


                    {{-- =================================================
                         LEFT SIDE - CUSTOM SECTION EDITOR
                    ================================================== --}}
                    <div>

                        {{-- Add new section --}}
                        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">

                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                Add a Custom Section
                            </h3>

                            <p class="text-sm text-gray-500 mb-5">
                                Add sections such as Certifications,
                                Projects, Hobbies, References, Awards, etc.
                            </p>


                            <form
                                method="POST"
                                action="{{ route(
                                    'resumes.builder.custom-sections.store',
                                    $resume
                                ) }}"
                            >

                                @csrf


                                {{-- Section title --}}
                                <label
                                    for="section_title"
                                    class="block text-sm font-medium
                                           text-gray-700 mb-2"
                                >
                                    Section title
                                </label>


                                <input
                                    id="section_title"
                                    type="text"
                                    name="title"
                                    placeholder="Example: Certifications"
                                    required
                                    class="w-full rounded-lg border-gray-300
                                           focus:border-indigo-500
                                           focus:ring-indigo-500"
                                >


                                {{-- Submit button --}}
                                <button
                                    type="submit"
                                    class="mt-4 bg-indigo-600 text-white
                                           px-5 py-2.5 rounded-lg
                                           hover:bg-indigo-700"
                                >
                                    + Add Section
                                </button>

                            </form>

                        </div>


                        {{-- =================================================
                             EXISTING CUSTOM SECTIONS
                        ================================================== --}}
                        @forelse ($resume->customSections as $section)

                            <div class="bg-white rounded-xl shadow-sm
                                        p-6 mb-6">


                                {{-- Section header --}}
                                <div class="flex items-center
                                            justify-between gap-4">

                                    <h3 class="text-xl font-semibold
                                               text-gray-900">
                                        {{ $section->title }}
                                    </h3>


                                    {{-- Delete section --}}
                                    <form
                                        method="POST"
                                        action="{{ route(
                                            'resumes.builder.custom-sections.destroy',
                                            [$resume, $section]
                                        ) }}"
                                    >

                                        @csrf

                                        @method('DELETE')


                                        <button
                                            type="submit"
                                            onclick="return confirm(
                                                'Delete this section?'
                                            )"
                                            class="text-sm text-red-600
                                                   hover:text-red-800"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>


                                {{-- =================================================
                                     SECTION ITEMS
                                ================================================== --}}
                                <div class="mt-6">

                                    <h4 class="font-medium text-gray-800 mb-3">
                                        Items
                                    </h4>


                                    @forelse ($section->items as $item)

                                        <div
                                            class="border border-gray-200
                                                   rounded-lg p-4 mb-3"
                                        >

                                            <div class="flex justify-between
                                                        items-start gap-4">

                                                <div>

                                                    {{-- Item title --}}
                                                    <h5
                                                        class="font-semibold
                                                               text-gray-900"
                                                    >
                                                        {{ $item->title }}
                                                    </h5>


                                                    {{-- Item content --}}
                                                    @if ($item->content)

                                                        <p
                                                            class="text-sm
                                                                   text-gray-600
                                                                   mt-2 whitespace-pre-line"
                                                        >
                                                            {{ $item->content }}
                                                        </p>

                                                    @endif

                                                </div>


                                                {{-- Delete item --}}
                                                <form
                                                    method="POST"
                                                    action="{{ route(
                                                        'resumes.builder.custom-sections.items.destroy',
                                                        [
                                                            $resume,
                                                            $section,
                                                            $item
                                                        ]
                                                    ) }}"
                                                >

                                                    @csrf

                                                    @method('DELETE')


                                                    <button
                                                        type="submit"
                                                        onclick="return confirm(
                                                            'Delete this item?'
                                                        )"
                                                        class="text-xs
                                                               text-red-600
                                                               hover:text-red-800"
                                                    >
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>

                                        </div>

                                    @empty

                                        <p class="text-sm text-gray-500">
                                            No items in this section yet.
                                        </p>

                                    @endforelse

                                </div>


                                {{-- =================================================
                                     ADD ITEM FORM
                                ================================================== --}}
                                <div
                                    class="border-t border-gray-200
                                           mt-6 pt-6"
                                >

                                    <h4 class="font-medium text-gray-800 mb-4">
                                        Add an Item
                                    </h4>


                                    <form
                                        method="POST"
                                        action="{{ route(
                                            'resumes.builder.custom-sections.items.store',
                                            [$resume, $section]
                                        ) }}"
                                    >

                                        @csrf


                                        {{-- Item title --}}
                                        <input
                                            type="text"
                                            name="title"
                                            placeholder="Item title"
                                            required
                                            class="w-full rounded-lg
                                                   border-gray-300 mb-3
                                                   focus:border-indigo-500
                                                   focus:ring-indigo-500"
                                        >


                                        {{-- Item content --}}
                                        <textarea
                                            name="content"
                                            rows="3"
                                            placeholder="Description / Content"
                                            class="w-full rounded-lg
                                                   border-gray-300
                                                   focus:border-indigo-500
                                                   focus:ring-indigo-500"
                                        ></textarea>


                                        {{-- Add item --}}
                                        <button
                                            type="submit"
                                            class="mt-3 bg-gray-900
                                                   text-white px-4 py-2
                                                   rounded-lg
                                                   hover:bg-gray-800"
                                        >
                                            + Add Item
                                        </button>

                                    </form>

                                </div>

                            </div>

                        @empty

                            {{-- No sections --}}
                            <div
                                class="bg-white rounded-xl shadow-sm
                                       p-8 text-center"
                            >

                                <h3
                                    class="text-lg font-semibold
                                           text-gray-900"
                                >
                                    No Custom Sections Yet
                                </h3>


                                <p class="text-gray-500 mt-2">
                                    Add your first custom section above.
                                </p>

                            </div>

                        @endforelse

                    </div>


                    {{-- =================================================
                         RIGHT SIDE - CV PREVIEW
                    ================================================== --}}
                    <div>

                        {{-- Sticky preview on desktop --}}
                        <div class="lg:sticky lg:top-6">

                            <div class="mb-3">

                                <h3 class="text-lg font-semibold
                                           text-gray-900">
                                    CV Preview
                                </h3>

                                <p class="text-sm text-gray-500">
                                    Your CV preview updates with your data.
                                </p>

                            </div>


                            {{-- Existing reusable CV preview component --}}
                            <x-resume-preview
                                :resume="$resume"
                            />

                        </div>

                    </div>

                </div>


                {{-- =================================================
                     NAVIGATION
                ================================================== --}}
                <div
                    class="mt-8 flex flex-wrap justify-between
                           items-center gap-4"
                >

                    {{-- Previous step --}}
                    <a
                        href="{{ route(
                            'resumes.builder.languages',
                            $resume
                        ) }}"
                        class="bg-white border border-gray-300
                               text-gray-700 px-6 py-3 rounded-lg
                               hover:bg-gray-50"
                    >
                        ← Previous: Languages
                    </a>


                    {{-- Next step --}}
                    <a
                        href="{{ route(
                            'resumes.templates',
                            $resume
                        ) }}"
                        class="bg-indigo-600 text-white
                               px-6 py-3 rounded-lg
                               hover:bg-indigo-700"
                    >
                        Next: Template →
                    </a>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>