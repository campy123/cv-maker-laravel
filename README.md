# CV Maker — Laravel Resume Builder

A personal software project built with Laravel to help users create, manage, and export professional resumes. The application is designed around **pay-per-version** access: each distinct CV version can be purchased once and remains downloadable after payment.

> **Project note:** payment outcomes are currently simulated in local/testing environments. This repository does not contain a live Wave, Orange Money, Stripe, or other payment-provider integration.

## Features

- **Authentication and profiles** — registration, login, password reset, email verification flows, and profile management using Laravel Breeze.
- **Resume builder** — personal information, work experience, education, skills, languages, and custom sections.
- **Resume templates** — modern, professional, and ATS-oriented layouts, with PDF rendering through `barryvdh/laravel-dompdf`.
- **Versioned CVs** — structured snapshots of resume content, deterministic normalization, SHA-256 content fingerprints, and sequential version numbers.
- **Pay-per-version rules** — a new or modified version requires a new payment attempt; a version with an eligible confirmed payment remains downloadable. The configured price is **1,000 XOF** per version.
- **Payment simulation** — local/testing-only scenarios for successful, failed, cancelled, and pending payments. Simulation routes are not registered in production.
- **Administrative area** — protected, read-oriented views for user, resume, payment, and analytics information.
- **Account lifecycle** — active/pending-deletion account states, cancellation of a deletion request, and scheduled account-deletion processing.
- **Financial-record foundation** — an immutable, privacy-conscious archive model/service is present as a separate foundation; it is not currently wired into the operational payment or reporting flow.
- **Automated tests** — Pest feature and unit tests cover resume versioning, payment rules, download authorization, admin access, account lifecycle, and financial-record behavior.

## Technology stack

- PHP 8.2+
- Laravel 12
- Blade templates, Tailwind CSS, Alpine.js, and Vite
- SQLite for local development; migrations also include MySQL-specific integrity handling
- MySQL / SQLite database migrations
- `barryvdh/laravel-dompdf` for PDF generation
- Pest 3 / PHPUnit for automated tests

## How versioned payments work

1. A user creates a CV and enters its sections.
2. Before payment, the application captures the current content as a normalized snapshot.
3. A SHA-256 fingerprint is calculated from the normalized snapshot so unchanged content can reuse the same version.
4. When the CV content changes, a new sequential version is created.
5. A payment attempt is associated with that exact CV version. The server determines the amount (**1,000 XOF**) and currency (**XOF**); the browser cannot set them.
6. A PDF can be downloaded only when an eligible payment exists for the exact version and owner.

The payment simulation is intended for development and automated tests only. A real payment-provider integration, including callback/webhook verification and reconciliation, remains future work.

## Getting started

### Requirements

- PHP 8.2 or newer with the Laravel-required extensions
- Composer
- Node.js and npm
- SQLite (default local setup) or a configured MySQL database

### Installation

```bash
git clone https://github.com/<your-github-username>/cv-maker-laravel.git
cd cv-maker-laravel

composer install
cp .env.example .env
php artisan key:generate

# The default .env.example uses SQLite.
# Create the local database file if it does not exist.
touch database/database.sqlite
php artisan migrate --seed

npm ci
npm run build
php artisan serve
```

Open the local URL printed by `php artisan serve` (normally `http://127.0.0.1:8000`).

### Run the test suite

```bash
php artisan test
```

### Run the development environment

```bash
composer run dev
```

## Security and repository hygiene

- Do not commit `.env`, credentials, API keys, local databases, application logs, generated PDF files, or real user CV data.
- Keep `APP_DEBUG=true` for local development only; use a secure production configuration before deployment.
- Payment simulation is restricted to `local` and `testing` environments.
- Administrative routes are protected by authentication, active-account, and administrator middleware.
- Resume operations and PDF downloads verify the authenticated owner and the selected version.

## Current limitations / next steps

- Integrate a real payment provider only after implementing server-side callback/webhook verification, idempotency, and reconciliation.
- Add deployment-specific configuration and run the full test suite in an environment with the required PHP extensions enabled.
- Add sanitized product screenshots or a short demo video to document the user experience.
- Validate the MySQL trigger migrations against the exact production MySQL version before deployment.

## Author

**Souleymane Camara** — Computer Science graduate and Laravel/PHP developer.

- GitHub: [campy123](https://github.com/campy123/)
- LinkedIn: [Souleymane Camara](https://www.linkedin.com/in/souleymane-camara-0a1340342/)
