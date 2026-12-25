<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

function dashboardResume(User $user, array $attributes = []): Resume
{
    return Resume::create(array_merge([
        'user_id' => $user->id,
        'title' => 'Dashboard CV',
        'language' => 'fr',
        'template' => 'modern',
        'status' => 'draft',
    ], $attributes));
}

function dashboardVersion(Resume $resume, int $number = 1, string $source = 'prepared'): ResumeVersion
{
    return ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => $number,
        'snapshot' => ['title' => $resume->title, 'experiences' => []],
        'content_hash' => hash('sha256', $resume->id.'-'.$number.'-'.$source),
        'source' => $source,
    ]);
}

function dashboardPayment(User $user, Resume $resume, ResumeVersion $version, string $scenario = 'succeeded'): Payment
{
    $payment = Payment::create([
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => PaymentSimulationService::AMOUNT,
        'currency' => PaymentSimulationService::CURRENCY,
        'provider' => 'simulation',
        'status' => Payment::STATUS_PENDING,
    ]);

    return app(PaymentSimulationService::class)->simulate($payment, $scenario);
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
});

afterEach(function () {
    Carbon::setTestNow();
});

test('visitors are redirected and standard users are forbidden from the admin dashboard', function () {
    $this->withoutVite()->get('/admin')->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('an administrator can view the dashboard with its navigation and real data sections', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->withoutVite()->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertViewIs('admin.dashboard')
        ->assertSee('CV Maker')
        ->assertSee('Utilisateurs')
        ->assertSee('Bientôt')
        ->assertSee('Évolution des revenus')
        ->assertSee('Derniers paiements confirmés')
        ->assertSee('Navigation administrative mobile')
        ->assertSee('lg:flex')
        ->assertSee('lg:hidden')
        ->assertSee('sm:grid-cols-2')
        ->assertSee('xl:grid-cols-2');
});

test('the dashboard reports exact user resume and version counts', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    User::factory()->create(['role' => User::ROLE_USER, 'created_at' => now()->subDays(4)]);
    User::factory()->create(['role' => User::ROLE_USER, 'created_at' => now()->subDays(45)]);

    $resume = dashboardResume($admin);
    dashboardResume($admin, ['title' => 'Second CV', 'created_at' => now()->subDays(2)]);
    $normalVersion = dashboardVersion($resume);
    dashboardVersion($resume, 2);
    dashboardVersion($resume, 3, 'legacy_baseline');

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['users_total'] === 3
                && $metrics['admins_total'] === 1
                && $metrics['standard_users_total'] === 2
                && $metrics['users_last_30_days'] === 2
                && $metrics['resumes_total'] === 2
                && $metrics['resumes_last_30_days'] === 2
                && $metrics['versions_total'] === 3
                && $metrics['normal_versions_total'] === 2
                && $metrics['legacy_versions_total'] === 1;
        });

    expect($normalVersion->source)->toBe('prepared');
});

test('only confirmed coherent XOF payments contribute to revenue', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $resume = dashboardResume($admin);
    $paidVersion = dashboardVersion($resume);
    $pendingVersion = dashboardVersion($resume, 2);
    $failedVersion = dashboardVersion($resume, 3);
    $cancelledVersion = dashboardVersion($resume, 4);

    dashboardPayment($admin, $resume, $paidVersion, 'succeeded');
    dashboardPayment($admin, $resume, $pendingVersion, 'pending');
    dashboardPayment($admin, $resume, $failedVersion, 'failed');
    dashboardPayment($admin, $resume, $cancelledVersion, 'cancelled');

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['payments_paid'] === 1
                && $metrics['payments_pending'] === 1
                && $metrics['payments_failed'] === 1
                && $metrics['payments_cancelled'] === 1
                && $metrics['paid_versions'] === 1
                && $metrics['revenue_total'] === 1000;
        });
});

test('incoherent resume links and unexpected amount or currency do not count as revenue', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $otherUser = User::factory()->create();
    $resume = dashboardResume($admin);
    $validVersion = dashboardVersion($resume);
    dashboardPayment($admin, $resume, $validVersion);

    $wrongAmountResume = dashboardResume($admin, ['title' => 'Wrong amount CV']);
    $wrongAmountVersion = dashboardVersion($wrongAmountResume);
    $wrongCurrencyResume = dashboardResume($admin, ['title' => 'Wrong currency CV']);
    $wrongCurrencyVersion = dashboardVersion($wrongCurrencyResume);
    $foreignResume = dashboardResume($otherUser, ['title' => 'Foreign CV']);
    $foreignVersion = dashboardVersion($foreignResume);

    DB::statement('DROP TRIGGER payments_validate_version_insert');
    foreach ([
        [$wrongAmountResume, $wrongAmountVersion, 500, 'XOF'],
        [$wrongCurrencyResume, $wrongCurrencyVersion, 1000, 'USD'],
        [$resume, $foreignVersion, 1000, 'XOF'],
    ] as [$paymentResume, $paymentVersion, $amount, $currency]) {
        DB::table('payments')->insert([
            'user_id' => $admin->id,
            'resume_id' => $paymentResume->id,
            'resume_version_id' => $paymentVersion->id,
            'amount' => $amount,
            'currency' => $currency,
            'provider' => 'legacy-import',
            'transaction_id' => 'INVALID-'.Illuminate\Support\Str::uuid(),
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['paid_versions'] === 1
                && $metrics['revenue_total'] === 1000
                && $metrics['revenue_last_30_days'] === 1000;
        });
});

