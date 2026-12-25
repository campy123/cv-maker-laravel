<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function aaResume(User $owner, string $title = 'Analytics CV', ?DateTimeInterface $createdAt = null): Resume
{
    $resume = Resume::create([
        'user_id' => $owner->id, 'title' => $title, 'language' => 'fr', 'template' => 'modern', 'status' => 'draft',
        'created_at' => $createdAt ?? now(), 'updated_at' => now(),
    ]);
    if ($createdAt) {
        DB::table('resumes')->where('id', $resume->id)->update(['created_at' => $createdAt]);
        $resume->refresh();
    }

    return $resume;
}

function aaVersion(Resume $resume, int $number = 1, string $source = 'prepared', ?DateTimeInterface $createdAt = null): ResumeVersion
{
    $version = ResumeVersion::unguarded(fn () => ResumeVersion::create([
        'resume_id' => $resume->id, 'version_number' => $number,
        'snapshot' => ['title' => $resume->title],
        'content_hash' => hash('sha256', 'analytics-'.$resume->id.'-'.$number.'-'.$source),
        'source' => $source, 'created_at' => $createdAt ?? now(), 'updated_at' => now(),
    ]));

    return $version;
}

function aaPayment(User $owner, Resume $resume, ResumeVersion $version, string $scenario = 'succeeded', ?DateTimeInterface $paidAt = null): Payment
{
    $payment = Payment::create([
        'user_id' => $owner->id, 'resume_id' => $resume->id, 'resume_version_id' => $version->id,
        'amount' => 1000, 'currency' => 'XOF', 'provider' => 'simulation', 'status' => 'pending',
    ]);
    $payment = app(PaymentSimulationService::class)->simulate($payment, $scenario);
    if ($scenario === 'succeeded' && $paidAt) {
        DB::table('payments')->where('id', $payment->id)->update(['paid_at' => $paidAt]);
    }

    return $payment->fresh();
}

test('analytics access is protected and admin can view it', function () {
    $this->withoutVite()->get(route('admin.analytics.index'))->assertRedirect(route('login'));
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.analytics.index'))->assertForbidden();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index'))
        ->assertOk()->assertViewIs('admin.analytics.index')->assertSee('Analytics')
        ->assertSee('incluent les administrateurs')->assertSee('fuseau')
        ->assertSee('/admin/analytics/export');
});

test('analytics default period includes today and previous comparison has same duration', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 13:00:00', 'UTC'));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()]);
    $inside = User::factory()->create(['created_at' => CarbonImmutable::parse('2026-05-17 00:00:00', 'UTC')]);
    $outside = User::factory()->create(['created_at' => CarbonImmutable::parse('2026-05-16 23:59:59', 'UTC')]);

    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => '30d']))
        ->assertViewHas('period', fn (array $period) => $period['date_from'] === '2026-05-17'
            && $period['date_to'] === '2026-06-15' && $period['timezone'] === 'UTC' && $period['days'] === 30)
        ->assertViewHas('report', fn (array $report) => $report['metrics']['new_users_period'] === 2
            && $report['previous']['users'] === 1);
    expect($inside->exists)->toBeTrue()->and($outside->exists)->toBeTrue();
    $this->travelBack();
});

test('analytics accepts all named period presets and custom date boundaries inclusively', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC'));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    foreach ([
        ['today', '2026-06-15', 1], ['7d', '2026-06-09', 7], ['30d', '2026-05-17', 30],
        ['90d', '2026-03-18', 90], ['ytd', '2026-01-01', 166],
    ] as [$preset, $from, $days]) {
        $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => $preset]))
            ->assertOk()->assertViewHas('period', fn (array $period) => $period['date_from'] === $from && $period['days'] === $days);
    }
    User::factory()->create(['created_at' => CarbonImmutable::parse('2026-06-01 00:00:00', 'UTC')]);
    User::factory()->create(['created_at' => CarbonImmutable::parse('2026-06-03 23:59:59', 'UTC')]);
    $this->get(route('admin.analytics.index', ['period' => 'custom', 'date_from' => '2026-06-01', 'date_to' => '2026-06-03']))
        ->assertOk()->assertViewHas('report', fn (array $report) => $report['metrics']['new_users_period'] === 2);
    $this->travelBack();
});

