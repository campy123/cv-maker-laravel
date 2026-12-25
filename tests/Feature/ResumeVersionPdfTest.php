<?php

use App\Models\Education;
use App\Models\Experience;
use App\Models\Payment;
use App\Models\PersonalInformation;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\ResumeVersionService;
use App\Services\ResumeVersionSnapshotPresenter;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;

function pdfTestResume(User $user, string $template = 'modern'): Resume
{
    $resume = Resume::create([
        'user_id' => $user->id,
        'title' => 'Snapshot CV',
        'language' => 'fr',
        'template' => $template,
        'status' => 'draft',
    ]);

    PersonalInformation::create([
        'resume_id' => $resume->id,
        'first_name' => 'Awa',
        'last_name' => 'Diarra',
        'professional_title' => 'Ingénieure',
        'email' => 'awa@example.test',
        'phone' => '+22370000000',
        'city' => 'Bamako',
        'country' => 'Mali',
        'summary' => 'Résumé historique',
    ]);
    Experience::create([
        'resume_id' => $resume->id,
        'job_title' => 'Développeuse',
        'company' => 'Sahel Tech',
        'description' => 'Expérience snapshot',
        'sort_order' => 1,
    ]);
    Education::create([
        'resume_id' => $resume->id,
        'degree' => 'Licence informatique',
        'institution' => 'Université de Bamako',
        'sort_order' => 1,
    ]);

    $section = $resume->customSections()->create(['title' => 'Projets', 'sort_order' => 2]);
    $section->items()->create([
        'title' => 'CV Maker',
        'content' => 'Élément historique personnalisé',
        'sort_order' => 1,
    ]);

    return $resume;
}

function payPdfTestVersion(User $user, Resume $resume, ResumeVersion $version): Payment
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
        'transaction_id' => 'TEST-' . Illuminate\Support\Str::uuid(),
        'paid_at' => now(),
    ]);

    return $payment;
}

it('downloads the paid snapshot after the current resume has changed', function () {
    $user = User::factory()->create();
    $resume = pdfTestResume($user);
    $versionService = app(ResumeVersionService::class);
    $paidVersion = $versionService->prepare($resume);
    payPdfTestVersion($user, $resume, $paidVersion);

    $resume->personalInformation()->update(['first_name' => 'Changed', 'summary' => 'New current summary']);
    $resume->update(['template' => 'ats']);
    $currentVersion = $versionService->prepare($resume->fresh());
    expect($currentVersion->id)->not->toBe($paidVersion->id);

    $document = Mockery::mock(DomPdfDocument::class);
    $document->shouldReceive('setPaper')->once()->with('a4', 'portrait')->andReturnSelf();
    $document->shouldReceive('download')->once()->with('snapshot_cv_v1.pdf')
        ->andReturn(response('snapshot pdf', 200)->header('Content-Type', 'application/pdf'));

    $renderedResume = null;
    Pdf::shouldReceive('loadView')
        ->once()
        ->with('resumes.templates.modern', Mockery::on(function (array $data) use (&$renderedResume): bool {
            $renderedResume = $data['resume'];
            return true;
        }))
        ->andReturn($document);

    $this->actingAs($user)
        ->get(route('resumes.versions.download', [$resume, $paidVersion]))
        ->assertOk()
        ->assertSee('snapshot pdf');

    expect($renderedResume->personalInformation->first_name)->toBe('Awa')
        ->and($renderedResume->personalInformation->summary)->toBe('Résumé historique')
        ->and($renderedResume->template)->toBe('modern')
        ->and($renderedResume->experiences->first()->description)->toBe('Expérience snapshot')
        ->and($renderedResume->customSections->first()->items->first()->content)
        ->toBe('Élément historique personnalisé');
});

it('renders the snapshot contract with each supported PDF template', function (string $template) {
    $user = User::factory()->create();
    $resume = pdfTestResume($user, $template);
    $version = app(ResumeVersionService::class)->prepare($resume);
    payPdfTestVersion($user, $resume, $version);

    $presentedResume = app(ResumeVersionSnapshotPresenter::class)->present($version);
    $html = view('resumes.templates.' . $template, ['resume' => $presentedResume])->render();
    $pdf = Pdf::loadView('resumes.templates.' . $template, ['resume' => $presentedResume]);
    $pdf->setPaper('a4', 'portrait');
    $pdfBytes = $pdf->output();

    expect($html)->toContain('Awa')
        ->and($html)->toContain('Sahel Tech')
        ->and($html)->toContain('Université de Bamako')
        ->and($html)->toContain('Élément historique personnalisé')
        ->and($presentedResume->language)->toBe('fr')
        ->and($presentedResume->template)->toBe($template)
        ->and(substr($pdfBytes, 0, 4))->toBe('%PDF');
})->with(['modern', 'professional', 'ats']);

