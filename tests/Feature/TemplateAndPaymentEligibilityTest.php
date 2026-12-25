<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\EligiblePaymentRevenue;
use App\Services\ResumeVersionService;
use App\Support\ResumeTemplates;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function eligibilityTestResume(User $user, string $template = 'modern'): Resume
{
    return Resume::create([
        'user_id' => $user->id,
        'title' => 'Eligibility CV',
        'language' => 'fr',
        'template' => $template,
        'status' => 'draft',
    ]);
}

function eligibilityTestPaidPayment(User $user, Resume $resume, ResumeVersion $version): Payment
{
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
        'transaction_id' => 'TEST-' . Str::uuid(),
        'paid_at' => now(),
    ]);

    return $payment;
}

it('uses one canonical template list for creation and allows every template to be selected', function () {
    $user = User::factory()->create();

    expect(ResumeTemplates::supported())->toBe(['modern', 'professional', 'ats', 'executive']);

    foreach (ResumeTemplates::supported() as $template) {
        $this->actingAs($user)->post(route('resumes.store'), [
            'title' => 'CV ' . $template,
            'language' => 'fr',
            'template' => $template,
        ])->assertRedirect();

        $resume = Resume::query()->where('title', 'CV ' . $template)->firstOrFail();
        expect($resume->template)->toBe($template);

        $this->put(route('resumes.templates.update', $resume), ['template' => $template])
            ->assertRedirect(route('resumes.templates', $resume));
        expect($resume->fresh()->template)->toBe($template);
    }
});

it('rejects unsupported templates on creation and selection', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('resumes.store'), [
        'title' => 'Invalid CV', 'language' => 'fr', 'template' => 'unknown',
    ])->assertSessionHasErrors('template');

    $resume = eligibilityTestResume($user);
    $this->put(route('resumes.templates.update', $resume), ['template' => 'unknown'])
        ->assertSessionHasErrors('template');
    expect($resume->fresh()->template)->toBe('modern');
});

it('does not create a payable version for an unsupported stored template', function () {
    $user = User::factory()->create();
    $resume = eligibilityTestResume($user, 'unknown');

    $this->actingAs($user)->get(route('payments.create', $resume))->assertUnprocessable();
    $this->assertDatabaseCount('payments', 0);
});

it('preserves executive snapshots and explicitly renders them with the professional compatibility view', function () {
    $user = User::factory()->create();
    $resume = eligibilityTestResume($user, 'executive');
    $version = app(ResumeVersionService::class)->prepare($resume);

    $resume->update(['template' => 'modern']);
    $this->actingAs($user)
        ->get(route('payments.create', ['resume' => $resume, 'version_id' => $version->id]))
        ->assertOk()
        ->assertSee('Executive (rendu compatible Professional)');

    eligibilityTestPaidPayment($user, $resume, $version);

    $document = Mockery::mock(DomPdfDocument::class);
    $document->shouldReceive('setPaper')->once()->with('a4', 'portrait')->andReturnSelf();
    $document->shouldReceive('download')->once()->andReturn(response('compat PDF', 200));
    Pdf::shouldReceive('loadView')->once()->with(
        'resumes.templates.professional',
        Mockery::on(fn (array $data): bool => $data['resume']->template === 'executive')
    )->andReturn($document);

    $this->actingAs($user)
        ->get(route('resumes.versions.download', [$resume, $version]))
        ->assertOk();

    expect($version->fresh()->snapshot['template'])->toBe('executive')
        ->and(ResumeTemplates::pdfView('executive'))->toBe('professional');
});

it('uses strict eligibility for paid status, excluding non-paid statuses and invalid financial fields', function () {
    $user = User::factory()->create();
    $resume = eligibilityTestResume($user);
    $version = app(ResumeVersionService::class)->prepare($resume);

    foreach (['pending', 'failed', 'cancelled'] as $status) {
        $payment = Payment::create([
            'user_id' => $user->id, 'resume_id' => $resume->id, 'resume_version_id' => $version->id,
            'amount' => 1000, 'currency' => 'XOF', 'provider' => 'simulation', 'status' => $status,
        ]);
        expect($version->fresh()->isPaid())->toBeFalse();
        $payment->delete();
    }

    $payment = eligibilityTestPaidPayment($user, $resume, $version);
    expect($version->fresh()->isPaid())->toBeTrue();

    DB::unprepared('DROP TRIGGER payments_validate_version_update');
    DB::unprepared('DROP TRIGGER payments_price_immutable');
    DB::table('payments')->where('id', $payment->id)->update(['amount' => 999]);
    expect($version->fresh()->isPaid())->toBeFalse();

    DB::table('payments')->where('id', $payment->id)->update(['amount' => 1000, 'currency' => 'EUR']);
    expect($version->fresh()->isPaid())->toBeFalse();
});

it('rejects paid records with mismatched user, resume or version relationships', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $resume = eligibilityTestResume($owner);
    $version = app(ResumeVersionService::class)->prepare($resume);
    $otherResume = eligibilityTestResume($owner);
    $otherVersion = app(ResumeVersionService::class)->prepare($otherResume);
    $payment = eligibilityTestPaidPayment($owner, $resume, $version);

    DB::unprepared('DROP TRIGGER payments_validate_version_update');
    DB::table('payments')->where('id', $payment->id)->update(['user_id' => $other->id]);
    expect($version->fresh()->isPaid())->toBeFalse();
    DB::table('payments')->where('id', $payment->id)->update(['user_id' => $owner->id, 'resume_id' => $otherResume->id]);
    expect($version->fresh()->isPaid())->toBeFalse();
    DB::table('payments')->where('id', $payment->id)->update(['resume_id' => $resume->id, 'resume_version_id' => $otherVersion->id]);
    expect($version->fresh()->isPaid())->toBeFalse();
});

it('deduplicates multiple paid attempts per version and includes paid legacy baselines', function () {
    $user = User::factory()->create();
    $resume = eligibilityTestResume($user);
    $version = app(ResumeVersionService::class)->prepare($resume);
    eligibilityTestPaidPayment($user, $resume, $version);

    DB::unprepared('DROP TRIGGER payments_prevent_duplicate_paid_insert');
    DB::unprepared('DROP TRIGGER payments_prevent_duplicate_paid_update');
    eligibilityTestPaidPayment($user, $resume, $version);

    $baseline = ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => 2,
        'snapshot' => $version->snapshot,
        'content_hash' => hash('sha256', 'compatibility-legacy-baseline'),
        'source' => 'legacy_baseline',
    ]);
    eligibilityTestPaidPayment($user, $resume, $baseline);

    $qualified = app(EligiblePaymentRevenue::class)->versions()->get();
    expect($qualified)->toHaveCount(2)
        ->and($qualified->pluck('resume_version_id')->unique()->count())->toBe(2)
        ->and(app(EligiblePaymentRevenue::class)->versions(excludeLegacy: true)->get())->toHaveCount(1)
        ->and($version->fresh()->isPaid())->toBeTrue()
        ->and($baseline->fresh()->isPaid())->toBeTrue();
});