test('analytics rejects malformed reversed and overlong custom periods', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'custom', 'date_from' => '2026-06-10', 'date_to' => '2026-06-01']))
        ->assertSessionHasErrors('date_to');
    $this->get(route('admin.analytics.index', ['period' => 'custom', 'date_from' => 'not-a-date', 'date_to' => '2026-06-10']))
        ->assertSessionHasErrors('date_from');
    $this->get(route('admin.analytics.index', ['period' => 'custom', 'date_from' => '2024-01-01', 'date_to' => '2025-01-02']))
        ->assertSessionHasErrors('date_to');
});

test('analytics acquisition usage counts and legacy version totals are exact', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC'));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()->subDay()]);
    $standard = User::factory()->create(['role' => User::ROLE_USER, 'created_at' => now()->subDays(2)]);
    User::factory()->create(['role' => User::ROLE_USER, 'created_at' => now()->subDays(40)]);
    $resumeA = aaResume($standard, 'A', now()->subDay());
    $resumeB = aaResume($standard, 'B', now()->subDays(40));
    aaVersion($resumeA, 1, 'prepared', now()->subDay());
    aaVersion($resumeA, 2, 'legacy_baseline', now());
    aaVersion($resumeB, 3, 'prepared', now()->subDays(40));

    $response = $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => '30d']))->assertOk();
    $m = $response->viewData('report')['metrics'];
    expect($m)->toMatchArray([
        'users_total' => 3, 'new_users_period' => 2, 'admins_total' => 1, 'standard_users_total' => 2,
        'resumes_total' => 2, 'resumes_period' => 1, 'versions_total' => 3, 'versions_period' => 2,
        'normal_versions_period' => 1, 'legacy_versions_period' => 1,
        'average_resumes_per_account' => 0.67, 'average_resumes_per_active_user' => 2.0,
    ]);
    $this->travelBack();
});

test('analytics payment status totals count attempts individually while revenue deduplicates versions', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()->subYear()]);
    $owner = User::factory()->create();
    $resume = aaResume($owner);
    $paidVersion = aaVersion($resume);
    aaPayment($owner, $resume, $paidVersion);
    dropAnalyticsPaymentTriggers();
    DB::table('payments')->insert([
        'user_id' => $owner->id, 'resume_id' => $resume->id, 'resume_version_id' => $paidVersion->id,
        'amount' => 1000, 'currency' => 'XOF', 'provider' => 'legacy-import', 'transaction_id' => 'ANALYTICS-DUP-'.Str::uuid(),
        'status' => 'paid', 'paid_at' => now()->subMinute(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach (['pending', 'failed', 'cancelled'] as $status) {
        $anotherResume = aaResume($owner, 'CV '.$status);
        $payment = Payment::create(['user_id' => $owner->id, 'resume_id' => $anotherResume->id,
            'resume_version_id' => aaVersion($anotherResume)->id, 'amount' => 1000, 'currency' => 'XOF', 'provider' => 'simulation', 'status' => 'pending']);
        if ($status !== 'pending') {
            app(PaymentSimulationService::class)->simulate($payment, $status);
        }
    }

    $response = $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'today']))->assertOk();
    $report = $response->viewData('report');
    expect($report['metrics']['payment_attempts_total'])->toBe(5)
        ->and($report['payment_statuses'])->toMatchArray(['paid' => 2, 'pending' => 1, 'failed' => 1, 'cancelled' => 1])
        ->and($report['metrics']['paid_versions_total'])->toBe(1)
        ->and($report['metrics']['revenue_total'])->toBe(1000)
        ->and($report['metrics']['revenue_period'])->toBe(1000);
});

