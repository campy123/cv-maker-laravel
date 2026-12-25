<!DOCTYPE html>
<html lang="{{ $resume->language ?? 'fr' }}">

<head>

    <meta charset="UTF-8">

    <title>
        {{ $resume->title }}
    </title>

    <style>

        @page {
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #1f2937;
            background: #ffffff;
            font-size: 11px;
            line-height: 1.5;
        }

        .page {
            width: 100%;
            min-height: 297mm;
        }

        .container {
            display: table;
            width: 100%;
            min-height: 297mm;
        }

        .sidebar {
            display: table-cell;
            width: 31%;
            vertical-align: top;
            background: #1d4ed8;
            color: white;
            padding: 35px 25px;
        }

        .content {
            display: table-cell;
            width: 69%;
            vertical-align: top;
            padding: 35px 35px;
        }

        .name {
            font-size: 25px;
            font-weight: bold;
            line-height: 1.2;
            margin-bottom: 8px;
        }

        .job-title {
            font-size: 12px;
            color: #dbeafe;
            margin-bottom: 25px;
        }

        .sidebar-title {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
            border-bottom: 1px solid rgba(255,255,255,0.35);
            padding-bottom: 6px;
            margin-top: 25px;
            margin-bottom: 10px;
        }

        .contact-item {
            margin-bottom: 8px;
            font-size: 9.5px;
            word-wrap: break-word;
        }

        .skill {
            display: inline-block;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            padding: 4px 7px;
            margin: 2px 2px 4px 0;
            border-radius: 10px;
            font-size: 8.5px;
        }

        .language-row {
            width: 100%;
            margin-bottom: 7px;
            font-size: 9.5px;
        }

        .language-name {
            display: inline-block;
            width: 55%;
        }

        .language-level {
            display: inline-block;
            width: 40%;
            text-align: right;
            opacity: 0.8;
        }

        .section {
            margin-bottom: 24px;
        }

        .section-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            font-weight: bold;
            color: #1d4ed8;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 6px;
            margin-bottom: 14px;
        }

        .entry {
            margin-bottom: 18px;
        }

        .entry-header {
            width: 100%;
        }

        .entry-title {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
        }

        .entry-company {
            font-size: 10px;
            color: #1d4ed8;
            margin-top: 2px;
        }

        .entry-date {
            font-size: 9px;
            color: #6b7280;
            margin-top: 3px;
        }

        .entry-location {
            font-size: 9px;
            color: #6b7280;
        }

        .description {
            margin-top: 7px;
            font-size: 9.5px;
            color: #4b5563;
            line-height: 1.55;
        }

        .summary {
            font-size: 10px;
            color: #4b5563;
            line-height: 1.6;
        }

        .empty {
            color: #9ca3af;
        }

    </style>

</head>

<body>

