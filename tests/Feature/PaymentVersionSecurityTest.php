<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\PaymentSimulationService;
use App\Services\ResumeVersionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function paymentTestResume(User $user, array $attributes = []): Resume
{
    return Resume::create(array_merge([
        'user_id' => $user->id,
        'title' => 'Payment CV',
        'language' => 'fr',
        'template' => 'modern',
        'status' => 'draft',
    ], $attributes));
}

function createPendingVersionPayment(User $user, Resume $resume): Payment
{
    $version = app(ResumeVersionService::class)->prepare($resume);

    return Payment::create([
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => PaymentSimulationService::AMOUNT,
        'currency' => PaymentSimulationService::CURRENCY,
        'provider' => 'simulation',
        'status' => 'pending',
    ]);
}

it('creates one server-priced XOF pending payment linked to the selected version', function () {
    $user = User::factory()->create();
    $resume = paymentTestResume($user);
    $version = app(ResumeVersionService::class)->prepare($resume);

    $this->actingAs($user)->get(route('payments.create', $resume))
        ->assertOk()
        ->assertSee('1 000')
        ->assertSee('version_id');

    $this->actingAs($user)->post(route('payments.store', $resume), [
        'version_id' => $version->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulation',
        'status' => 'pending',
    ]);
});

it('handles successful, failed, cancelled, and pending simulation outcomes server-side', function (string $scenario, string $expected): void {
    $user = User::factory()->create();
    $resume = paymentTestResume($user);
    $payment = createPendingVersionPayment($user, $resume);

    $this->actingAs($user)->post(route('payments.test-paid', $payment), [
        'scenario' => $scenario,
    ])->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'id' => $payment->id,
        'status' => $expected,
    ]);

    if ($expected !== 'paid') {
        $this->actingAs($user)->get(route('resumes.download', $resume))
            ->assertRedirect(route('payments.create', [
                'resume' => $resume,
                'version_id' => $payment->resume_version_id,
            ]));
    }

    $this->actingAs($user)->get(route('payments.show', $payment))->assertOk();
    expect($payment->fresh()->resumeVersion->isPaid())->toBe($expected === 'paid');
})->with([
    'successful payment' => ['succeeded', 'paid'],
    'failed payment' => ['failed', 'failed'],
    'cancelled payment' => ['cancelled', 'cancelled'],
    'pending payment' => ['pending', 'pending'],
]);

it('rejects browser supplied amounts, currencies, or paid statuses', function () {
    $user = User::factory()->create();
    $resume = paymentTestResume($user);
    $version = app(ResumeVersionService::class)->prepare($resume);

    $this->actingAs($user)->post(route('payments.store', $resume), [
        'version_id' => $version->id,
        'amount' => 1,
        'currency' => 'USD',
        'status' => 'paid',
    ])->assertSessionHasErrors('payment');
    $this->assertDatabaseCount('payments', 0);

    $payment = createPendingVersionPayment($user, $resume);
    $this->post(route('payments.test-paid', $payment), [
        'status' => 'paid',
    ])->assertSessionHasErrors('scenario');

    expect($payment->fresh()->status)->toBe('pending')
        ->and($payment->fresh()->resumeVersion->isPaid())->toBeFalse();
});

it('denies payment attempts for another owner resume or a foreign resume version', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $ownerResume = paymentTestResume($owner);
    $otherResume = paymentTestResume($other);
    $foreignVersion = app(ResumeVersionService::class)->prepare($otherResume);

    $this->actingAs($other)->post(route('payments.store', $ownerResume), [
        'version_id' => $foreignVersion->id,
    ])->assertForbidden();

    $this->actingAs($owner)->post(route('payments.store', $ownerResume), [
        'version_id' => $foreignVersion->id,
    ])->assertNotFound();

    $this->assertDatabaseCount('payments', 0);
});

