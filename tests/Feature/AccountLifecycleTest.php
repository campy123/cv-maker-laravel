<?php

use App\Models\Payment;
use App\Models\PersonalInformation;
use App\Models\Resume;
use App\Models\User;
use App\Services\ResumeVersionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Support\Str;

function lifecycleResume(User $user, string $template = 'modern'): Resume
{
    $resume = Resume::create([
        'user_id' => $user->id,
        'title' => 'Lifecycle CV',
        'language' => 'fr',
        'template' => $template,
        'status' => 'draft',
    ]);

    PersonalInformation::create([
        'resume_id' => $resume->id,
        'first_name' => 'Awa',
        'last_name' => 'Test',
        'professional_title' => 'Candidate',
    ]);

    return $resume;
}

function lifecyclePaidVersion(User $user, Resume $resume): App\Models\ResumeVersion
{
    $version = app(ResumeVersionService::class)->prepare($resume);
    $payment = Payment::create([
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulation',
        'status' => 'pending',
    ]);
    $payment->update([
        'status' => 'paid',
        'transaction_id' => 'LIFECYCLE-' . Str::uuid(),
        'paid_at' => now(),
    ]);

    return $version;
}

function requestLifecycleDeletion(User $user): void
{
    test()->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/profile');
    // Refresh the authenticated model because the lifecycle service updates a locked instance.
    test()->actingAs($user->fresh());
}

it('lets an active user use the CV flow and records a deferred deletion request without deleting data', function () {
    $user = User::factory()->create();
    $resume = lifecycleResume($user);
    $version = lifecyclePaidVersion($user, $resume);
    $paymentId = $version->payments()->firstOrFail()->id;

    $this->actingAs($user)->post(route('resumes.store'), [
        'title' => 'Second CV', 'language' => 'fr', 'template' => 'modern',
    ])->assertRedirect();

    $this->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')
        ->assertSessionHas('account_notice');

    expect($user->fresh()->account_status)->toBe(User::ACCOUNT_STATUS_PENDING_DELETION)
        ->and($user->fresh()->deletion_requested_at)->not->toBeNull()
        ->and($user->fresh()->scheduled_deletion_at)->toBeNull();
    $this->assertDatabaseHas('resumes', ['id' => $resume->id]);
    $this->assertDatabaseHas('resume_versions', ['id' => $version->id]);
    $this->assertDatabaseHas('payments', ['id' => $paymentId, 'status' => 'paid']);
});

it('blocks direct CV edits, creation, version preparation and new payment attempts while pending', function () {
    $user = User::factory()->create();
    $resume = lifecycleResume($user);
    $existingVersions = $resume->versions()->count();
    requestLifecycleDeletion($user);

    $this->post(route('resumes.store'), [
        'title' => 'Blocked CV', 'language' => 'fr', 'template' => 'modern',
    ])->assertForbidden();
    $this->patch('/profile', ['name' => 'Changed', 'email' => $user->email])->assertForbidden();
    $this->put(route('resumes.templates.update', $resume), ['template' => 'ats'])->assertForbidden();
    $this->get(route('resumes.download.page', $resume))->assertRedirect(route('profile.edit'));
    $this->post(route('payments.store', $resume), ['version_id' => 1])->assertForbidden();

    expect($resume->versions()->count())->toBe($existingVersions);
    $this->assertDatabaseCount('payments', 0);
});

it('keeps an eligible paid snapshot downloadable while policy is inactive', function () {
    $user = User::factory()->create();
    $resume = lifecycleResume($user);
    $version = lifecyclePaidVersion($user, $resume);
    requestLifecycleDeletion($user);

    $document = Mockery::mock(DomPdfDocument::class);
    $document->shouldReceive('setPaper')->once()->with('a4', 'portrait')->andReturnSelf();
    $document->shouldReceive('download')->once()->andReturn(response('paid lifecycle PDF', 200));
    Pdf::shouldReceive('loadView')->once()->with(
        'resumes.templates.modern',
        Mockery::type('array')
    )->andReturn($document);

    $this->get(route('resumes.versions.download', [$resume, $version]))
        ->assertOk()->assertSee('paid lifecycle PDF');

    $this->get(route('resumes.versions.index', $resume))
        ->assertOk()->assertSee('Version 1');
});

