<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function adminResumesCreateResume(User $owner, string $title, array $attributes = []): Resume
{
    return Resume::create(array_merge([
        'user_id' => $owner->id,
        'title' => $title,
        'language' => 'fr',
        'template' => 'modern',
        'status' => 'draft',
    ], $attributes));
}

function adminResumesCreateVersion(Resume $resume, int $number = 1, string $source = 'prepared', array $snapshot = []): ResumeVersion
{
    return ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => $number,
        'snapshot' => array_merge(['title' => $resume->title, 'experiences' => []], $snapshot),
        'content_hash' => hash('sha256', 'admin-resume-'.$resume->id.'-'.$number.'-'.$source),
        'source' => $source,
    ]);
}

function adminResumesCreatePayment(User $owner, Resume $resume, ResumeVersion $version, string $scenario): Payment
{
    $payment = Payment::create([
        'user_id' => $owner->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => PaymentSimulationService::AMOUNT,
        'currency' => PaymentSimulationService::CURRENCY,
        'provider' => 'simulation',
        'status' => Payment::STATUS_PENDING,
    ]);

    return app(PaymentSimulationService::class)->simulate($payment, $scenario);
}

test('visitors are redirected and standard users receive forbidden on all resume admin pages', function () {
    $this->withoutVite()->get(route('admin.resumes.index'))->assertRedirect(route('login'));
    $this->get(route('admin.resumes.show', 5))->assertRedirect(route('login'));
    $this->get(route('admin.resumes.versions.show', [5, 1]))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $resume = adminResumesCreateResume($user, 'Privé');
    $version = adminResumesCreateVersion($resume);

    $this->actingAs($user)->get(route('admin.resumes.index'))->assertForbidden();
    $this->get(route('admin.resumes.show', $resume))->assertForbidden();
    $this->get(route('admin.resumes.versions.show', [$resume, $version]))->assertForbidden();
});

test('administrators can view the CV list and CVs from multiple owners', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $firstOwner = User::factory()->create(['name' => 'Awa Traore', 'email' => 'awa@example.test']);
    $secondOwner = User::factory()->create(['name' => 'Boubacar Diallo', 'email' => 'boubacar@example.test']);
    adminResumesCreateResume($firstOwner, 'CV Comptabilité');
    adminResumesCreateResume($secondOwner, 'CV Ingénieur');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.index'))
        ->assertOk()
        ->assertViewIs('admin.resumes.index')
        ->assertSee('CV de la plateforme')
        ->assertSee('CV Comptabilité')
        ->assertSee('Awa Traore')
        ->assertSee('awa@example.test')
        ->assertSee('CV Ingénieur')
        ->assertSee('Boubacar Diallo')
        ->assertSee('/admin/resumes');
});

test('CV search matches title owner name and owner email', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $firstOwner = User::factory()->create(['name' => 'Mariam Cisse', 'email' => 'mariam@example.test']);
    $secondOwner = User::factory()->create(['name' => 'Ibrahim Sissoko', 'email' => 'ibrahim@example.test']);
    adminResumesCreateResume($firstOwner, 'CV de contrôle qualité');
    adminResumesCreateResume($secondOwner, 'Profil professionnel');

    foreach (['contrôle qualité', 'Mariam Cisse', 'mariam@example.test'] as $search) {
        $this->withoutVite()->actingAs($admin)
            ->get(route('admin.resumes.index', ['search' => $search]))
            ->assertOk()
            ->assertSee('CV de contrôle qualité')
            ->assertDontSee('Profil professionnel')
            ->assertViewHas('resumes', fn ($resumes) => $resumes->total() === 1);
    }
});

test('version filters distinguish CVs that have versions from CVs without versions', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $withVersions = adminResumesCreateResume($owner, 'CV versionné');
    $withoutVersions = adminResumesCreateResume($owner, 'CV sans version');
    adminResumesCreateVersion($withVersions);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.index', ['versions' => 'with']))
        ->assertOk()
        ->assertSee('CV versionné')
        ->assertDontSee('CV sans version')
        ->assertViewHas('resumes', fn ($resumes) => $resumes->total() === 1);

    $this->get(route('admin.resumes.index', ['versions' => 'without']))
        ->assertOk()
        ->assertSee('CV sans version')
        ->assertDontSee('CV versionné')
        ->assertViewHas('resumes', fn ($resumes) => $resumes->total() === 1);
});

