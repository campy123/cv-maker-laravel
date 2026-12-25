<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function apmResume(User $owner, string $title = 'CV supervision'): Resume
{
    return Resume::create(['user_id' => $owner->id, 'title' => $title, 'language' => 'fr', 'template' => 'modern', 'status' => 'draft']);
}

function apmVersion(Resume $resume, int $number = 1, string $source = 'prepared'): ResumeVersion
{
    return ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => $number,
        'snapshot' => ['title' => $resume->title],
        'content_hash' => hash('sha256', 'apm-'.$resume->id.'-'.$number.'-'.$source),
        'source' => $source,
    ]);
}

function apmPayment(User $owner, Resume $resume, ResumeVersion $version, array $attributes = [], ?string $scenario = null): Payment
{
    $payment = Payment::create(array_merge([
        'user_id' => $owner->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulation',
        'status' => Payment::STATUS_PENDING,
        'transaction_id' => null,
        'paid_at' => null,
    ], $attributes));

    return $scenario ? app(PaymentSimulationService::class)->simulate($payment, $scenario) : $payment;
}

test('payment admin routes redirect guests and forbid standard users', function () {
    $this->withoutVite()->get(route('admin.payments.index'))->assertRedirect(route('login'));
    $this->get(route('admin.payments.show', 9999))->assertRedirect(route('login'));
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.payments.index'))->assertForbidden();
    $owner = User::factory()->create();
    $resume = apmResume($owner);
    $payment = apmPayment($owner, $resume, apmVersion($resume));
    $this->get(route('admin.payments.show', $payment))->assertForbidden();
});

test('admin can see payment records with relations and the navigation link', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create(['name' => 'Fatou Maiga', 'email' => 'fatou@example.test']);
    $resume = apmResume($owner, 'CV Assistante');
    $version = apmVersion($resume);
    $payment = apmPayment($owner, $resume, $version, [], 'succeeded');

    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index'))
        ->assertOk()->assertViewIs('admin.payments.index')
        ->assertSee('CV Assistante')->assertSee('Fatou Maiga')->assertSee('fatou@example.test')
        ->assertSee('Version #1')->assertSee((string) $payment->id)->assertSee($payment->transaction_id)
        ->assertSee('XOF')->assertSee('Paiements');
});

test('payment list search matches owner name email transaction reference and numeric id', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create(['name' => 'Aminata Coulibaly', 'email' => 'aminata@example.test']);
    $resume = apmResume($owner);
    $version = apmVersion($resume);
    $payment = apmPayment($owner, $resume, $version, ['transaction_id' => 'REF-CUSTOM-4821']);

    foreach (['Aminata', 'aminata@example.test', 'REF-CUSTOM-4821', (string) $payment->id] as $search) {
        $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index', ['search' => $search]))
            ->assertOk()->assertViewHas('payments', fn ($payments) => $payments->total() === 1 && $payments->first()->is($payment));
    }
});

test('each payment status and currency filters return only matching records', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    foreach ([Payment::STATUS_PAID => 'succeeded', Payment::STATUS_PENDING => null, Payment::STATUS_FAILED => 'failed', Payment::STATUS_CANCELLED => 'cancelled'] as $status => $scenario) {
        $resume = apmResume($owner, 'CV '.$status);
        $version = apmVersion($resume);
        apmPayment($owner, $resume, $version, [], $scenario);
    }
    dropRevenuePaymentTriggers();
    $currencyResume = apmResume($owner, 'CV EUR');
    apmPayment($owner, $currencyResume, apmVersion($currencyResume), ['currency' => 'EUR', 'amount' => 900]);

    foreach (Payment::STATUSES as $status) {
        $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index', ['status' => $status]))
            ->assertOk()->assertViewHas('payments', fn ($payments) => $payments->total() === ($status === Payment::STATUS_PENDING ? 2 : 1)
                && $payments->every(fn ($payment) => $payment->status === $status));
    }
    $this->get(route('admin.payments.index', ['currency' => 'EUR']))
        ->assertViewHas('payments', fn ($payments) => $payments->total() === 1 && $payments->first()->currency === 'EUR');
});