it('refuses unpaid and foreign resume versions', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $resume = pdfTestResume($owner);
    $version = app(ResumeVersionService::class)->prepare($resume);

    $this->actingAs($owner)
        ->get(route('resumes.versions.download', [$resume, $version]))
        ->assertRedirect(route('payments.create', ['resume' => $resume, 'version_id' => $version->id]));

    payPdfTestVersion($owner, $resume, $version);
    $otherResume = pdfTestResume($other, 'ats');
    $foreignVersion = app(ResumeVersionService::class)->prepare($otherResume);

    $this->actingAs($owner)
        ->get(route('resumes.versions.download', [$resume, $foreignVersion]))
        ->assertNotFound();

    $this->actingAs($other)
        ->get(route('resumes.versions.download', [$resume, $version]))
        ->assertForbidden();
});

it('keeps identical paid versions reusable and creates a payable version after editing', function () {
    $user = User::factory()->create();
    $resume = pdfTestResume($user);
    $service = app(ResumeVersionService::class);
    $first = $service->prepare($resume);
    payPdfTestVersion($user, $resume, $first);

    $this->actingAs($user)->get(route('payments.create', $resume))
        ->assertRedirect(route('resumes.versions.download', [$resume, $first]));
    expect($resume->versions()->count())->toBe(1);

    $resume->personalInformation()->update(['summary' => 'Updated snapshot']);
    $this->get(route('payments.create', $resume))->assertOk()->assertSee('Version 2');
    $second = $service->prepare($resume->fresh());

    expect($second->version_number)->toBe(2)
        ->and($first->fresh()->snapshot['personal_information']['summary'])->toBe('Résumé historique')
        ->and($second->snapshot['personal_information']['summary'])->toBe('Updated snapshot');
});

it('shows legacy baselines and responsive version and payment pages', function () {
    $user = User::factory()->create();
    $resume = pdfTestResume($user);
    $version = app(ResumeVersionService::class)->prepare($resume);
    // Version source is immutable after insertion; create a separate immutable legacy row.
    $legacy = ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => 2,
        'snapshot' => $version->snapshot,
        'content_hash' => hash('sha256', 'legacy-ui-baseline'),
        'source' => 'legacy_baseline',
    ]);
    payPdfTestVersion($user, $resume, $legacy);

    $this->actingAs($user)->get(route('resumes.versions.index', $resume))
        ->assertOk()
        ->assertSee('Version historique de référence')
        ->assertSee('grid-cols-1')
        ->assertSee('md:grid-cols-2');

    $this->get(route('payments.create', ['resume' => $resume, 'version_id' => $version->id]))
        ->assertOk()
        ->assertSee('grid-cols-1')
        ->assertSee('ne sera effectué');
});

it('applies the same owner and paid-version checks to a legacy baseline', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $resume = pdfTestResume($owner);
    $snapshot = app(ResumeVersionService::class)->captureCurrent($resume);
    $baseline = ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => 1,
        'snapshot' => $snapshot,
        'content_hash' => hash('sha256', 'legacy-baseline-pdf-test'),
        'source' => 'legacy_baseline',
    ]);

    $this->actingAs($owner)
        ->get(route('resumes.versions.download', [$resume, $baseline]))
        ->assertRedirect(route('payments.create', ['resume' => $resume, 'version_id' => $baseline->id]));

    payPdfTestVersion($owner, $resume, $baseline);

    $document = Mockery::mock(DomPdfDocument::class);
    $document->shouldReceive('setPaper')->once()->with('a4', 'portrait')->andReturnSelf();
    $document->shouldReceive('download')->once()->with('snapshot_cv_v1.pdf')
        ->andReturn(response('legacy snapshot pdf', 200));
    Pdf::shouldReceive('loadView')->once()->with(
        'resumes.templates.modern',
        Mockery::on(fn (array $data): bool => $data['resume']->personalInformation->first_name === 'Awa')
    )->andReturn($document);

    $this->actingAs($owner)
        ->get(route('resumes.versions.download', [$resume, $baseline]))
        ->assertOk();

    $this->actingAs($other)
        ->get(route('resumes.versions.download', [$resume, $baseline]))
        ->assertForbidden();
});
