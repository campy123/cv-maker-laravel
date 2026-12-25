<?php

namespace App\Http\Controllers;

// ============================================================
// MODELS
// ============================================================

use App\Models\CustomSection;
use App\Models\CustomSectionItem;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Language;
use App\Models\Resume;
use App\Models\Skill;
use App\Support\ResumeTemplates;

// ============================================================
// LARAVEL
// ============================================================

use Illuminate\Http\Request;


/**
 * Resume Builder Controller
 *
 * This controller manages the complete CV Builder:
 *
 * 1. Personal Information
 * 2. Experience
 * 3. Education
 * 4. Skills
 * 5. Languages
 * 6. Custom Sections
 * 7. Template
 * 8. Final Preview
 */
class ResumeBuilderController extends Controller
{
    // ========================================================
    // MAIN BUILDER
    // ========================================================

    /**
     * Display the main CV Builder page.
     */
    public function show(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view('resumes.builder', [
            'resume' => $resume,
        ]);
    }


    // ========================================================
    // PERSONAL INFORMATION
    // ========================================================

    /**
     * Display the Personal Information builder page.
     */
    public function personal(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view('resumes.builder.personal', [
            'resume' => $resume,
        ]);
    }


    /**
     * Save Personal Information.
     *
     * After saving, continue to Experience.
     */
    public function updatePersonal(
        Request $request,
        Resume $resume
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $validated = $request->validate([
            'first_name' => [
                'required',
                'string',
                'max:100',
            ],

            'last_name' => [
                'required',
                'string',
                'max:100',
            ],

            'professional_title' => [
                'nullable',
                'string',
                'max:200',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'city' => [
                'nullable',
                'string',
                'max:100',
            ],

            'country' => [
                'nullable',
                'string',
                'max:100',
            ],

            'linkedin' => [
                'nullable',
                'string',
                'max:255',
            ],

            'website' => [
                'nullable',
                'string',
                'max:255',
            ],

            'summary' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        // Create or update personal information.
        $resume->personalInformation()->updateOrCreate(
            [
                'resume_id' => $resume->id,
            ],
            $validated
        );

        // ====================================================
        // IMPORTANT:
        // After saving Personal Information,
        // go to Experience.
        // ====================================================

        return redirect()
            ->route(
                'resumes.builder.experiences',
                $resume
            )
            ->with(
                'success',
                'Personal information saved successfully.'
            );
    }


    // ========================================================
    // EXPERIENCE
    // ========================================================

    /**
     * Display the Experience builder page.
     */
    public function experiences(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view('resumes.builder.experiences', [
            'resume' => $resume,
        ]);
    }


    /**
     * Store a new experience.
     */
    public function storeExperience(
        Request $request,
        Resume $resume
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $validated = $request->validate([
            'job_title' => [
                'required',
                'string',
                'max:200',
            ],

            'company' => [
                'required',
                'string',
                'max:200',
            ],

            'location' => [
                'nullable',
                'string',
                'max:200',
            ],

            'start_date' => [
                'nullable',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'is_current' => [
                'nullable',
                'boolean',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        $validated['is_current'] =
            $request->boolean('is_current');

        if ($validated['is_current']) {
            $validated['end_date'] = null;
        }

        $validated['sort_order'] =
            $resume->experiences()->count();

        $resume->experiences()->create($validated);

        return redirect()
            ->route(
                'resumes.builder.experiences',
                $resume
            )
            ->with(
                'success',
                'Experience added successfully.'
            );
    }


    /**
     * Delete an experience.
     */
    public function destroyExperience(
        Resume $resume,
        Experience $experience
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        abort_unless(
            $experience->resume_id === $resume->id,
            404
        );

        $experience->delete();

        return redirect()
            ->route(
                'resumes.builder.experiences',
                $resume
            )
            ->with(
                'success',
                'Experience deleted successfully.'
            );
    }


    // ========================================================
    // EDUCATION
    // ========================================================

    /**
     * Display the Education builder page.
     */
    public function educations(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view('resumes.builder.educations', [
            'resume' => $resume,
        ]);
    }


    /**
     * Store a new education.
     */
    public function storeEducation(
        Request $request,
        Resume $resume
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $validated = $request->validate([
            'degree' => [
                'required',
                'string',
                'max:200',
            ],

            'institution' => [
                'required',
                'string',
                'max:200',
            ],

            'location' => [
                'nullable',
                'string',
                'max:200',
            ],

            'start_date' => [
                'nullable',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'is_current' => [
                'nullable',
                'boolean',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        $validated['is_current'] =
            $request->boolean('is_current');

        if ($validated['is_current']) {
            $validated['end_date'] = null;
        }

        $validated['sort_order'] =
            $resume->educations()->count();

        $resume->educations()->create($validated);

        return redirect()
            ->route(
                'resumes.builder.educations',
                $resume
            )
            ->with(
                'success',
                'Education added successfully.'
            );
    }


    /**
     * Delete an education.
     */
    public function destroyEducation(
        Resume $resume,
        Education $education
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        abort_unless(
            $education->resume_id === $resume->id,
            404
        );

        $education->delete();

        return redirect()
            ->route(
                'resumes.builder.educations',
                $resume
            )
            ->with(
                'success',
                'Education deleted successfully.'
            );
    }


    // ========================================================
    // SKILLS
    // ========================================================

    /**
     * Display the Skills builder page.
     */
    public function skills(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view('resumes.builder.skills', [
            'resume' => $resume,
        ]);
    }


    /**
     * Store a new skill.
     */
    public function storeSkill(
        Request $request,
        Resume $resume
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'level' => [
                'nullable',
                'string',
                'in:Débutant,Intermédiaire,Avancé,Expert',
            ],

            'category' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $validated['sort_order'] =
            $resume->skills()->count();

        $resume->skills()->create($validated);

        return redirect()
            ->route(
                'resumes.builder.skills',
                $resume
            )
            ->with(
                'success',
                'Skill added successfully.'
            );
    }


    /**
     * Delete a skill.
     */
    public function destroySkill(
        Resume $resume,
        Skill $skill
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        abort_unless(
            $skill->resume_id === $resume->id,
            404
        );

        $skill->delete();

        return redirect()
            ->route(
                'resumes.builder.skills',
                $resume
            )
            ->with(
                'success',
                'Skill deleted successfully.'
            );
    }


    // ========================================================
    // LANGUAGES
    // ========================================================

    /**
     * Display the Languages builder page.
     */
    public function languages(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view('resumes.builder.languages', [
            'resume' => $resume,
        ]);
    }


    /**
     * Store a new language.
     */
    public function storeLanguage(
        Request $request,
        Resume $resume
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'level' => [
                'required',
                'string',
                'in:Débutant,Intermédiaire,Avancé,Langue maternelle',
            ],
        ]);

        $validated['sort_order'] =
            $resume->languages()->count();

        $resume->languages()->create($validated);

        return redirect()
            ->route(
                'resumes.builder.languages',
                $resume
            )
            ->with(
                'success',
                'Language added successfully.'
            );
    }


    /**
     * Delete a language.
     */
    public function destroyLanguage(
        Resume $resume,
        Language $language
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        abort_unless(
            $language->resume_id === $resume->id,
            404
        );

        $language->delete();

        return redirect()
            ->route(
                'resumes.builder.languages',
                $resume
            )
            ->with(
                'success',
                'Language deleted successfully.'
            );
    }


    // ========================================================
    // CUSTOM SECTIONS
    // ========================================================

    /**
     * Display the Custom Sections builder page.
     */
    public function customSections(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view(
            'resumes.builder.custom-sections',
            [
                'resume' => $resume,
            ]
        );
    }


    /**
     * Create a new custom section.
     */
    public function storeCustomSection(
        Request $request,
        Resume $resume
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $sortOrder =
            $resume->customSections()->count();

        $resume->customSections()->create([
            'title' => $validated['title'],
            'sort_order' => $sortOrder,
        ]);

        return redirect()
            ->route(
                'resumes.builder.custom-sections',
                $resume
            )
            ->with(
                'success',
                'Custom section added successfully.'
            );
    }


    /**
     * Delete a custom section.
     */
    public function destroyCustomSection(
        Resume $resume,
        CustomSection $customSection
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        abort_unless(
            $customSection->resume_id === $resume->id,
            404
        );

        $customSection->delete();

        return redirect()
            ->route(
                'resumes.builder.custom-sections',
                $resume
            )
            ->with(
                'success',
                'Custom section deleted successfully.'
            );
    }


    /**
     * Create an item inside a custom section.
     */
    public function storeCustomSectionItem(
        Request $request,
        Resume $resume,
        CustomSection $customSection
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        abort_unless(
            $customSection->resume_id === $resume->id,
            404
        );

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:150',
            ],

            'content' => [
                'nullable',
                'string',
            ],
        ]);

        $sortOrder =
            $customSection->items()->count();

        $customSection->items()->create([
            'title' => $validated['title'],
            'content' => $validated['content'] ?? null,
            'sort_order' => $sortOrder,
        ]);

        return redirect()
            ->route(
                'resumes.builder.custom-sections',
                $resume
            )
            ->with(
                'success',
                'Item added successfully.'
            );
    }


    /**
     * Delete an item from a custom section.
     */
    public function destroyCustomSectionItem(
        Resume $resume,
        CustomSection $customSection,
        CustomSectionItem $item
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        abort_unless(
            $customSection->resume_id === $resume->id,
            404
        );

        abort_unless(
            $item->custom_section_id === $customSection->id,
            404
        );

        $item->delete();

        return redirect()
            ->route(
                'resumes.builder.custom-sections',
                $resume
            )
            ->with(
                'success',
                'Item deleted successfully.'
            );
    }


    // ========================================================
    // TEMPLATE SELECTION
    // ========================================================

    /**
     * Display the template selection page.
     */
    public function templates(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $availableTemplates = ResumeTemplates::supported();

        return view('resumes.templates.index', [
            'resume' => $resume,
            'availableTemplates' => $availableTemplates,
        ]);
    }


    /**
     * Update the selected CV template.
     */
    public function updateTemplate(
        Request $request,
        Resume $resume
    ) {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $validated = $request->validate([
            'template' => [
                'required',
                'string',
                'in:' . implode(',', ResumeTemplates::supported()),
            ],
        ]);

        $resume->update([
            'template' => $validated['template'],
        ]);

        return redirect()
            ->route(
                'resumes.templates',
                $resume
            )
            ->with(
                'success',
                'Template selected successfully.'
            );
    }


    // ========================================================
    // FINAL CV PREVIEW
    // ========================================================

    /**
     * Display the complete CV preview.
     */
    public function preview(Resume $resume)
    {
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);

        return view('resumes.preview', [
            'resume' => $resume,
            'renderTemplate' => ResumeTemplates::pdfView((string) $resume->template)
                ?? abort(422, 'This resume uses an unsupported template.'),
        ]);
    }
}