test('analytics excludes incoherent paid rows and foreign currencies from XOF revenue', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $resume = aaResume($owner);
    $version = aaVersion($resume);
    aaPayment($owner, $resume, $version);
    $otherResume = aaResume($owner, 'Other CV');
    $otherVersion = aaVersion($otherResume);
    dropAnalyticsPaymentTriggers();
    DB::table('payments')->insert([
        'user_id' => $owner->id, 'resume_id' => $otherResume->id, 'resume_version_id' => $version->id,
        'amount' => 1000, 'currency' => 'XOF', 'provider' => 'import', 'transaction_id' => 'ANALYTICS-BAD-'.Str::uuid(),
        'status' => 'paid', 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $foreignCurrencyPayment = Payment::create(['user_id' => $owner->id, 'resume_id' => $otherResume->id,
        'resume_version_id' => $otherVersion->id, 'amount' => 1000, 'currency' => 'EUR', 'provider' => 'import', 'status' => 'pending']);
    DB::table('payments')->where('id', $foreignCurrencyPayment->id)->update(['status' => 'paid', 'paid_at' => now(), 'transaction_id' => 'EUR-'.Str::uuid()]);

    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'today']))
        ->assertViewHas('report', fn (array $report) => $report['metrics']['paid_versions_total'] === 1
            && $report['metrics']['revenue_total'] === 1000 && $report['metrics']['revenue_period'] === 1000);
});

test('monthly and period revenue uses paid_at and excludes legacy baseline dates', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC'));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $oldCreated = aaResume($owner, 'Created earlier');
    $currentVersion = aaVersion($oldCreated, 1, 'prepared', now()->subMonths(2));
    $current = aaPayment($owner, $oldCreated, $currentVersion, 'succeeded', CarbonImmutable::parse('2026-06-14 11:00:00', 'UTC'));
    $otherResume = aaResume($owner, 'Paid previously');
    aaPayment($owner, $otherResume, aaVersion($otherResume), 'succeeded', CarbonImmutable::parse('2026-05-01 11:00:00', 'UTC'));
    $legacyResume = aaResume($owner, 'Legacy version');
    aaPayment($owner, $legacyResume, aaVersion($legacyResume, 1, 'legacy_baseline'), 'succeeded', now());

    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'custom', 'date_from' => '2026-06-01', 'date_to' => '2026-06-30']))
        ->assertViewHas('report', fn (array $report) => $report['metrics']['paid_versions_total'] === 3
            && $report['metrics']['paid_versions_period'] === 1 && $report['metrics']['revenue_period'] === 1000
            && $report['monthly_revenue'] === ['2026-06' => 1000]
            && $report['daily'][13]['date'] === '2026-06-14' && $report['daily'][13]['revenue'] === 1000);
    expect($current->fresh()->paid_at->toDateString())->toBe('2026-06-14');
    $this->travelBack();
});

test('analytics comparisons use the immediately preceding period of equal length', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC'));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()->subYear()]);
    User::factory()->create(['created_at' => now()->subDays(8)]);
    User::factory()->create(['created_at' => now()->subDays(2)]);
    User::factory()->create(['created_at' => now()->subDay()]);
    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => '7d']))
        ->assertViewHas('report', fn (array $report) => $report['metrics']['new_users_period'] === 2
            && $report['previous']['users'] === 1 && $report['comparison']['users'] === 100.0);
    $this->travelBack();
});

test('conversion cohorts use new-account denominator and period version conversion uses created versions', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC'));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()->subYear()]);
    $newBuyer = User::factory()->create(['created_at' => now()->subDays(2)]);
    $newNoActivity = User::factory()->create(['created_at' => now()->subDays(2)]);
    $resume = aaResume($newBuyer, 'Cohort CV');
    $version = aaVersion($resume);
    aaPayment($newBuyer, $resume, $version, 'succeeded');
    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => '30d']))
        ->assertViewHas('report', fn (array $report) => $report['metrics']['new_users_period'] === 2
            && $report['metrics']['users_cohort_with_resume'] === 1
            && $report['metrics']['users_cohort_with_payment_attempt'] === 1
            && $report['metrics']['users_cohort_with_paid_version'] === 1
            && $report['metrics']['conversion_user_to_payment_attempt'] === 50.0
            && $report['metrics']['conversion_user_to_resume'] === 50.0
            && $report['metrics']['conversion_user_to_paid_version'] === 50.0
            && $report['metrics']['conversion_version_to_paid'] === 100.0);
    $this->travelBack();
});

