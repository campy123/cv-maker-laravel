{{-- ============================================================
     TEMPLATE 1 — MODERN SIDEBAR

     Ce template affiche les données du CV enregistrées
     dans la base de données via l'objet $resume.
     ============================================================ --}}

<div class="resume-template-modern">

    {{-- ========================================================
         PAGE PRINCIPALE
         ======================================================== --}}

    <div class="modern-page">

        {{-- ====================================================
             SIDEBAR GAUCHE
             ==================================================== --}}

        <aside class="modern-sidebar">

            {{-- ------------------------------------------------
                 PHOTO / INITIALS
                 Pour le moment, nous affichons les initiales.
                 La gestion d'une vraie photo sera ajoutée plus tard.
                 ------------------------------------------------ --}}

            <div class="modern-photo">

                @if($resume->personalInformation)

                    {{ strtoupper(
                        substr($resume->personalInformation->first_name ?? '', 0, 1) .
                        substr($resume->personalInformation->last_name ?? '', 0, 1)
                    ) }}

                @else

                    CV

                @endif

            </div>


            {{-- ------------------------------------------------
                 NOM ET TITRE PROFESSIONNEL
                 ------------------------------------------------ --}}

            <header class="modern-header">

                @if($resume->personalInformation)

                    <h1>

                        {{ $resume->personalInformation->first_name }}

                        {{ $resume->personalInformation->last_name }}

                    </h1>


                    @if($resume->personalInformation->professional_title)

                        <p class="modern-job-title">

                            {{ $resume->personalInformation->professional_title }}

                        </p>

                    @endif

                @else

                    <h1>Your Name</h1>

                    <p class="modern-job-title">
                        Professional Title
                    </p>

                @endif

            </header>


            {{-- =================================================
                 CONTACT
                 ================================================= --}}

            @if($resume->personalInformation)

                <section class="modern-sidebar-section">

                    <h2>Contact</h2>

                    <ul class="modern-contact-list">


                        {{-- Email --}}

                        @if($resume->personalInformation->email)

                            <li>

                                <a href="mailto:{{ $resume->personalInformation->email }}">

                                    {{ $resume->personalInformation->email }}

                                </a>

                            </li>

                        @endif


                        {{-- Phone --}}

                        @if($resume->personalInformation->phone)

                            <li>

                                <a href="tel:{{ $resume->personalInformation->phone }}">

                                    {{ $resume->personalInformation->phone }}

                                </a>

                            </li>

                        @endif


                        {{-- Address --}}

                        @if($resume->personalInformation->address)

                            <li>

                                {{ $resume->personalInformation->address }}

                            </li>

                        @endif


                        {{-- City / Country --}}

                        @if(
                            $resume->personalInformation->city ||
                            $resume->personalInformation->country
                        )

                            <li>

                                {{ $resume->personalInformation->city }}

                                @if(
                                    $resume->personalInformation->city &&
                                    $resume->personalInformation->country
                                )
                                    ,
                                @endif

                                {{ $resume->personalInformation->country }}

                            </li>

                        @endif


                        {{-- LinkedIn --}}

                        @if($resume->personalInformation->linkedin)

                            <li>

                                <a
                                    href="{{ $resume->personalInformation->linkedin }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >

                                    LinkedIn

                                </a>

                            </li>

                        @endif


                        {{-- Website --}}

                        @if($resume->personalInformation->website)

                            <li>

                                <a
                                    href="{{ $resume->personalInformation->website }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >

                                    {{ $resume->personalInformation->website }}

                                </a>

                            </li>

                        @endif


                    </ul>

                </section>

            @endif


            {{-- =================================================
                 SKILLS
                 ================================================= --}}

            @if($resume->skills->count())

                <section class="modern-sidebar-section">

                    <h2>Skills</h2>

                    <ul class="modern-skills-list">

                        @foreach($resume->skills as $skill)

                            <li>

                                {{ $skill->name }}

                            </li>

                        @endforeach

                    </ul>

                </section>

            @endif


            {{-- =================================================
                 LANGUAGES
                 ================================================= --}}

            @if($resume->languages->count())

                <section class="modern-sidebar-section">

                    <h2>Languages</h2>

                    <ul class="modern-languages-list">

                        @foreach($resume->languages as $language)

                            <li>

                                <span>
                                    {{ $language->name }}
                                </span>

                                <span class="modern-language-level">

                                    {{ $language->level }}

                                </span>

                            </li>

                        @endforeach

                    </ul>

                </section>

            @endif


        </aside>


        {{-- ====================================================
             CONTENU PRINCIPAL
             ==================================================== --}}

        <main class="modern-main">


            {{-- =================================================
                 PROFILE / SUMMARY
                 ================================================= --}}

            @if($resume->personalInformation?->summary)

                <section class="modern-main-section">

                    <h2>Profile</h2>

                    <p class="modern-summary">

                        {{ $resume->personalInformation->summary }}

                    </p>

                </section>

            @endif


            {{-- =================================================
                 EXPERIENCE
                 ================================================= --}}

            @if($resume->experiences->count())

                <section class="modern-main-section">

                    <h2>Experience</h2>


                    @foreach($resume->experiences as $experience)

                        <article class="modern-entry">


                            {{-- Experience header --}}

                            <div class="modern-entry-header">

                                <div>

                                    <h3>

                                        {{ $experience->job_title }}

                                    </h3>


                                    @if($experience->company)

                                        <p class="modern-entry-company">

                                            {{ $experience->company }}

                                        </p>

                                    @endif


                                    @if($experience->location)

                                        <p class="modern-entry-location">

                                            {{ $experience->location }}

                                        </p>

                                    @endif

                                </div>


                                {{-- Dates --}}

                                <p class="modern-entry-date">

                                    @if($experience->start_date)

                                        {{ \Carbon\Carbon::parse($experience->start_date)->format('M Y') }}

                                    @endif


                                    @if($experience->end_date)

                                        –

                                        {{ \Carbon\Carbon::parse($experience->end_date)->format('M Y') }}

                                    @elseif($experience->is_current)

                                        – Present

                                    @endif

                                </p>

                            </div>


                            {{-- Experience description --}}

                            @if($experience->description)

                                <div class="modern-entry-description">

                                    {!! nl2br(e($experience->description)) !!}

                                </div>

                            @endif


                        </article>

                    @endforeach

                </section>

            @endif


            {{-- =================================================
                 EDUCATION
                 ================================================= --}}

            @if($resume->educations->count())

                <section class="modern-main-section">

                    <h2>Education</h2>


                    @foreach($resume->educations as $education)

                        <article class="modern-entry">


                            <div class="modern-entry-header">

                                <div>

                                    <h3>

                                        {{ $education->degree }}

                                    </h3>


                                    @if($education->institution)

                                        <p class="modern-entry-company">

                                            {{ $education->institution }}

                                        </p>

                                    @endif


                                    @if($education->location)

                                        <p class="modern-entry-location">

                                            {{ $education->location }}

                                        </p>

                                    @endif

                                </div>


                                {{-- Education dates --}}

                                <p class="modern-entry-date">

                                    @if($education->start_date)

                                        {{ \Carbon\Carbon::parse($education->start_date)->format('M Y') }}

                                    @endif


                                    @if($education->end_date)

                                        –

                                        {{ \Carbon\Carbon::parse($education->end_date)->format('M Y') }}

                                    @elseif($education->is_current)

                                        – Present

                                    @endif

                                </p>

                            </div>


                            {{-- Education description --}}

                            @if($education->description)

                                <div class="modern-entry-description">

                                    {!! nl2br(e($education->description)) !!}

                                </div>

                            @endif


                        </article>

                    @endforeach

                </section>

            @endif


            {{-- =================================================
                 CUSTOM SECTIONS
                 ================================================= --}}

            @if($resume->customSections->count())

                @foreach($resume->customSections as $customSection)

                    <section class="modern-main-section">

                        <h2>

                            {{ $customSection->title }}

                        </h2>


                        @if($customSection->items->count())

                            @foreach($customSection->items as $item)

                                <article class="modern-entry">

                                    @if($item->title)

                                        <h3>

                                            {{ $item->title }}

                                        </h3>

                                    @endif


                                    @if($item->content)

                                        <div class="modern-entry-description">

                                            {!! nl2br(e($item->content)) !!}

                                        </div>

                                    @endif

                                </article>

                            @endforeach

                        @endif

                    </section>

                @endforeach

            @endif


        </main>

    </div>