<div class="page">

    <div class="container">

        {{-- SIDEBAR --}}
        <aside class="sidebar">

            @if($resume->personalInformation)

                <div class="name">
                    {{ $resume->personalInformation->first_name }}
                    {{ $resume->personalInformation->last_name }}
                </div>

                @if($resume->personalInformation->job_title)

                    <div class="job-title">
                        {{ $resume->personalInformation->job_title }}
                    </div>

                @endif

            @else

                <div class="name">
                    Your Name
                </div>

                <div class="job-title">
                    Professional Title
                </div>

            @endif


            {{-- CONTACT --}}
            <div class="sidebar-title">
                {{ $resume->language === 'en' ? 'Contact' : 'Contact' }}
            </div>

            @if($resume->personalInformation)

                @if($resume->personalInformation->email)

                    <div class="contact-item">
                        {{ $resume->personalInformation->email }}
                    </div>

                @endif

                @if($resume->personalInformation->phone)

                    <div class="contact-item">
                        {{ $resume->personalInformation->phone }}
                    </div>

                @endif

                @if($resume->personalInformation->location)

                    <div class="contact-item">
                        {{ $resume->personalInformation->location }}
                    </div>

                @endif

                @if($resume->personalInformation->website)

                    <div class="contact-item">
                        {{ $resume->personalInformation->website }}
                    </div>

                @endif

            @endif


            {{-- SKILLS --}}
            @if($resume->skills->count())

                <div class="sidebar-title">
                    {{ $resume->language === 'en' ? 'Skills' : 'Compétences' }}
                </div>

                @foreach($resume->skills as $skill)

                    <span class="skill">
                        {{ $skill->name }}
                    </span>

                @endforeach

            @endif


            {{-- LANGUAGES --}}
            @if($resume->languages->count())

                <div class="sidebar-title">
                    {{ $resume->language === 'en' ? 'Languages' : 'Langues' }}
                </div>

                @foreach($resume->languages as $language)

                    <div class="language-row">

                        <span class="language-name">
                            {{ $language->name }}
                        </span>

                        <span class="language-level">
                            {{ $language->level }}
                        </span>

                    </div>

                @endforeach

            @endif

        </aside>


        {{-- MAIN CONTENT --}}
        <main class="content">


            {{-- PROFILE --}}
            @if($resume->personalInformation?->summary)

                <section class="section">

                    <div class="section-title">
                        {{ $resume->language === 'en' ? 'Profile' : 'Profil' }}
                    </div>

                    <div class="summary">
                        {{ $resume->personalInformation->summary }}
                    </div>

                </section>

            @endif


            {{-- EXPERIENCE --}}
            @if($resume->experiences->count())

                <section class="section">

                    <div class="section-title">
                        {{ $resume->language === 'en' ? 'Experience' : 'Expérience' }}
                    </div>

                    @foreach($resume->experiences as $experience)

                        <article class="entry">

                            <div class="entry-title">
                                {{ $experience->job_title }}
                            </div>

                            <div class="entry-company">
                                {{ $experience->company }}
                            </div>

                            @if($experience->start_date || $experience->end_date || $experience->is_current)

                                <div class="entry-date">

                                    @if($experience->start_date)
                                        {{ \Carbon\Carbon::parse($experience->start_date)->format('M Y') }}
                                    @endif

                                    @if($experience->end_date)

                                        –
                                        {{ \Carbon\Carbon::parse($experience->end_date)->format('M Y') }}

                                    @elseif($experience->is_current)

                                        – Present

                                    @endif

                                </div>

                            @endif

                            @if($experience->location)

                                <div class="entry-location">
                                    {{ $experience->location }}
                                </div>

                            @endif

                            @if($experience->description)

                                <div class="description">
                                    {{ $experience->description }}
                                </div>

                            @endif

                        </article>

                    @endforeach

                </section>

            @endif


            {{-- EDUCATION --}}
            @if($resume->educations->count())

                <section class="section">

                    <div class="section-title">
                        {{ $resume->language === 'en' ? 'Education' : 'Formation' }}
                    </div>

                    @foreach($resume->educations as $education)

                        <article class="entry">

                            <div class="entry-title">
                                {{ $education->degree }}
                            </div>

                            <div class="entry-company">
                                {{ $education->institution }}
                            </div>

                            @if($education->location)

                                <div class="entry-location">
                                    {{ $education->location }}
                                </div>

                            @endif

                            @if($education->start_date || $education->end_date)

                                <div class="entry-date">

                                    @if($education->start_date)

                                        {{ \Carbon\Carbon::parse($education->start_date)->format('M Y') }}

                                    @endif

                                    @if($education->end_date)

                                        –
                                        {{ \Carbon\Carbon::parse($education->end_date)->format('M Y') }}

                                    @elseif($education->is_current)

                                        – Present

                                    @endif

                                </div>

                            @endif

                            @if($education->description)

                                <div class="description">
                                    {{ $education->description }}
                                </div>

                            @endif

                        </article>

                    @endforeach

                </section>

            @endif

        </main>

    </div>

</div>

</body>

</html>