test('zero denominators and empty data render as insufficient or zero without division errors', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC'));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()->subYear()]);
    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'today']))
        ->assertOk()->assertSee('Aucune donnée réelle')->assertSee('Données insuffisantes')->assertSee('0 FCFA')
        ->assertViewHas('report', fn (array $report) => $report['metrics']['new_users_period'] === 0
            && $report['metrics']['conversion_user_to_resume'] === null
            && $report['metrics']['conversion_user_to_paid_version'] === null
            && $report['metrics']['conversion_version_to_paid'] === null
            && $report['metrics']['average_revenue_per_paid_version'] === null
            && array_sum($report['payment_statuses']) === 0);
    $this->travelBack();
});

test('analytics report provides dynamic summaries and text table data for charts', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()->subYear()]);
    $user = User::factory()->create();
    $resume = aaResume($user, 'Summary CV');
    aaVersion($resume);
    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'today']))
        ->assertSee('1 nouveau(x) compte(s) enregistré(s)')
        ->assertSee('CV créés par jour')->assertSee('Versions normales par jour')
        ->assertSee('Versions legacy_baseline par jour')->assertSee('Afficher les valeurs accessibles')
        ->assertSee('Comparaison des périodes équivalentes')->assertSee('Tentatives cumulées')
        ->assertSee('Inscrits avec au moins une tentative')->assertSee('sm:grid-cols-2')->assertSee('overflow-x-auto');
});

test('analytics CSV export is protected filtered and contains aggregates without personal or secret data', function () {
    $this->withoutVite()->get(route('admin.analytics.export'))->assertRedirect(route('login'));
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.analytics.export'))->assertForbidden();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $sensitiveOwner = User::factory()->create(['name' => 'PRIVATE OWNER NAME', 'email' => 'private@example.test']);
    $resume = aaResume($sensitiveOwner, 'Sensitive CV');
    aaPayment($sensitiveOwner, $resume, aaVersion($resume));
    $response = $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.export', ['period' => 'today']));
    $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertHeader('content-disposition', 'attachment; filename=cv-maker-analytics-'.now()->toDateString().'-'.now()->toDateString().'.csv');
    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($content)->toContain('Période')->toContain('Revenu admissible sur la période (XOF)')->toContain('Évolution quotidienne')
        ->and($content)->not->toContain('PRIVATE OWNER NAME')->not->toContain('private@example.test')->not->toContain('Sensitive CV');
});

test('analytics export uses the same custom period filters and blocks overlong periods', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $response = $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.export', [
        'period' => 'custom', 'date_from' => '2026-06-01', 'date_to' => '2026-06-03',
    ]));
    $response->assertOk();
    expect($response->streamedContent())->toContain('2026-06-01')->toContain('2026-06-03');
    $this->get(route('admin.analytics.export', ['period' => 'custom', 'date_from' => '2024-01-01', 'date_to' => '2025-01-02']))
        ->assertSessionHasErrors('date_to');
});

test('analytics routes are GET only and the page has no business mutation controls', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->getName() ?? '', 'admin.analytics.'));
    expect($routes)->toHaveCount(2);
    foreach ($routes as $route) {
        expect($route->methods())->toContain('GET')->and($route->methods())->not->toContain('POST')
            ->and($route->methods())->not->toContain('PUT')->and($route->methods())->not->toContain('PATCH')
            ->and($route->methods())->not->toContain('DELETE');
    }
    $this->withoutVite()->actingAs($admin)->get(route('admin.analytics.index'))
        ->assertDontSee('Confirmer le paiement')->assertDontSee('Rembourser')->assertDontSee('Modifier le CV')
        ->assertDontSee('Supprimer')->assertDontSee('password')->assertDontSee('remember_token');
});

function dropAnalyticsPaymentTriggers(): void
{
    foreach (['payments_validate_version_insert', 'payments_validate_version_update', 'payments_prevent_duplicate_paid_insert', 'payments_prevent_duplicate_paid_update', 'payments_price_immutable'] as $trigger) {
        DB::statement('DROP TRIGGER IF EXISTS '.$trigger);
    }
}
