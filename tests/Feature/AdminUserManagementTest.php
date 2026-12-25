<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function adminUsersResume(User $user, string $title): Resume
{
    return Resume::create([
        'user_id' => $user->id,
        'title' => $title,
        'language' => 'fr',
        'template' => 'modern',
        'status' => 'draft',
    ]);
}

function adminUsersVersion(Resume $resume, int $number = 1, string $source = 'prepared'): ResumeVersion
{
    return ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => $number,
        'snapshot' => ['title' => $resume->title, 'experiences' => []],
        'content_hash' => hash('sha256', 'admin-user-'.$resume->id.'-'.$number.'-'.$source),
        'source' => $source,
    ]);
}

function adminUsersPayment(User $user, Resume $resume, ResumeVersion $version, string $scenario): Payment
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

test('visitors and standard users cannot access either user administration page', function () {
    $this->withoutVite()
        ->get(route('admin.users.index'))
        ->assertRedirect(route('login'));

    $this->get(route('admin.users.show', 1))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('admin.users.show', $user))->assertForbidden();
});

test('administrators can see the paginated user list and its account fields', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Account']);
    $listedUser = User::factory()->create([
        'name' => 'Aminata Traore',
        'email' => 'aminata@example.test',
    ]);
    adminUsersResume($listedUser, 'CV principal');
    adminUsersResume($listedUser, 'CV secondaire');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertViewIs('admin.users.index')
        ->assertSee('Aminata Traore')
        ->assertSee('aminata@example.test')
        ->assertSee('Administrateur')
        ->assertSee('Utilisateur')
        ->assertSee('CV créés')
        ->assertSee('2');
});

test('user search matches names and email addresses', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    User::factory()->create(['name' => 'Fanta Coulibaly', 'email' => 'fanta@example.test']);
    User::factory()->create(['name' => 'Moussa Keita', 'email' => 'moussa@example.test']);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'Fanta']))
        ->assertOk()
        ->assertSee('Fanta Coulibaly')
        ->assertDontSee('Moussa Keita')
        ->assertViewHas('users', fn ($users) => $users->total() === 1);

    $this->get(route('admin.users.index', ['search' => 'moussa@example.test']))
        ->assertOk()
        ->assertSee('Moussa Keita')
        ->assertDontSee('Fanta Coulibaly')
        ->assertViewHas('users', fn ($users) => $users->total() === 1);
});

test('role filtering returns only the selected role', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Second Admin']);
    User::factory()->create(['role' => User::ROLE_USER, 'name' => 'Standard Account']);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.index', ['role' => User::ROLE_ADMIN]))
        ->assertOk()
        ->assertSee('Second Admin')
        ->assertDontSee('Standard Account')
        ->assertViewHas('users', fn ($users) => $users->total() === 2);

    $this->get(route('admin.users.index', ['role' => User::ROLE_USER]))
        ->assertOk()
        ->assertSee('Standard Account')
        ->assertDontSee('Second Admin')
        ->assertViewHas('users', fn ($users) => $users->total() === 1);
});

test('user pagination preserves filters and reports the result total', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    User::factory()->count(17)->create(['role' => User::ROLE_USER]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.index', ['role' => User::ROLE_USER]))
        ->assertOk()
        ->assertViewHas('users', function ($users): bool {
            return $users->total() === 17
                && $users->count() === 15
                && str_contains($users->url(2), 'role=user');
        });

    $this->get(route('admin.users.index', ['role' => User::ROLE_USER, 'page' => 2]))
        ->assertOk()
        ->assertViewHas('users', fn ($users) => $users->total() === 17 && $users->count() === 2);
});

