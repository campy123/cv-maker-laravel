<!DOCTYPE html>
<html lang="{{ $resume->language ?? 'en' }}">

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
            font-family: DejaVu Sans, sans-serif;
            color: #1a1a1a;
            background: #ffffff;
            font-size: 11px;
            line-height: 1.5;
        }

        .page {
            width: 100%;
            min-height: 297mm;
        }

        /* ==============================
           SIDEBAR
        ============================== */

        .sidebar {
            width: 30%;
            background: #1d4ed8;
            color: #ffffff;
            padding: 28px 22px;
            vertical-align: top;
        }

        .main {
            width: 70%;
            padding: 30px;
            vertical-align: top;
        }

        .photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.4);
            text-align: center;
            line-height: 80px;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .name {
            font-size: 24px;
            line-height: 1.2;
            font-weight: bold;
            margin-bottom: 6px;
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
            margin-top: 25px;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid rgba(255,255,255,0.35);
        }

        .contact-item {
            margin-bottom: 7px;
            word-wrap: break-word;
        }

        .skill {
            display: inline-block;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            padding: 4px 7px;
            margin: 2px;
            border-radius: 10px;
            font-size: 9px;
        }

        .language-row {
            margin-bottom: 7px;
        }

        .language-level {
            color: #dbeafe;
            font-size: 9px;
        }

        /* ==============================
           MAIN
        ============================== */

        .section {
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
            color: #1d4ed8;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 6px;
            margin-bottom: 13px;
        }

        .summary {
            color: #4b5563;
            line-height: 1.6;
        }

        .entry {
            margin-bottom: 18px;
        }

        .entry-title {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
        }

        .entry-company {
            color: #1d4ed8;
            font-weight: bold;
        }

        .entry-date {
            color: #6b7280;
            font-size: 9px;
            margin-top: 2px;
        }

        .entry-location {
            color: #6b7280;
            font-size: 9px;
        }

        .description {
            margin-top: 6px;
            color: #4b5563;
            line-height: 1.55;
        }

        .custom-item {
            margin-bottom: 12px;
        }

        .custom-title {
            font-weight: bold;
        }

        .custom-content {
            color: #4b5563;
            margin-top: 3px;
        }

        .empty {
            color: #9ca3af;
        }

    </style>

</head>

<body>

<table class="page" cellspacing="0" cellpadding="0">

    <tr>

        {{-- ==========================================
             SIDEBAR
        =========================================== --}}

        <td class="sidebar">

            @if($resume->personalInformation)

                @php
                    $firstName = $resume->personalInformation->first_name ?? '';
                    $lastName = $resume->personalInformation->last_name ?? '';

                    $initials =
                        strtoupper(substr($firstName, 0, 1)) .
                        strtoupper(substr($lastName, 0, 1));
                @endphp

                <div class="photo">
                    {{ $initials ?: 'CV' }}
                </div>

                <div class="name">
                    {{ $firstName }}
                    {{ $lastName }}
                </div>

                @if($resume->personalInformation->professional_title)

                    <div class="job-title">
                        {{ $resume->personalInformation->professional_title }}
                    </div>

                @endif


                {{-- CONTACT --}}

                <div class="sidebar-title">
                    Contact
                </div>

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

                @if($resume->personalInformation->address)

                    <div class="contact-item">
                        {{ $resume->personalInformation->address }}
                    </div>

                @endif

                @if($resume->personalInformation->city)

                    <div class="contact-item">
                        {{ $resume->personalInformation->city }}
                    </div>

                @endif

                @if($resume->personalInformation->country)

                    <div class="contact-item">
                        {{ $resume->personalInformation->country }}
                    </div>

                @endif

                @if($resume->personalInformation->linkedin)

                    <div class="contact-item">
                        {{ $resume->personalInformation->linkedin }}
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
                    Skills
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
                    Languages
                </div>

                @foreach($resume->languages as $language)

                    <div class="language-row">

                        <strong>
                            {{ $language->name }}
                        </strong>

                        <br>

                        <span class="language-level">
                            {{ $language->level }}
                        </span>

                    </div>

                @endforeach

            @endif

        </td>


        {{-- ==========================================
             MAIN CONTENT
        =========================================== --}}

        <td class="main">


            {{-- PROFILE --}}

            @if($resume->personalInformation?->summary)

                <div class="section">

                    <div class="section-title">
                        Profile
                    </div>

                    <div class="summary">
                        {{ $resume->personalInformation->summary }}
                    </div>

                </div>

            @endif


            {{-- EXPERIENCE --}}

            @if($resume->experiences->count())

                <div class="section">

                    <div class="section-title">
                        Experience
                    </div>

                    @foreach($resume->experiences as $experience)

                        <div class="entry">

                            <div class="entry-title">

                                {{ $experience->job_title }}

                                @if($experience->company)

                                    <span class="entry-company">
                                        — {{ $experience->company }}
                                    </span>

                                @endif

                            </div>


                            @if($experience->start_date)

                                <div class="entry-date">

                                    {{ $experience->start_date->format('M Y') }}

                                    @if($experience->end_date)

                                        —
                                        {{ $experience->end_date->format('M Y') }}

                                    @elseif($experience->is_current)

                                        — Present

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

                        </div>

                    @endforeach

                </div>

            @endif


            {{-- EDUCATION --}}

            @if($resume->educations->count())

                <div class="section">

                    <div class="section-title">
                        Education
                    </div>

                    @foreach($resume->educations as $education)

                        <div class="entry">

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


                            @if($education->start_date)

                                <div class="entry-date">

                                    {{ $education->start_date->format('M Y') }}

                                    @if($education->end_date)

                                        —
                                        {{ $education->end_date->format('M Y') }}

                                    @elseif($education->is_current)

                                        — Present

                                    @endif

                                </div>

                            @endif


                            @if($education->description)

                                <div class="description">
                                    {{ $education->description }}
                                </div>

                            @endif

                        </div>

                    @endforeach

                </div>

            @endif


            {{-- CUSTOM SECTIONS --}}

            @if($resume->customSections->count())

                @foreach($resume->customSections as $section)

                    @if($section->items->count())

                        <div class="section">

                            <div class="section-title">
                                {{ $section->title }}
                            </div>

                            @foreach($section->items as $item)

                                <div class="custom-item">

                                    <div class="custom-title">
                                        {{ $item->title }}
                                    </div>

                                    @if($item->content)

                                        <div class="custom-content">
                                            {{ $item->content }}
                                        </div>

                                    @endif

                                </div>

                            @endforeach

                        </div>

                    @endif

                @endforeach

            @endif


        </td>

    </tr>

</table>

</body>

</html>