test('creation date filters and amount sorting work', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $entries = [];
    dropRevenuePaymentTriggers();
    foreach ([500, 1500, 1000] as $index => $amount) {
        $resume = apmResume($owner, 'CV date '.$index);
        $payment = apmPayment($owner, $resume, apmVersion($resume), ['amount' => $amount]);
        DB::table('payments')->where('id', $payment->id)->update(['created_at' => now()->subDays(4 - $index)]);
        $entries[] = $payment->fresh();
    }
    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index', [
        'date_from' => now()->subDays(3)->toDateString(), 'date_to' => now()->subDays(1)->toDateString(), 'sort' => 'amount_asc',
    ]))->assertViewHas('payments', fn ($payments) => $payments->total() === 2 && (float) $payments->first()->amount === 1000.0);
    $this->get(route('admin.payments.index', ['sort' => 'amount_desc']))
        ->assertViewHas('payments', fn ($payments) => (float) $payments->first()->amount === 1500.0);
    $this->get(route('admin.payments.index', ['sort' => 'oldest']))
        ->assertViewHas('payments', fn ($payments) => $payments->first()->id === $entries[0]->id);
});

test('pagination retains payment filters and reports the filtered count', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create(['name' => 'Paged payer']);
    for ($i = 1; $i <= 16; $i++) {
        $resume = apmResume($owner, 'Paged '.$i);
        apmPayment($owner, $resume, apmVersion($resume));
    }
    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index', ['search' => 'Paged', 'status' => 'pending', 'currency' => 'XOF', 'sort' => 'oldest']))
        ->assertViewHas('payments', function ($payments): bool {
            $url = $payments->url(2);
            return $payments->total() === 16 && $payments->perPage() === 15
                && str_contains($url, 'search=Paged') && str_contains($url, 'status=pending')
                && str_contains($url, 'currency=XOF') && str_contains($url, 'sort=oldest');
        });
});

test('empty payment list has a clear empty state', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index', ['status' => 'failed']))
        ->assertOk()->assertSee('Aucune transaction trouvée');
});

test('admin payment detail shows user CV version and coherence without secrets', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create(['name' => 'Detail Owner', 'email' => 'detail@example.test']);
    $resume = apmResume($owner, 'CV du détail');
    $version = apmVersion($resume, 1, 'legacy_baseline');
    $payment = apmPayment($owner, $resume, $version, [], 'succeeded');

    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.show', $payment))
        ->assertOk()->assertViewIs('admin.payments.show')->assertSee('Detail Owner')->assertSee('detail@example.test')
        ->assertSee('CV du détail')->assertSee('legacy_baseline')->assertSee($version->content_hash)
        ->assertSee('Cohérentes')->assertSee('Admissibilité au revenu')
        ->assertDontSee($owner->getRememberToken() ?? 'REMEMBER_TOKEN_SHOULD_NOT_APPEAR')
        ->assertDontSee('password')->assertDontSee('api_secret');
});

test('missing payment details return 404', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.show', 999999))->assertNotFound();
});

test('payment revenue excludes non-paid statuses wrong amount and other currencies', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    dropRevenuePaymentTriggers();
    foreach ([['paid', 1000, 'XOF', 'succeeded'], ['pending', 1000, 'XOF', null], ['failed', 1000, 'XOF', 'failed'], ['cancelled', 1000, 'XOF', 'cancelled'], ['paid', 700, 'XOF', 'succeeded'], ['paid', 1000, 'EUR', 'succeeded']] as $index => [$expected, $amount, $currency, $scenario]) {
        $resume = apmResume($owner, 'Revenue CV '.$index);
        $version = apmVersion($resume);
        if ($scenario) {
            $payment = apmPayment($owner, $resume, $version, [], $scenario);
            if ($amount !== 1000 || $currency !== 'XOF') {
                // Payment pricing is immutable; emulate malformed historical data in the isolated test DB.
                DB::table('payments')->where('id', $payment->id)->update(['amount' => $amount, 'currency' => $currency]);
            }
        } else {
            apmPayment($owner, $resume, $version, ['amount' => $amount, 'currency' => $currency]);
        }
    }
    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index'))
        ->assertViewHas('stats', fn (array $stats) => $stats['attempts'] === 6 && $stats['paid_attempts'] === 3
            && $stats['pending'] === 1 && $stats['failed'] === 1 && $stats['cancelled'] === 1
            && $stats['eligible_versions'] === 1 && $stats['revenue_total'] === 1000);
});

