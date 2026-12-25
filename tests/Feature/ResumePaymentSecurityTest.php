<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\User;
use App\Services\ResumeVersionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;

beforeEach(function () {
    $this->makeResume = function (User $user, array $attributes = []): Resume {
        return Resume::create(array_merge([
            'user_id' => $user->id,
            'title' => 'My CV',
            'language' => 'en',
            'template' => 'modern',
            'status' => 'draft',
        ], $attributes));
    };

    $this->makePayment = function (User $user, Resume $resume, array $attributes = []): Payment {
        $version = app(ResumeVersionService::class)->prepare($resume);
        $attributes = array_merge([
            'user_id' => $user->id,
            'resume_id' => $resume->id,
            'resume_version_id' => $version->id,
            'amount' => 1000,
            'currency' => 'XOF',
            'provider' => 'simulation',
            'status' => 'pending',
        ], $attributes);
        $requestedStatus = $attributes['status'];
        unset($attributes['status']);

        $payment = Payment::create($attributes + ['status' => 'pending']);

        if ($requestedStatus !== 'pending') {
            $payment->update([
                'status' => $requestedStatus,
                'paid_at' => $attributes['paid_at'] ?? now(),
                'transaction_id' => 'TEST-' . \Illuminate\Support\Str::uuid(),
            ]);
        }

        return $payment;
    };
});

it('creates a resume for free', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('resumes.store'), [
        'title' => 'My first CV',
        'language' => 'fr',
        'template' => 'modern',
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('resumes', [
        'user_id' => $user->id,
        'title' => 'My first CV',
        'template' => 'modern',
        'status' => 'draft',
    ]);

    $this->assertDatabaseCount('payments', 0);
});

it('allows the owner to update resume information for free', function () {
    $user = User::factory()->create();
    $resume = ($this->makeResume)($user);

    $response = $this->actingAs($user)->put(
        route('resumes.personal-information.update', $resume),
        ['first_name' => 'Aminata', 'last_name' => 'Traoré']
    );

    $response->assertRedirect(route('resumes.personal-information.edit', $resume));
    $this->assertDatabaseHas('personal_informations', [
        'resume_id' => $resume->id,
        'first_name' => 'Aminata',
        'last_name' => 'Traoré',
    ]);
    $this->assertDatabaseCount('payments', 0);
});

it('allows the owner to preview a resume without payment', function () {
    $user = User::factory()->create();
    $resume = ($this->makeResume)($user);

    $response = $this->actingAs($user)->get(route('resumes.preview', $resume));

    $response->assertOk();
    $this->assertDatabaseCount('payments', 0);
});

it('denies access to another user\'s resume preview', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $resume = ($this->makeResume)($owner);

    $this->actingAs($otherUser)
        ->get(route('resumes.preview', $resume))
        ->assertForbidden();
});

it('prevents a user from deleting another user\'s resume', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $resume = ($this->makeResume)($owner);

    $this->actingAs($otherUser)
        ->delete(route('resumes.destroy', $resume))
        ->assertForbidden();

    $this->assertDatabaseHas('resumes', ['id' => $resume->id]);
});

it('refuses PDF download when there is no confirmed payment', function () {
    $user = User::factory()->create();
    $resume = ($this->makeResume)($user);

    $this->actingAs($user)
        ->get(route('resumes.download', $resume))
        ->assertRedirect(route('payments.create', [
            'resume' => $resume,
            'version_id' => $resume->versions()->firstOrFail()->id,
        ]));
});

it('allows PDF download after a payment is confirmed', function () {
    $user = User::factory()->create();
    $resume = ($this->makeResume)($user);
    ($this->makePayment)($user, $resume, [
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $pdf = Mockery::mock(DomPdfDocument::class);
    $pdf->shouldReceive('setPaper')->once()->with('a4', 'portrait')->andReturnSelf();
    $pdf->shouldReceive('download')
        ->once()
        ->with('my_cv_v1.pdf')
        ->andReturn(response('fake PDF bytes', 200)->header('Content-Type', 'application/pdf'));

    Pdf::shouldReceive('loadView')
        ->once()
        ->with('resumes.templates.modern', Mockery::type('array'))
        ->andReturn($pdf);

    $this->actingAs($user)
        ->get(route('resumes.download', $resume))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertSee('fake PDF bytes');
});

it('renders the selected template when generating the PDF', function () {
    $user = User::factory()->create();
    $resume = ($this->makeResume)($user, ['template' => 'ats']);
    ($this->makePayment)($user, $resume, [
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $pdf = Mockery::mock(DomPdfDocument::class);
    $pdf->shouldReceive('setPaper')->once()->with('a4', 'portrait')->andReturnSelf();
    $pdf->shouldReceive('download')->once()->andReturn(response('fake PDF bytes', 200));

    Pdf::shouldReceive('loadView')
        ->once()
        ->with('resumes.templates.ats', Mockery::type('array'))
        ->andReturn($pdf);

    $this->actingAs($user)
        ->get(route('resumes.download', $resume))
        ->assertOk();
});

it('does not expose the test payment route in production', function () {
    $user = User::factory()->create();
    $resume = ($this->makeResume)($user);
    $payment = ($this->makePayment)($user, $resume);

    $this->withoutMiddleware();
    app()->detectEnvironment(fn () => 'production');

    $this->actingAs($user)
        ->post(route('payments.test-paid', $payment))
        ->assertNotFound();

    $this->assertDatabaseHas('payments', [
        'id' => $payment->id,
        'status' => 'pending',
    ]);
});

it('does not allow a different user to mark a payment as paid', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $resume = ($this->makeResume)($owner);
    $payment = ($this->makePayment)($owner, $resume);

    $this->actingAs($otherUser)
        ->post(route('payments.test-paid', $payment))
        ->assertForbidden();

    $this->assertDatabaseHas('payments', [
        'id' => $payment->id,
        'status' => 'pending',
    ]);
});