it('denies unpaid and foreign version access for a pending account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $resume = lifecycleResume($user);
    $unpaid = app(ResumeVersionService::class)->prepare($resume);
    $otherResume = lifecycleResume($other);
    $foreign = lifecyclePaidVersion($other, $otherResume);
    requestLifecycleDeletion($user);

    $this->get(route('resumes.versions.download', [$resume, $unpaid]))->assertForbidden();
    $this->get(route('resumes.versions.download', [$resume, $foreign]))->assertNotFound();
});

it('sets a scheduled date only when the policy is explicitly enabled and expires access at that date', function () {
    config(['account_lifecycle.deletion_policy_enabled' => true, 'account_lifecycle.retention_days' => 30]);
    $user = User::factory()->create();
    $resume = lifecycleResume($user);
    $version = lifecyclePaidVersion($user, $resume);
    requestLifecycleDeletion($user);

    expect($user->fresh()->scheduled_deletion_at->toDateString())->toBe(now()->addDays(30)->toDateString());
    $user->forceFill(['scheduled_deletion_at' => now()->subSecond()])->save();
    $this->actingAs($user->fresh());

    $this->get(route('resumes.versions.download', [$resume, $version]))->assertForbidden();
    $this->assertDatabaseHas('payments', ['resume_version_id' => $version->id, 'status' => 'paid']);
});

it('allows an account holder to cancel a pending request and restores active access', function () {
    $user = User::factory()->create();
    requestLifecycleDeletion($user);

    $this->actingAs($user->fresh())->patch(route('profile.deletion.cancel'))
        ->assertRedirect('/profile')
        ->assertSessionHas('status', 'account-deletion-cancelled');

    expect($user->fresh()->account_status)->toBe(User::ACCOUNT_STATUS_ACTIVE)
        ->and($user->fresh()->deletion_requested_at)->toBeNull()
        ->and($user->fresh()->scheduled_deletion_at)->toBeNull();
    $this->actingAs($user->fresh());
    $this->post(route('resumes.store'), ['title' => 'Restored', 'language' => 'fr', 'template' => 'modern'])
        ->assertRedirect();
});

it('keeps the last administrator protected and lets administrators inspect lifecycle status read-only', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->actingAs($admin)->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')->assertSessionHasErrorsIn('userDeletion', 'password');

    $user = User::factory()->create();
    requestLifecycleDeletion($user);
    $this->actingAs($admin)->get(route('admin.users.show', $user))
        ->assertOk()->assertSee('Suppression demandée')->assertSee('Demande reçue');
    $this->actingAs($admin)->get(route('admin.users.index', ['account_status' => 'pending_deletion']))
        ->assertOk()->assertSee($user->email);
    $this->get(route('admin.users.index', ['account_status' => 'expired']))
        ->assertOk()->assertDontSee($user->email);
});

it('keeps dry-run read-only and blocks final deletion while the policy is inactive', function () {
    $user = User::factory()->create();
    $resume = lifecycleResume($user);
    lifecyclePaidVersion($user, $resume);
    requestLifecycleDeletion($user);

    $this->artisan('accounts:process-expired-deletions --dry-run')
        ->expectsOutputToContain('policy is inactive')
        ->assertExitCode(0);
    $this->artisan('accounts:process-expired-deletions')
        ->expectsOutputToContain('Final deletion is disabled')
        ->assertExitCode(1);

    expect($user->fresh()->isPendingDeletion())->toBeTrue();
    $this->assertDatabaseHas('resumes', ['id' => $resume->id]);
    $this->assertDatabaseHas('payments', ['resume_id' => $resume->id, 'status' => 'paid']);
});