test('a paid version is counted once even if legacy data has duplicate paid records', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $resume = dashboardResume($admin);
    $version = dashboardVersion($resume);
    $payment = dashboardPayment($admin, $resume, $version);

    DB::statement('DROP TRIGGER payments_prevent_duplicate_paid_insert');
    DB::statement('DROP TRIGGER payments_validate_version_insert');
    DB::table('payments')->insert([
        'user_id' => $admin->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => PaymentSimulationService::AMOUNT,
        'currency' => PaymentSimulationService::CURRENCY,
        'provider' => 'legacy-import',
        'transaction_id' => 'DUPLICATE-'.Illuminate\Support\Str::uuid(),
        'status' => Payment::STATUS_PAID,
        'paid_at' => now()->subDay(),
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['payments_paid'] === 2
                && $metrics['paid_versions'] === 1
                && $metrics['revenue_total'] === 1000;
        });

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PAID);
});

test('legacy baseline payments count toward valid cumulative revenue but not recent revenue or activity', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $resume = dashboardResume($admin);
    $legacyVersion = dashboardVersion($resume, 1, 'legacy_baseline');
    $currentVersion = dashboardVersion($resume, 2, 'prepared');

    dashboardPayment($admin, $resume, $legacyVersion);
    dashboardPayment($admin, $resume, $currentVersion);

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['paid_versions'] === 2
                && $metrics['revenue_total'] === 2000
                && $metrics['revenue_last_30_days'] === 1000;
        })
        ->assertViewHas('recentPaidVersions', fn ($rows) => $rows->count() === 1)
        ->assertSee('date de confirmation historique peut ne pas être fiable');
});

test('revenue in the last thirty days is based on confirmation date and unique versions', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $resume = dashboardResume($admin);
    $recentVersion = dashboardVersion($resume, 1);
    $olderVersion = dashboardVersion($resume, 2);

    $recent = dashboardPayment($admin, $resume, $recentVersion);
    $old = dashboardPayment($admin, $resume, $olderVersion);
    $old->paid_at = now()->subDays(31);
    $old->save();

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['revenue_total'] === 2000
                && $metrics['revenue_last_30_days'] === 1000;
        });

    expect($recent->fresh()->paid_at->isToday())->toBeTrue();
});

test('monthly signups and revenue charts group records by month across six months', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()]);
    User::factory()->create(['role' => User::ROLE_USER, 'created_at' => Carbon::parse('2026-02-02 09:00:00')]);
    User::factory()->create(['role' => User::ROLE_USER, 'created_at' => Carbon::parse('2026-02-25 09:00:00')]);
    User::factory()->create(['role' => User::ROLE_USER, 'created_at' => Carbon::parse('2026-05-04 09:00:00')]);

    $resume = dashboardResume($admin);
    $februaryVersion = dashboardVersion($resume);
    $mayVersion = dashboardVersion($resume, 2);
    $februaryPayment = dashboardPayment($admin, $resume, $februaryVersion);
    $mayPayment = dashboardPayment($admin, $resume, $mayVersion);
    $februaryPayment->paid_at = Carbon::parse('2026-02-18 10:00:00');
    $februaryPayment->save();
    $mayPayment->paid_at = Carbon::parse('2026-05-22 10:00:00');
    $mayPayment->save();

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertViewHas('signupChart', function ($chart): bool {
            return $chart->firstWhere('key', '2026-02')['signups'] === 2
                && $chart->firstWhere('key', '2026-05')['signups'] === 1;
        })
        ->assertViewHas('revenueChart', function ($chart): bool {
            return $chart->firstWhere('key', '2026-02')['revenue'] === 1000
                && $chart->firstWhere('key', '2026-05')['revenue'] === 1000;
        });
});

test('the dashboard renders safely when there is no CV, version, or payment data', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'created_at' => now()->subYear(),
    ]);

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['users_total'] === 1
                && $metrics['admins_total'] === 1
                && $metrics['standard_users_total'] === 0
                && $metrics['resumes_total'] === 0
                && $metrics['versions_total'] === 0
                && $metrics['payments_paid'] === 0
                && $metrics['payments_pending'] === 0
                && $metrics['paid_versions'] === 0
                && $metrics['revenue_total'] === 0
                && $metrics['revenue_last_30_days'] === 0;
        })
        ->assertSee('Aucun revenu récent à afficher')
        ->assertSee('Aucune inscription sur la période')
        ->assertSee('Aucun CV créé');
});

test('recent activity shows only necessary labels and omits legacy payments', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $resume = dashboardResume($admin, ['title' => 'CV de démonstration']);
    $version = dashboardVersion($resume);
    dashboardPayment($admin, $resume, $version);

    $this->withoutVite()->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('CV de démonstration')
        ->assertSee($admin->name)
        ->assertSee('1 000 FCFA')
        ->assertDontSee($admin->makeVisible(['password'])->password);
});