</div>


{{-- ============================================================
     TEMPLATE CSS
     ============================================================ --}}

<style>

    /*
     * Variables principales du template.
     */

    .resume-template-modern {

        --modern-bg: #ffffff;

        --modern-text: #1a1a1a;

        --modern-primary: #1d4ed8;

        --modern-primary-contrast: #ffffff;

        --modern-muted: #6b7280;

        --modern-border: #e5e7eb;

        --modern-sidebar-width: 260px;

        --modern-spacing: 8px;

        width: 100%;

        font-family:
            -apple-system,
            BlinkMacSystemFont,
            "Segoe UI",
            "Helvetica Neue",
            Arial,
            sans-serif;

        color: var(--modern-text);

        background: var(--modern-bg);

        line-height: 1.6;

    }


    /*
     * Reset du template.
     */

    .resume-template-modern *,
    .resume-template-modern *::before,
    .resume-template-modern *::after {

        box-sizing: border-box;

    }


    .resume-template-modern h1,
    .resume-template-modern h2,
    .resume-template-modern h3,
    .resume-template-modern p {

        margin-top: 0;

    }


    .resume-template-modern a {

        color: inherit;

        text-decoration: none;

    }


    /*
     * Layout principal.
     */

    .modern-page {

        display: grid;

        grid-template-columns:
            var(--modern-sidebar-width)
            minmax(0, 1fr);

        width: 100%;

        max-width: 960px;

        margin: 0 auto;

        background: #ffffff;

    }


    /*
     * Sidebar.
     */

    .modern-sidebar {

        background: var(--modern-primary);

        color: var(--modern-primary-contrast);

        padding: 32px 24px;

        min-height: 100%;

    }


    /*
     * Photo / initiales.
     */

    .modern-photo {

        width: 96px;

        height: 96px;

        border-radius: 50%;

        background: rgba(255, 255, 255, 0.15);

        border: 2px solid rgba(255, 255, 255, 0.4);

        display: flex;

        align-items: center;

        justify-content: center;

        font-size: 28px;

        font-weight: 700;

        margin-bottom: 24px;

    }


    /*
     * Nom.
     */

    .modern-header h1 {

        font-size: 28px;

        line-height: 1.25;

        font-weight: 700;

        margin-bottom: 6px;

    }


    .modern-job-title {

        margin: 0;

        opacity: 0.85;

        font-size: 15px;

    }


    /*
     * Sections de la sidebar.
     */

    .modern-sidebar-section {

        margin-top: 32px;

    }


    .modern-sidebar-section h2 {

        font-size: 13px;

        letter-spacing: 0.08em;

        text-transform: uppercase;

        opacity: 0.75;

        margin-bottom: 12px;

    }


    /*
     * Contact.
     */

    .modern-contact-list {

        list-style: none;

        margin: 0;

        padding: 0;

    }


    .modern-contact-list li {

        margin-bottom: 8px;

        font-size: 14px;

        word-break: break-word;

    }


    /*
     * Skills.
     */

    .modern-skills-list {

        display: flex;

        flex-wrap: wrap;

        gap: 6px;

        list-style: none;

        margin: 0;

        padding: 0;

    }


    .modern-skills-list li {

        background: rgba(255, 255, 255, 0.15);

        border: 1px solid rgba(255, 255, 255, 0.3);

        border-radius: 999px;

        padding: 4px 10px;

        font-size: 12px;

    }


    /*
     * Languages.
     */

    .modern-languages-list {

        list-style: none;

        margin: 0;

        padding: 0;

    }


    .modern-languages-list li {

        display: flex;

        justify-content: space-between;

        gap: 8px;

        font-size: 14px;

        margin-bottom: 6px;

    }


    .modern-language-level {

        opacity: 0.75;

        text-align: right;

    }


    /*
     * Contenu principal.
     */

    .modern-main {

        padding: 32px;

        background: #ffffff;

    }


    .modern-main-section {

        margin-bottom: 40px;

    }


    .modern-main-section:last-child {

        margin-bottom: 0;

    }


    .modern-main-section > h2 {

        font-size: 14px;

        letter-spacing: 0.08em;

        text-transform: uppercase;

        color: var(--modern-muted);

        margin-bottom: 16px;

        padding-bottom: 8px;

        border-bottom: 1px solid var(--modern-border);

    }


    /*
     * Profile.
     */

    .modern-summary {

        font-size: 14px;

        color: #4b5563;

        line-height: 1.7;

        margin: 0;

    }


    /*
     * Experience / Education.
     */

    .modern-entry {

        margin-bottom: 24px;

    }


    .modern-entry:last-child {

        margin-bottom: 0;

    }


    .modern-entry-header {

        display: flex;

        justify-content: space-between;

        align-items: flex-start;

        gap: 20px;

    }


    .modern-entry-header h3 {

        font-size: 16px;

        font-weight: 600;

        margin: 0;

        line-height: 1.4;

    }


    .modern-entry-company {

        color: var(--modern-primary);

        font-size: 14px;

        margin: 4px 0 0;

    }


    .modern-entry-location {

        color: var(--modern-muted);

        font-size: 12px;

        margin: 2px 0 0;

    }


    .modern-entry-date {

        color: var(--modern-muted);

        font-size: 12px;

        white-space: nowrap;

        margin: 0;

    }


    .modern-entry-description {

        color: #4b5563;

        font-size: 14px;

        line-height: 1.7;

        margin-top: 8px;

    }


    /*
     * Responsive.
     */

    @media (max-width: 700px) {

        .modern-page {

            grid-template-columns: 1fr;

        }


        .modern-sidebar {

            min-height: auto;

            padding: 24px;

        }


        .modern-main {

            padding: 24px;

        }


        .modern-entry-header {

            flex-direction: column;

            gap: 4px;

        }


        .modern-entry-date {

            white-space: normal;

        }

    }


    /*
     * Impression / PDF.
     */

    @media print {

        .resume-template-modern {

            width: 100%;

        }


        .modern-page {

            max-width: 100%;

            margin: 0;

        }


        .modern-sidebar {

            -webkit-print-color-adjust: exact;

            print-color-adjust: exact;

        }


        .modern-entry,
        .modern-main-section {

            break-inside: avoid;

        }

    }

</style>