test('registration date sorting supports newest and oldest first', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'created_at' => now()->subDays(30)]);
    $oldest = User::factory()->create(['created_at' => now()->subDays(20)]);
    $newest = User::factory()->create(['created_at' => now()->subDays(2)]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.index', ['sort' => 'oldest']))
        ->assertViewHas('users', fn ($users) => $users->items()[0]->is($admin));

    $this->get(route('admin.users.index', ['sort' => 'newest']))
        ->assertViewHas('users', fn ($users) => $users->items()[0]->is($newest));

    expect($oldest->id)->not->toBe($newest->id);
});

test('administrator can consult user profile and accurate platform activity totals', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $user = User::factory()->create([
        'name' => 'Modibo Test',
        'email' => 'modibo@example.test',
    ]);
    $firstResume = adminUsersResume($user, 'Premier CV');
    $secondResume = adminUsersResume($user, 'Second CV');
    $firstPaidVersion = adminUsersVersion($firstResume);
    $failedVersion = adminUsersVersion($firstResume, 2);
    $pendingVersion = adminUsersVersion($secondResume);

    adminUsersPayment($user, $firstResume, $firstPaidVersion, 'succeeded');
    adminUsersPayment($user, $firstResume, $failedVersion, 'failed');
    adminUsersPayment($user, $secondResume, $pendingVersion, 'pending');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertOk()
        ->assertViewIs('admin.users.show')
        ->assertSee('Modibo Test')
        ->assertSee('modibo@example.test')
        ->assertViewHas('stats', function (array $stats): bool {
            return $stats['resumes'] === 2
                && $stats['versions'] === 3
                && $stats['paid_versions'] === 1
                && $stats['payment_attempts'] === 3
                && $stats['eligible_payments_total'] === 1000;
        });
});

test('failed pending and cancelled attempts are not counted as eligible revenue', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $user = User::factory()->create();
    $resume = adminUsersResume($user, 'CV pour statuts');
    $paidVersion = adminUsersVersion($resume);
    $failedVersion = adminUsersVersion($resume, 2);
    $pendingVersion = adminUsersVersion($resume, 3);
    $cancelledVersion = adminUsersVersion($resume, 4);

    adminUsersPayment($user, $resume, $paidVersion, 'succeeded');
    adminUsersPayment($user, $resume, $failedVersion, 'failed');
    adminUsersPayment($user, $resume, $pendingVersion, 'pending');
    adminUsersPayment($user, $resume, $cancelledVersion, 'cancelled');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertViewHas('stats', fn (array $stats) => $stats['payment_attempts'] === 4
            && $stats['paid_versions'] === 1
            && $stats['eligible_payments_total'] === 1000);
});

test('duplicate paid payment records do not double count a paid version', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $user = User::factory()->create();
    $resume = adminUsersResume($user, 'CV doublon');
    $version = adminUsersVersion($resume);
    adminUsersPayment($user, $resume, $version, 'succeeded');

    DB::statement('DROP TRIGGER payments_prevent_duplicate_paid_insert');
    DB::statement('DROP TRIGGER payments_validate_version_insert');
    DB::table('payments')->insert([
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => PaymentSimulationService::AMOUNT,
        'currency' => PaymentSimulationService::CURRENCY,
        'provider' => 'legacy-import',
        'transaction_id' => 'ADMIN-DUPLICATE-'.Str::uuid(),
        'status' => Payment::STATUS_PAID,
        'paid_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertViewHas('stats', fn (array $stats) => $stats['payment_attempts'] === 2
            && $stats['paid_versions'] === 1
            && $stats['eligible_payments_total'] === 1000);
});

test('unknown user identifiers return not found', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.show', 999999))
        ->assertNotFound();
});

test('user detail never renders password hashes or remember tokens', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $user = User::factory()->create([
        'password' => 'secret-password-not-rendered',
        'remember_token' => 'private-remember-token-value',
    ]);
    $passwordHash = $user->getRawOriginal('password');
    $rememberToken = $user->getRawOriginal('remember_token');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertOk()
        ->assertDontSee($passwordHash)
        ->assertDontSee($rememberToken)
        ->assertDontSee('secret-password-not-rendered');
});