test('repeated eligible paid attempts count their version only once', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $resume = apmResume($owner);
    $version = apmVersion($resume);
    apmPayment($owner, $resume, $version, [], 'succeeded');
    dropRevenuePaymentTriggers();
    DB::table('payments')->insert([
        'user_id' => $owner->id, 'resume_id' => $resume->id, 'resume_version_id' => $version->id,
        'amount' => 1000, 'currency' => 'XOF', 'provider' => 'import', 'transaction_id' => 'DUP-'.Str::uuid(),
        'status' => 'paid', 'paid_at' => now()->subMinute(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index'))
        ->assertViewHas('stats', fn (array $stats) => $stats['attempts'] === 2 && $stats['paid_attempts'] === 2
            && $stats['eligible_versions'] === 1 && $stats['revenue_total'] === 1000);
});

test('monthly revenue uses paid_at excludes other months and legacy baselines', function () {
    $this->travelTo(now()->startOfMonth()->addDays(10));
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $currentResume = apmResume($owner, 'Current month');
    $current = apmPayment($owner, $currentResume, apmVersion($currentResume), [], 'succeeded');
    DB::table('payments')->where('id', $current->id)->update(['created_at' => now()->subMonths(2), 'paid_at' => now()->subDays(2)]);
    $oldResume = apmResume($owner, 'Old paid');
    $old = apmPayment($owner, $oldResume, apmVersion($oldResume), [], 'succeeded');
    DB::table('payments')->where('id', $old->id)->update(['created_at' => now(), 'paid_at' => now()->subMonth()]);
    $legacyResume = apmResume($owner, 'Legacy paid');
    $legacy = apmPayment($owner, $legacyResume, apmVersion($legacyResume, 1, 'legacy_baseline'), [], 'succeeded');
    DB::table('payments')->where('id', $legacy->id)->update(['paid_at' => now()]);

    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index'))
        ->assertViewHas('stats', fn (array $stats) => $stats['eligible_versions'] === 3
            && $stats['revenue_total'] === 3000 && $stats['revenue_month'] === 1000);
    $this->travelBack();
});

test('incoherent payment relations are identified and excluded from revenue', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $resume = apmResume($owner, 'CV mismatch');
    $version = apmVersion($resume);
    $payment = apmPayment($owner, $resume, $version, [], 'succeeded');
    $foreign = apmResume($otherOwner, 'Foreign resume');
    dropRevenuePaymentTriggers();
    DB::table('payments')->where('id', $payment->id)->update(['user_id' => $otherOwner->id, 'resume_id' => $foreign->id]);

    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.index'))
        ->assertOk()->assertSee('Liens incohérents')->assertViewHas('stats', fn (array $stats) => $stats['revenue_total'] === 0);
    $this->get(route('admin.payments.show', $payment))->assertOk()->assertSee('À vérifier')->assertSee('n’est pas retenue');
});

test('no payment administration mutation routes or controls exist', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $owner = User::factory()->create();
    $resume = apmResume($owner);
    $payment = apmPayment($owner, $resume, apmVersion($resume));
    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->getName() ?? '', 'admin.payments.'));
    expect($routes)->toHaveCount(2);
    foreach ($routes as $route) {
        expect($route->methods())->toContain('GET')->and($route->methods())->not->toContain('POST')
            ->and($route->methods())->not->toContain('PUT')->and($route->methods())->not->toContain('PATCH')
            ->and($route->methods())->not->toContain('DELETE');
    }
    $this->withoutVite()->actingAs($admin)->get(route('admin.payments.show', $payment))
        ->assertDontSee('Confirmer le paiement')->assertDontSee('Rembourser')->assertDontSee('Supprimer')
        ->assertDontSee('Annuler le paiement')->assertDontSee('Modifier le montant');
});

function dropRevenuePaymentTriggers(): void
{
    foreach (['payments_validate_version_insert', 'payments_validate_version_update', 'payments_prevent_duplicate_paid_insert', 'payments_prevent_duplicate_paid_update', 'payments_price_immutable'] as $trigger) {
        DB::statement('DROP TRIGGER IF EXISTS '.$trigger);
    }
}