it('reuses a pending attempt on repeated submission and never charges a paid version again', function () {
    $user = User::factory()->create();
    $resume = paymentTestResume($user);
    $version = app(ResumeVersionService::class)->prepare($resume);

    $this->actingAs($user)->post(route('payments.store', $resume), [
        'version_id' => $version->id,
    ])->assertRedirect();
    $payment = Payment::query()->firstOrFail();

    $this->post(route('payments.store', $resume), [
        'version_id' => $version->id,
    ])->assertRedirect(route('payments.show', $payment));
    $this->assertDatabaseCount('payments', 1);

    $this->post(route('payments.test-paid', $payment), ['scenario' => 'succeeded'])->assertRedirect();
    $this->post(route('payments.test-paid', $payment), ['scenario' => 'failed'])->assertRedirect();

    expect($payment->fresh()->status)->toBe('paid')
        ->and($payment->fresh()->resumeVersion->isPaid())->toBeTrue();

    $this->post(route('payments.store', $resume), [
        'version_id' => $version->id,
    ])->assertRedirect(route('resumes.versions.download', [$resume, $version]));
    $this->assertDatabaseCount('payments', 1);
});

it('allows a new attempt after failure without changing the failed attempt', function () {
    $user = User::factory()->create();
    $resume = paymentTestResume($user);
    $first = createPendingVersionPayment($user, $resume);

    $this->actingAs($user)->post(route('payments.test-paid', $first), [
        'scenario' => 'failed',
    ])->assertRedirect();

    $this->post(route('payments.store', $resume), [
        'version_id' => $first->resume_version_id,
    ])->assertRedirect();

    expect($first->fresh()->status)->toBe('failed')
        ->and(Payment::where('resume_version_id', $first->resume_version_id)->count())->toBe(2)
        ->and(Payment::where('resume_version_id', $first->resume_version_id)->where('status', 'pending')->exists())->toBeTrue();
});

it('requires authentication and keeps simulation unavailable in production', function () {
    $user = User::factory()->create();
    $resume = paymentTestResume($user);
    $payment = createPendingVersionPayment($user, $resume);

    $this->post(route('payments.test-paid', $payment), ['scenario' => 'succeeded'])
        ->assertRedirect(route('login'));

    $this->withoutMiddleware();
    app()->detectEnvironment(fn () => 'production');
    $this->actingAs($user)->post(route('payments.test-paid', $payment), [
        'scenario' => 'succeeded',
    ])->assertNotFound();

    expect($payment->fresh()->status)->toBe('pending');
});

it('does not unlock a version using a paid payment linked to another resume', function () {
    $user = User::factory()->create();
    $resumeA = paymentTestResume($user, ['title' => 'CV A']);
    $resumeB = paymentTestResume($user, ['title' => 'CV B']);
    $payment = createPendingVersionPayment($user, $resumeA);
    $versionB = app(ResumeVersionService::class)->prepare($resumeB);

    $payment->update([
        'status' => 'paid',
        'transaction_id' => 'TEST-' . Illuminate\Support\Str::uuid(),
        'paid_at' => now(),
    ]);

    expect($versionB->fresh()->isPaid())->toBeFalse();
    $this->actingAs($user)->get(route('resumes.download', $resumeB))
        ->assertRedirect(route('payments.create', [
            'resume' => $resumeB,
            'version_id' => app(ResumeVersionService::class)->prepare($resumeB)->id,
        ]));
});

it('does not allow a non-paid version to become paid or paid attempts to regress', function () {
    $user = User::factory()->create();
    $resume = paymentTestResume($user);
    $payment = createPendingVersionPayment($user, $resume);

    expect($payment->resumeVersion->isPaid())->toBeFalse();

    expect(fn () => Payment::create([
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $payment->resume_version_id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulation',
        'status' => 'paid',
        'transaction_id' => 'BROWSER-CLAIM',
        'paid_at' => now(),
    ]))->toThrow(QueryException::class);

    $this->actingAs($user)->post(route('payments.test-paid', $payment), [
        'scenario' => 'failed',
    ])->assertRedirect();
    expect($payment->fresh()->resumeVersion->isPaid())->toBeFalse();

    $this->post(route('payments.store', $resume), ['version_id' => $payment->resume_version_id])->assertRedirect();
    $newPending = Payment::where('resume_version_id', $payment->resume_version_id)
        ->where('status', 'pending')->firstOrFail();
    $this->post(route('payments.test-paid', $newPending), ['scenario' => 'succeeded'])->assertRedirect();

    $paidPayment = $newPending->fresh();
    expect($paidPayment->status)->toBe('paid');
    expect(fn () => $paidPayment->update(['status' => 'failed']))
        ->toThrow(\LogicException::class);
    expect(fn () => DB::table('payments')->where('id', $newPending->id)->update(['status' => 'failed']))
        ->toThrow(QueryException::class);

    expect($newPending->fresh()->status)->toBe('paid');
});