test('CV sorting supports creation date and last update in both directions', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $older = adminResumesCreateResume($owner, 'Ancien CV');
    $newer = adminResumesCreateResume($owner, 'Nouveau CV');
    DB::table('resumes')->where('id', $older->id)->update([
        'created_at' => now()->subDays(20),
        'updated_at' => now()->subDay(),
    ]);
    DB::table('resumes')->where('id', $newer->id)->update([
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDays(10),
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.index', ['sort' => 'oldest']))
        ->assertViewHas('resumes', fn ($resumes) => $resumes->items()[0]->is($older));
    $this->get(route('admin.resumes.index', ['sort' => 'newest']))
        ->assertViewHas('resumes', fn ($resumes) => $resumes->items()[0]->is($newer));
    $this->get(route('admin.resumes.index', ['sort' => 'updated_newest']))
        ->assertViewHas('resumes', fn ($resumes) => $resumes->items()[0]->is($older));
    $this->get(route('admin.resumes.index', ['sort' => 'updated_oldest']))
        ->assertViewHas('resumes', fn ($resumes) => $resumes->items()[0]->is($newer));
});

test('CV pagination preserves search filters and sorting and reports total results', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create(['name' => 'Pagination Owner']);
    for ($index = 1; $index <= 16; $index++) {
        adminResumesCreateResume($owner, 'Pagination CV '.$index);
    }

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.index', [
            'search' => 'Pagination',
            'versions' => 'without',
            'sort' => 'oldest',
        ]))
        ->assertOk()
        ->assertViewHas('resumes', function ($resumes): bool {
            $pageTwo = $resumes->url(2);

            return $resumes->total() === 16
                && $resumes->perPage() === 15
                && $resumes->count() === 15
                && str_contains($pageTwo, 'search=Pagination')
                && str_contains($pageTwo, 'versions=without')
                && str_contains($pageTwo, 'sort=oldest');
        });
});

test('admin CV detail shows exact version, payment, and legacy counts without snapshot content', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create(['name' => 'CV Owner', 'email' => 'owner@example.test']);
    $resume = adminResumesCreateResume($owner, 'CV visible sans snapshot');
    $paidVersion = adminResumesCreateVersion($resume, 1, 'prepared', ['secret_snapshot_text' => 'SNAPSHOT-PRIVATE-CONTENT']);
    $failedVersion = adminResumesCreateVersion($resume, 2);
    $legacyVersion = adminResumesCreateVersion($resume, 3, 'legacy_baseline');
    $unpaidVersion = adminResumesCreateVersion($resume, 4);

    adminResumesCreatePayment($owner, $resume, $paidVersion, 'succeeded');
    adminResumesCreatePayment($owner, $resume, $failedVersion, 'failed');
    adminResumesCreatePayment($owner, $resume, $legacyVersion, 'succeeded');
    adminResumesCreatePayment($owner, $resume, $unpaidVersion, 'pending');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.show', $resume))
        ->assertOk()
        ->assertViewIs('admin.resumes.show')
        ->assertSee('CV visible sans snapshot')
        ->assertSee('owner@example.test')
        ->assertSee('legacy_baseline')
        ->assertSee('Payées')
        ->assertDontSee('SNAPSHOT-PRIVATE-CONTENT')
        ->assertViewHas('stats', function (array $stats): bool {
            return $stats['versions_total'] === 4
                && $stats['normal_versions'] === 3
                && $stats['legacy_versions'] === 1
                && $stats['paid_versions'] === 2
                && $stats['unpaid_versions'] === 2
                && $stats['payment_attempts'] === 4
                && $stats['eligible_total'] === 2000;
        });
});

