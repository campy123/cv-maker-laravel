<x-app-layout>

    <x-builder-navigation :resume="$resume" />

    <div class="min-h-screen bg-gray-50">

        {{-- TOP BAR --}}
        <div class="bg-white border-b">

            <div class="max-w-[1500px] mx-auto px-6">

                <div class="h-16 flex items-center justify-between">

                    <div class="flex items-center gap-4">

                        

                        <div>

                            <h1 class="font-bold text-gray-900">
                                Build your CV
                            </h1>

                            <p class="text-xs text-gray-500">
                                {{ $resume->title }}
                            </p>

                        </div>

                    </div>

                    <a
                        href="{{ route('dashboard') }}"
                        class="text-sm text-gray-500 hover:text-gray-900"
                    >
                        Dashboard
                    </a>

                </div>

            </div>

        </div>


        {{-- PROGRESS --}}
        <div class="bg-white border-b">

            <div class="max-w-[1500px] mx-auto px-6">

                <div class="flex items-center gap-2 overflow-x-auto">

                    <div class="flex items-center gap-2 px-4 py-3">

                        <span
                            class="flex items-center justify-center w-8 h-8
                                   rounded-full bg-blue-600 text-white
                                   text-sm font-bold"
                        >
                            1
                        </span>

                        <span class="text-sm font-semibold text-blue-600">
                            Personal
                        </span>

                    </div>

                    <span class="text-gray-300">
                        →
                    </span>

                    <div class="px-4 py-3 text-sm text-gray-400">
                        2. Experience
                    </div>

                    <span class="text-gray-300">
                        →
                    </span>

                    <div class="px-4 py-3 text-sm text-gray-400">
                        3. Education
                    </div>

                    <span class="text-gray-300">
                        →
                    </span>

                    <div class="px-4 py-3 text-sm text-gray-400">
                        4. Skills
                    </div>

                    <span class="text-gray-300">
                        →
                    </span>

                    <div class="px-4 py-3 text-sm text-gray-400">
                        5. Languages
                    </div>

                </div>

            </div>

        </div>


        {{-- MAIN --}}
        <div class="max-w-[1500px] mx-auto px-6 py-8">

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">


                {{-- LEFT : FORM --}}
                <div>

                    <div class="bg-white border rounded-2xl shadow-sm">

                        <div class="p-6 border-b">

                            <p class="text-sm font-semibold text-blue-600">
                                Step 1 of 6
                            </p>

                            <h2 class="text-2xl font-bold text-gray-900 mt-1">
                                Personal Information
                            </h2>

                            <p class="text-sm text-gray-500 mt-2">
                                Tell us about yourself. This information
                                will appear at the top of your CV.
                            </p>

                        </div>


                        @if($errors->any())

                            <div class="mx-6 mt-6 p-4 rounded-lg bg-red-50 border border-red-200">

                                <p class="font-semibold text-red-800 text-sm">
                                    Please correct the following:
                                </p>

                                <ul class="mt-2 text-sm text-red-700 list-disc list-inside">

                                    @foreach($errors->all() as $error)

                                        <li>
                                            {{ $error }}
                                        </li>

                                    @endforeach

                                </ul>

                            </div>

                        @endif


                        <form
                            method="POST"
                            action="{{ route('resumes.builder.personal.update', $resume) }}"
                            class="p-6 space-y-6"
                        >

                            @csrf
                            @method('PUT')


                            {{-- NAME --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                <div>

                                    <label
                                        for="first_name"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        First name
                                    </label>

                                    <input
                                        id="first_name"
                                        name="first_name"
                                        type="text"
                                        value="{{ old('first_name', $resume->personalInformation?->first_name) }}"
                                        required
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="Souleymane"
                                    >

                                </div>


                                <div>

                                    <label
                                        for="last_name"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        Last name
                                    </label>

                                    <input
                                        id="last_name"
                                        name="last_name"
                                        type="text"
                                        value="{{ old('last_name', $resume->personalInformation?->last_name) }}"
                                        required
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="Camara"
                                    >

                                </div>

                            </div>


                            {{-- TITLE --}}
                            <div>

                                <label
                                    for="professional_title"
                                    class="block text-sm font-semibold text-gray-700"
                                >
                                    Professional title
                                </label>

                                <input
                                    id="professional_title"
                                    name="professional_title"
                                    type="text"
                                    value="{{ old('professional_title', $resume->personalInformation?->professional_title) }}"
                                    class="mt-2 block w-full rounded-lg border-gray-300
                                           focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Data Analyst | IT & Software Engineer"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    Example: Data Analyst, Software Engineer, Project Manager
                                </p>

                            </div>


                            {{-- CONTACT --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                <div>

                                    <label
                                        for="email"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        Email
                                    </label>

                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email', $resume->personalInformation?->email) }}"
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="you@example.com"
                                    >

                                </div>


                                <div>

                                    <label
                                        for="phone"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        Phone
                                    </label>

                                    <input
                                        id="phone"
                                        name="phone"
                                        type="text"
                                        value="{{ old('phone', $resume->personalInformation?->phone) }}"
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="+223 XX XX XX XX"
                                    >

                                </div>

                            </div>


                            {{-- LOCATION --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                <div>

                                    <label
                                        for="city"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        City
                                    </label>

                                    <input
                                        id="city"
                                        name="city"
                                        type="text"
                                        value="{{ old('city', $resume->personalInformation?->city) }}"
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="Bamako"
                                    >

                                </div>


                                <div>

                                    <label
                                        for="country"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        Country
                                    </label>

                                    <input
                                        id="country"
                                        name="country"
                                        type="text"
                                        value="{{ old('country', $resume->personalInformation?->country) }}"
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="Mali"
                                    >

                                </div>

                            </div>


                            {{-- ADDRESS --}}
                            <div>

                                <label
                                    for="address"
                                    class="block text-sm font-semibold text-gray-700"
                                >
                                    Address
                                </label>

                                <input
                                    id="address"
                                    name="address"
                                    type="text"
                                    value="{{ old('address', $resume->personalInformation?->address) }}"
                                    class="mt-2 block w-full rounded-lg border-gray-300
                                           focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Optional"
                                >

                            </div>


                            {{-- LINKEDIN / WEBSITE --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                <div>

                                    <label
                                        for="linkedin"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        LinkedIn
                                    </label>

                                    <input
                                        id="linkedin"
                                        name="linkedin"
                                        type="text"
                                        value="{{ old('linkedin', $resume->personalInformation?->linkedin) }}"
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="linkedin.com/in/..."
                                    >

                                </div>


                                <div>

                                    <label
                                        for="website"
                                        class="block text-sm font-semibold text-gray-700"
                                    >
                                        Website
                                    </label>

                                    <input
                                        id="website"
                                        name="website"
                                        type="text"
                                        value="{{ old('website', $resume->personalInformation?->website) }}"
                                        class="mt-2 block w-full rounded-lg border-gray-300
                                               focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="https://..."
                                    >

                                </div>

                            </div>


                            {{-- SUMMARY --}}
                            <div>

                                <label
                                    for="summary"
                                    class="block text-sm font-semibold text-gray-700"
                                >
                                    Professional summary
                                </label>

                                <textarea
                                    id="summary"
                                    name="summary"
                                    rows="6"
                                    class="mt-2 block w-full rounded-lg border-gray-300
                                           focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Write a short professional summary..."
                                >{{ old('summary', $resume->personalInformation?->summary) }}</textarea>

                                <p class="mt-1 text-xs text-gray-500">
                                    Keep it concise: around 3–5 lines is usually enough.
                                </p>

                            </div>


                            {{-- BUTTONS --}}
                            <div class="pt-4 border-t flex items-center justify-between">

                                <a
                                    href="{{ route('resumes.builder', $resume) }}"
                                    class="px-5 py-3 rounded-lg border border-gray-300
                                           text-sm font-semibold text-gray-700
                                           hover:bg-gray-50"
                                >
                                    ← Back
                                </a>


                                <button
                                    type="submit"
                                    class="px-6 py-3 rounded-lg bg-blue-600
                                           text-white text-sm font-semibold
                                           hover:bg-blue-700 transition"
                                >
                                    Save & Continue →
                                </button>

                            </div>

                        </form>

                    </div>

                </div>


                {{-- RIGHT : PREVIEW --}}
                <div>

                    <div class="sticky top-6">

                        <div class="bg-white rounded-xl shadow-sm border p-5">

                            <div class="flex items-center justify-between mb-5">

                                <div>

                                    <p class="text-xs font-semibold uppercase
                                              tracking-wider text-gray-400">
                                        Live Preview
                                    </p>

                                    <h2 class="text-lg font-bold text-gray-900">
                                        Your CV
                                    </h2>

                                </div>

                                <span class="px-3 py-1 rounded-full
                                             bg-green-100 text-green-700
                                             text-xs font-semibold">
                                    Preview
                                </span>

                            </div>


                            <x-resume-preview :resume="$resume" />

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- Navigation vers l'étape suivante --}}
    <x-builder-actions
        :resume="$resume"
        :next="'resumes.builder.experiences'"
        next-text="Save & Continue →"
    />

</x-app-layout>