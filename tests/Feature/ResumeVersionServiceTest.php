<?php

use App\Models\CustomSection;
use App\Models\CustomSectionItem;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Language;
use App\Models\Payment;
use App\Models\PersonalInformation;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\Skill;
use App\Models\User;
use App\Services\ResumeVersionService;
use Illuminate\Database\QueryException;

function makeResumeWithVersionContent(): Resume
{
    $user = User::factory()->create();
    $resume = Resume::create([
        'user_id' => $user->id,
        'title' => 'Ingénieure logiciel',
        'language' => 'fr',
        'template' => 'modern',
        'status' => 'draft',
    ]);

    PersonalInformation::create([
        'resume_id' => $resume->id,
        'first_name' => 'Awa',
        'last_name' => 'Traoré',
        'professional_title' => 'Développeuse',
        'email' => 'awa@example.test',
        'phone' => '+22370000000',
        'address' => 'Hamdallaye',
        'city' => 'Bamako',
        'country' => 'Mali',
        'linkedin' => 'https://example.test/awa',
        'website' => 'https://awa.example.test',
        'summary' => 'Résumé professionnel',
        'photo' => 'resumes/awa.jpg',
    ]);

    Experience::create([
        'resume_id' => $resume->id,
        'job_title' => 'Ingénieure',
        'company' => 'Sahel Tech',
        'location' => 'Bamako',
        'start_date' => '2022-01-01',
        'end_date' => null,
        'is_current' => true,
        'description' => 'Développement produit',
        'sort_order' => 2,
    ]);
    Education::create([
        'resume_id' => $resume->id,
        'degree' => 'Licence',
        'institution' => 'Université de Bamako',
        'location' => 'Bamako',
        'start_date' => '2018-10-01',
        'end_date' => '2021-07-01',
        'is_current' => false,
        'description' => 'Informatique',
        'sort_order' => 1,
    ]);
    Skill::create([
        'resume_id' => $resume->id,
        'name' => 'Laravel',
        'level' => 'Avancé',
        'category' => 'Technique',
        'sort_order' => 3,
    ]);
    Language::create([
        'resume_id' => $resume->id,
        'name' => 'Français',
        'level' => 'Courant',
        'sort_order' => 1,
    ]);

    $section = CustomSection::create([
        'resume_id' => $resume->id,
        'title' => 'Projets',
        'sort_order' => 4,
    ]);
    CustomSectionItem::create([
        'custom_section_id' => $section->id,
        'title' => 'CV Maker',
        'content' => 'Application de création de CV',
        'sort_order' => 2,
    ]);

    return $resume;
}

it('captures all resume content and preserves display ordering', function () {
    $resume = makeResumeWithVersionContent();
    $version = app(ResumeVersionService::class)->prepare($resume);
    $snapshot = $version->snapshot;

    expect($snapshot['title'])->toBe('Ingénieure logiciel')
        ->and($snapshot['language'])->toBe('fr')
        ->and($snapshot['template'])->toBe('modern')
        ->and($snapshot['personal_information']['first_name'])->toBe('Awa')
        ->and($snapshot['personal_information']['photo'])->toBe('resumes/awa.jpg')
        ->and($snapshot['experiences'][0]['job_title'])->toBe('Ingénieure')
        ->and($snapshot['experiences'][0]['sort_order'])->toBe(2)
        ->and($snapshot['educations'][0]['institution'])->toBe('Université de Bamako')
        ->and($snapshot['skills'][0]['name'])->toBe('Laravel')
        ->and($snapshot['languages'][0]['name'])->toBe('Français')
        ->and($snapshot['custom_sections'][0]['title'])->toBe('Projets')
        ->and($snapshot['custom_sections'][0]['items'][0]['title'])->toBe('CV Maker')
        ->and(strlen($version->content_hash))->toBe(64);
});

it('reuses matching content and allocates immutable sequential versions for changes', function () {
    $resume = makeResumeWithVersionContent();
    $service = app(ResumeVersionService::class);

    $first = $service->prepare($resume);
    $firstHash = $first->content_hash;
    $sameContent = $service->prepare($resume->fresh());

    expect($sameContent->is($first))->toBeTrue()
        ->and($sameContent->content_hash)->toBe($firstHash)
        ->and(ResumeVersion::where('resume_id', $resume->id)->count())->toBe(1);

    $payment = Payment::create([
        'user_id' => $resume->user_id,
        'resume_id' => $resume->id,
        'resume_version_id' => $first->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulated',
        'status' => 'pending',
    ]);
    $payment->update([
        'status' => 'paid',
        'transaction_id' => 'TEST-' . Illuminate\Support\Str::uuid(),
        'paid_at' => now(),
    ]);

    $resume->update(['template' => 'ats']);
    $second = $service->prepare($resume->fresh());

    expect($second->version_number)->toBe(2)
        ->and($second->content_hash)->not->toBe($firstHash)
        ->and($first->fresh()->snapshot['template'])->toBe('modern')
        ->and($second->snapshot['template'])->toBe('ats');

    $resume->update(['template' => 'modern']);
    $reverted = $service->prepare($resume->fresh());

    expect($reverted->is($first))->toBeTrue()
        ->and($reverted->isPaid())->toBeTrue()
        ->and(ResumeVersion::where('resume_id', $resume->id)->count())->toBe(2);

    expect(fn () => ResumeVersion::whereKey($first->id)->update(['snapshot' => ['title' => 'tampered']]))
        ->toThrow(QueryException::class);
    expect(fn () => ResumeVersion::whereKey($first->id)->delete())
        ->toThrow(QueryException::class);

    expect($first->fresh()->snapshot['template'])->toBe('modern');
});

it('allows a resume to be deleted through its existing cascade path', function () {
    $resume = makeResumeWithVersionContent();
    app(ResumeVersionService::class)->prepare($resume);

    $resume->delete();

    expect(ResumeVersion::where('resume_id', $resume->id)->exists())->toBeFalse();
});

it('reuses a matching legacy baseline without replacing or renumbering it', function () {
    $resume = makeResumeWithVersionContent();
    $service = app(ResumeVersionService::class);
    $snapshot = $service->captureCurrent($resume);

    $legacy = ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => 1,
        'snapshot' => $snapshot,
        'content_hash' => hash('sha256', 'legacy-historical-hash'),
        'source' => 'legacy_baseline',
    ]);

    $prepared = $service->prepare($resume->fresh());

    expect($prepared->is($legacy))->toBeTrue()
        ->and($prepared->source)->toBe('legacy_baseline')
        ->and($prepared->version_number)->toBe(1)
        ->and(ResumeVersion::where('resume_id', $resume->id)->count())->toBe(1);
});
