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
                            Skills
                        </h1>

                        <p class="text-sm text-gray-500 mt-1">
                            Add your professional and technical skills.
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

                    <a
                        href="{{ route('resumes.builder.educations', $resume) }}"
                        class="text-gray-500 hover:text-blue-600 whitespace-nowrap"
                    >
                        3. Education
                    </a>

                    <span class="font-semibold text-blue-600 whitespace-nowrap">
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


                    {{-- Add Skill --}}
                    <div class="bg-white rounded-xl shadow-sm border p-6">

                        <h2 class="text-lg font-semibold text-gray-900">
                            Add Skill
                        </h2>

                        <p class="text-sm text-gray-500 mt-1 mb-6">
                            Add a skill that you want to display on your CV.
                        </p>


                        <form
                            method="POST"
                            action="{{ route('resumes.builder.skills.store', $resume) }}"
                            class="space-y-5"
                        >

                            @csrf


                            {{-- Name --}}
                            <div>

                                <label
                                    for="name"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Skill Name
                                </label>

                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name') }}"
                                    placeholder="e.g. Laravel"
                                    required
                                    class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            {{-- Category --}}
                            <div>

                                <label
                                    for="category"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Category
                                </label>

                                <input
                                    id="category"
                                    name="category"
                                    type="text"
                                    value="{{ old('category') }}"
                                    placeholder="e.g. Backend Development"
                                    class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                            </div>


                            {{-- Level --}}
                            <div>

                                <label
                                    for="level"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Level
                                </label>

                                <select
                                    id="level"
                                    name="level"
                                    class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                >

                                    <option value="">
                                        Select level
                                    </option>

                                    <option
                                        value="Débutant"
                                        {{ old('level') === 'Débutant' ? 'selected' : '' }}
                                    >
                                        Débutant
                                    </option>

                                    <option
                                        value="Intermédiaire"
                                        {{ old('level') === 'Intermédiaire' ? 'selected' : '' }}
                                    >
                                        Intermédiaire
                                    </option>

                                    <option
                                        value="Avancé"
                                        {{ old('level') === 'Avancé' ? 'selected' : '' }}
                                    >
                                        Avancé
                                    </option>

                                    <option
                                        value="Expert"
                                        {{ old('level') === 'Expert' ? 'selected' : '' }}
                                    >
                                        Expert
                                    </option>

                                </select>

                            </div>


                            {{-- Submit --}}
                            <div class="flex justify-end">

                                <button
                                    type="submit"
                                    class="inline-flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-lg font-semibold text-sm hover:bg-blue-700"
                                >
                                    Add Skill
                                </button>

                            </div>

                        </form>

                    </div>


                    {{-- Existing Skills --}}
                    <div class="bg-white rounded-xl shadow-sm border p-6">

                        <h2 class="text-lg font-semibold text-gray-900">
                            Your Skills
                        </h2>


                        @if($resume->skills->count())

                            <div class="mt-5 space-y-3">

                                @foreach($resume->skills as $skill)

                                    <div class="border rounded-lg p-4">

                                        <div class="flex items-start justify-between gap-4">

                                            <div>

                                                <h3 class="font-semibold text-gray-900">
                                                    {{ $skill->name }}
                                                </h3>

                                                @if($skill->category)

                                                    <p class="text-xs text-gray-500 mt-1">
                                                        {{ $skill->category }}
                                                    </p>

                                                @endif

                                                @if($skill->level)

                                                    <p class="text-xs text-blue-600 mt-1">
                                                        {{ $skill->level }}
                                                    </p>

                                                @endif

                                            </div>


                                            <form
                                                method="POST"
                                                action="{{ route('resumes.builder.skills.destroy', [$resume, $skill]) }}"
                                                onsubmit="return confirm('Delete this skill?');"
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

                                    </div>

                                @endforeach

                            </div>

                        @else

                            <div class="mt-5 rounded-lg bg-gray-50 p-5 text-sm text-gray-500">
                                No skills added yet.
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
                                Your CV preview will update after saving your skill.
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
                    href="{{ route('resumes.builder.educations', $resume) }}"
                    class="inline-flex items-center px-5 py-2.5 bg-white border border-gray-300 rounded-lg font-semibold text-sm text-gray-700 hover:bg-gray-50"
                >
                    ← Previous
                </a>


                {{-- Next --}}
                <a
                    href="{{ route('resumes.builder.languages', $resume) }}"
                    class="inline-flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-lg font-semibold text-sm hover:bg-blue-700"
                >
                    Next →
                </a>

            </div>

        </div>

    </div>

</x-app-layout>
