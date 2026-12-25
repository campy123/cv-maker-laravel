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
            min-height: 100%;
        }

        /*
        |--------------------------------------------------------------------------
        | HEADER
        |--------------------------------------------------------------------------
        */

        .header {
            padding: 35px 40px 25px 40px;
            border-bottom: 2px solid #2563eb;
        }

        .name {
            font-size: 27px;
            font-weight: bold;
            color: #111827;
            margin: 0;
        }

        .job-title {
            font-size: 14px;
            color: #2563eb;
            margin-top: 5px;
        }

        .contact {
            margin-top: 12px;
            font-size: 9.5px;
            color: #6b7280;
        }

        .contact span {
            margin-right: 15px;
        }

        /*
        |--------------------------------------------------------------------------
        | MAIN
        |--------------------------------------------------------------------------
        */

        .content {
            padding: 25px 40px 35px 40px;
        }

        .section {
            margin-bottom: 22px;
        }

        .section-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #111827;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 5px;
            margin-bottom: 12px;
        }

        /*
        |--------------------------------------------------------------------------
        | PROFILE
        |--------------------------------------------------------------------------
        */

        .summary {
            color: #4b5563;
            line-height: 1.6;
        }

        /*
        |--------------------------------------------------------------------------
        | EXPERIENCE
        |--------------------------------------------------------------------------
        */

        .experience {
            margin-bottom: 16px;
        }

        .experience-header {
            width: 100%;
        }

        .experience-title {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
        }

        .company {
            color: #2563eb;
            font-size: 10.5px;
        }

        .date {
            color: #6b7280;
            font-size: 9px;
        }

        .location {
            color: #6b7280;
            font-size: 9px;
        }

        .description {
            margin-top: 5px;
            color: #4b5563;
            line-height: 1.55;
        }

        /*
        |--------------------------------------------------------------------------
        | EDUCATION
        |--------------------------------------------------------------------------
        */

        .education {
            margin-bottom: 14px;
        }

        .degree {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
        }

        .institution {
            color: #2563eb;
            font-size: 10.5px;
        }

        /*
        |--------------------------------------------------------------------------
        | SKILLS
        |--------------------------------------------------------------------------
        */

        .skills {
            width: 100%;
        }

        .skill {
            display: inline-block;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 4px 8px;
            margin-right: 5px;
            margin-bottom: 5px;
            font-size: 9.5px;
            color: #374151;
        }

        /*
        |--------------------------------------------------------------------------
        | LANGUAGES
        |--------------------------------------------------------------------------
        */

        .language-table {
            width: 100%;
            border-collapse: collapse;
        }

        .language-table td {
            padding: 4px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .language-name {
            color: #374151;
        }

        .language-level {
            text-align: right;
            color: #6b7280;
        }

        /*
        |--------------------------------------------------------------------------
        | FOOTER
        |--------------------------------------------------------------------------
        */

        .footer {
            margin-top: 25px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 8px;
            color: #9ca3af;
        }

    </style>

</head>


<body>

<div class="page">

    {{-- =========================================================
         HEADER
    ========================================================== --}}

    <div class="header">

        @if($resume->personalInformation)

            <h1 class="name">

                {{ $resume->personalInformation->first_name }}

                {{ $resume->personalInformation->last_name }}

            </h1>


            @if($resume->personalInformation->job_title)

                <div class="job-title">

                    {{ $resume->personalInformation->job_title }}

                </div>

            @endif


            <div class="contact">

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


                @if($resume->personalInformation->location)

                    <span>
                        {{ $resume->personalInformation->location }}
                    </span>

                @endif

            </div>

        @else

            <h1 class="name">
                Your Name
            </h1>

            <div class="job-title">
                Professional Title
            </div>

        @endif

    </div>


    {{-- =========================================================
         CONTENT
    ========================================================== --}}

    <div class="content">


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

                    <div class="experience">

                        <table width="100%" cellpadding="0" cellspacing="0">

                            <tr>

                                <td width="70%">

                                    <div class="experience-title">

                                        {{ $experience->job_title }}

                                    </div>


                                    <div class="company">

                                        {{ $experience->company }}

                                    </div>


                                    @if($experience->location)

                                        <div class="location">

                                            {{ $experience->location }}

                                        </div>

                                    @endif

                                </td>


                                <td width="30%" align="right">

                                    <div class="date">

                                        @if($experience->start_date)

                                            {{ \Carbon\Carbon::parse($experience->start_date)->format('M Y') }}

                                        @endif


                                        @if($experience->end_date)

                                            -

                                            {{ \Carbon\Carbon::parse($experience->end_date)->format('M Y') }}

                                        @elseif($experience->is_current)

                                            - Present

                                        @endif

                                    </div>

                                </td>

                            </tr>

                        </table>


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

                    <div class="education">

                        <div class="degree">

                            {{ $education->degree }}

                        </div>


                        <div class="institution">

                            {{ $education->institution }}

                        </div>


                        @if($education->location)

                            <div class="location">

                                {{ $education->location }}

                            </div>

                        @endif


                        @if($education->start_date || $education->end_date)

                            <div class="date">

                                @if($education->start_date)

                                    {{ \Carbon\Carbon::parse($education->start_date)->format('M Y') }}

                                @endif


                                @if($education->end_date)

                                    -

                                    {{ \Carbon\Carbon::parse($education->end_date)->format('M Y') }}

                                @elseif($education->is_current)

                                    - Present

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



        {{-- SKILLS --}}

        @if($resume->skills->count())

            <div class="section">

                <div class="section-title">
                    Skills
                </div>


                <div class="skills">

                    @foreach($resume->skills as $skill)

                        <span class="skill">

                            {{ $skill->name }}

                        </span>

                    @endforeach

                </div>

            </div>

        @endif



        {{-- LANGUAGES --}}

        @if($resume->languages->count())

            <div class="section">

                <div class="section-title">
                    Languages
                </div>


                <table class="language-table">

                    @foreach($resume->languages as $language)

                        <tr>

                            <td class="language-name">

                                {{ $language->name }}

                            </td>

                            <td class="language-level">

                                {{ $language->level }}

                            </td>

                        </tr>

                    @endforeach

                </table>

            </div>

        @endif



        {{-- FOOTER --}}

        <div class="footer">

            {{ $resume->title }}

            &nbsp; | &nbsp;

            Generated with CV Maker

        </div>


    </div>

</div>

</body>

</html>