test('incoherent amount currency owner or CV links are excluded from CV revenue', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $resume = adminResumesCreateResume($owner, 'CV financement');
    $validVersion = adminResumesCreateVersion($resume);
    $wrongAmountResume = adminResumesCreateResume($owner, 'CV montant incorrect');
    $wrongAmountVersion = adminResumesCreateVersion($wrongAmountResume);
    $wrongCurrencyResume = adminResumesCreateResume($owner, 'CV devise incorrecte');
    $wrongCurrencyVersion = adminResumesCreateVersion($wrongCurrencyResume);
    $foreignResume = adminResumesCreateResume($otherOwner, 'CV autre propriétaire');
    $foreignVersion = adminResumesCreateVersion($foreignResume);
    adminResumesCreatePayment($owner, $resume, $validVersion, 'succeeded');

    DB::statement('DROP TRIGGER payments_validate_version_insert');
    DB::statement('DROP TRIGGER payments_prevent_duplicate_paid_insert');
    foreach ([
        [$owner, $wrongAmountResume, $wrongAmountVersion, 500, 'XOF'],
        [$owner, $wrongCurrencyResume, $wrongCurrencyVersion, 1000, 'USD'],
        [$owner, $resume, $foreignVersion, 1000, 'XOF'],
        [$otherOwner, $foreignResume, $foreignVersion, 1000, 'XOF'],
    ] as [$paymentOwner, $paymentResume, $paymentVersion, $amount, $currency]) {
        DB::table('payments')->insert([
            'user_id' => $paymentOwner->id,
            'resume_id' => $paymentResume->id,
            'resume_version_id' => $paymentVersion->id,
            'amount' => $amount,
            'currency' => $currency,
            'provider' => 'legacy-import',
            'transaction_id' => 'INCOHERENT-'.Str::uuid(),
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.show', $resume))
        ->assertViewHas('stats', fn (array $stats) => $stats['paid_versions'] === 1
            && $stats['eligible_total'] === 1000);
});

test('duplicate paid payment rows contribute only once per CV version', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $resume = adminResumesCreateResume($owner, 'CV paiement dupliqué');
    $version = adminResumesCreateVersion($resume);
    adminResumesCreatePayment($owner, $resume, $version, 'succeeded');

    DB::statement('DROP TRIGGER payments_prevent_duplicate_paid_insert');
    DB::statement('DROP TRIGGER payments_validate_version_insert');
    DB::table('payments')->insert([
        'user_id' => $owner->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'legacy-import',
        'transaction_id' => 'DUPLICATE-'.Str::uuid(),
        'status' => Payment::STATUS_PAID,
        'paid_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.show', $resume))
        ->assertViewHas('stats', fn (array $stats) => $stats['payment_attempts'] === 2
            && $stats['paid_versions'] === 1
            && $stats['eligible_total'] === 1000);
});

test('a CV identifier that does not exist returns 404', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.show', 999999))
        ->assertNotFound();
});

test('version detail shows its full hash and payment history without showing snapshot data', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create(['name' => 'Version Owner', 'email' => 'version-owner@example.test']);
    $resume = adminResumesCreateResume($owner, 'CV des versions');
    $version = adminResumesCreateVersion($resume, 1, 'legacy_baseline', ['secret_snapshot_text' => 'PRIVATE-SNAPSHOT-CONTENT']);
    adminResumesCreatePayment($owner, $resume, $version, 'failed');
    $pendingPayment = adminResumesCreatePayment($owner, $resume, $version, 'pending');
    $fullHash = $version->content_hash;

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.versions.show', [$resume, $version]))
        ->assertOk()
        ->assertViewIs('admin.resumes.versions.show')
        ->assertSee($fullHash)
        ->assertSee('legacy_baseline')
        ->assertSee('Version Owner')
        ->assertSee('En attente')
        ->assertSee('Échoué')
        ->assertSee('1 000 FCFA')
        ->assertDontSee('PRIVATE-SNAPSHOT-CONTENT')
        ->assertViewHas('isPaid', false);

    expect($pendingPayment->fresh()->status)->toBe(Payment::STATUS_PENDING);
});

test('a version belonging to another CV returns 404', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $firstResume = adminResumesCreateResume($owner, 'CV un');
    $secondResume = adminResumesCreateResume($owner, 'CV deux');
    $foreignVersion = adminResumesCreateVersion($secondResume);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.versions.show', [$firstResume, $foreignVersion]))
        ->assertNotFound();
});

test('a missing resume or version returns 404', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $resume = adminResumesCreateResume($owner, 'CV existant');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.versions.show', [$resume, 999999]))
        ->assertNotFound();
});

test('incoherent paid attempts are marked inadmissible and do not mark a version paid', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $resume = adminResumesCreateResume($owner, 'CV paiement incohérent');
    $version = adminResumesCreateVersion($resume);
    $otherResume = adminResumesCreateResume($owner, 'Autre CV');

    DB::statement('DROP TRIGGER payments_validate_version_insert');
    DB::table('payments')->insert([
        'user_id' => $owner->id,
        'resume_id' => $otherResume->id,
        'resume_version_id' => $version->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'legacy-import',
        'transaction_id' => 'BAD-LINK-'.Str::uuid(),
        'status' => Payment::STATUS_PAID,
        'paid_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.versions.show', [$resume, $version]))
        ->assertOk()
        ->assertSee('Payé · non admissible')
        ->assertViewHas('isPaid', false);
});

test('no resume administration mutation routes or actions are available', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $resume = adminResumesCreateResume($owner, 'CV lecture seule');

    $adminResumeRoutes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->getName() ?? '', 'admin.resumes.'));

    expect($adminResumeRoutes)->toHaveCount(3);
    foreach ($adminResumeRoutes as $route) {
        expect($route->methods())->toContain('GET')
            ->and($route->methods())->not->toContain('POST')
            ->and($route->methods())->not->toContain('PUT')
            ->and($route->methods())->not->toContain('PATCH')
            ->and($route->methods())->not->toContain('DELETE');
    }

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.resumes.show', $resume))
        ->assertDontSee('Modifier')
        ->assertDontSee('Supprimer')
        ->assertDontSee('Télécharger');
});
