<?php

// ============================================================
// CONTROLLERS
// ============================================================

// Authentication / profile
use App\Http\Controllers\ProfileController;

// Resume creation
use App\Http\Controllers\ResumeController;

// Resume sections
use App\Http\Controllers\PersonalInformationController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\SkillController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\CustomSectionController;

// Payments
use App\Http\Controllers\PaymentController;

// Resume download
use App\Http\Controllers\ResumeDownloadController;
use App\Http\Controllers\ResumeVersionController;

// Main CV Builder
use App\Http\Controllers\ResumeBuilderController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminResumeController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\AdminAnalyticsController;

// Laravel Route facade
use Illuminate\Support\Facades\Route;


// ============================================================
// PUBLIC ROUTES
// ============================================================

// Homepage of the CV Maker application.
Route::get('/', function () {
    return view('pages.home');
});


// ============================================================
// AUTHENTICATED ROUTES
// ============================================================

Route::middleware(['auth', 'account.active'])->group(function () {

    // ========================================================
    // DASHBOARD
    // ========================================================

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');


    // ========================================================
    // PROFILE
    // ========================================================

    Route::get(
        '/profile',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::patch(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::delete(
        '/profile',
        [ProfileController::class, 'destroy']
    )->name('profile.destroy');

    Route::patch('/profile/deletion/cancel', [ProfileController::class, 'cancelDeletion'])
        ->name('profile.deletion.cancel');


    // ========================================================
    // RESUME CREATION
    // ========================================================

    Route::get(
        '/resumes/create',
        [ResumeController::class, 'create']
    )->name('resumes.create');

    Route::post(
        '/resumes',
        [ResumeController::class, 'store']
    )->name('resumes.store');

    Route::delete(
        '/resumes/{resume}',
        [ResumeController::class, 'destroy']
    )->name('resumes.destroy');


    // ========================================================
    // RESUME - PERSONAL INFORMATION
    // ========================================================

    Route::get(
        '/resumes/{resume}/personal-information',
        [PersonalInformationController::class, 'edit']
    )->name('resumes.personal-information.edit');

    Route::put(
        '/resumes/{resume}/personal-information',
        [PersonalInformationController::class, 'update']
    )->name('resumes.personal-information.update');


    // ========================================================
    // RESUME - EXPERIENCE
    // ========================================================

    Route::get(
        '/resumes/{resume}/experiences',
        [ExperienceController::class, 'index']
    )->name('resumes.experiences.index');

    Route::post(
        '/resumes/{resume}/experiences',
        [ExperienceController::class, 'store']
    )->name('resumes.experiences.store');

    Route::delete(
        '/resumes/{resume}/experiences/{experience}',
        [ExperienceController::class, 'destroy']
    )->name('resumes.experiences.destroy');


    // ========================================================
    // RESUME - EDUCATION
    // ========================================================

    Route::get(
        '/resumes/{resume}/educations',
        [EducationController::class, 'index']
    )->name('resumes.educations.index');

    Route::post(
        '/resumes/{resume}/educations',
        [EducationController::class, 'store']
    )->name('resumes.educations.store');

    Route::delete(
        '/resumes/{resume}/educations/{education}',
        [EducationController::class, 'destroy']
    )->name('resumes.educations.destroy');


    // ========================================================
    // RESUME - SKILLS
    // ========================================================

    Route::get(
        '/resumes/{resume}/skills',
        [SkillController::class, 'index']
    )->name('resumes.skills.index');

    Route::post(
        '/resumes/{resume}/skills',
        [SkillController::class, 'store']
    )->name('resumes.skills.store');

    Route::delete(
        '/resumes/{resume}/skills/{skill}',
        [SkillController::class, 'destroy']
    )->name('resumes.skills.destroy');


    // ========================================================
    // RESUME - LANGUAGES
    // ========================================================

    Route::get(
        '/resumes/{resume}/languages',
        [LanguageController::class, 'index']
    )->name('resumes.languages.index');

    Route::post(
        '/resumes/{resume}/languages',
        [LanguageController::class, 'store']
    )->name('resumes.languages.store');

    Route::delete(
        '/resumes/{resume}/languages/{language}',
        [LanguageController::class, 'destroy']
    )->name('resumes.languages.destroy');


    // ========================================================
    // RESUME - CUSTOM SECTIONS
    // ========================================================

    Route::get(
        '/resumes/{resume}/custom-sections',
        [CustomSectionController::class, 'index']
    )->name('resumes.custom-sections.index');

    Route::post(
        '/resumes/{resume}/custom-sections',
        [CustomSectionController::class, 'storeSection']
    )->name('resumes.custom-sections.store');

    Route::post(
        '/resumes/{resume}/custom-sections/{customSection}/items',
        [CustomSectionController::class, 'storeItem']
    )->name('resumes.custom-sections.items.store');

    Route::delete(
        '/resumes/{resume}/custom-sections/{customSection}',
        [CustomSectionController::class, 'destroySection']
    )->name('resumes.custom-sections.destroy');

    Route::delete(
        '/resumes/{resume}/custom-sections/{customSection}/items/{item}',
        [CustomSectionController::class, 'destroyItem']
    )->name('resumes.custom-sections.items.destroy');


    // ========================================================
    // CV BUILDER - MAIN PAGE
    // ========================================================

    Route::get(
        '/resumes/{resume}/builder',
        [ResumeBuilderController::class, 'show']
    )->name('resumes.builder');


    // ========================================================
    // CV BUILDER - PERSONAL INFORMATION
    // ========================================================

    Route::get(
        '/resumes/{resume}/builder/personal',
        [ResumeBuilderController::class, 'personal']
    )->name('resumes.builder.personal');

    Route::put(
        '/resumes/{resume}/builder/personal',
        [ResumeBuilderController::class, 'updatePersonal']
    )->name('resumes.builder.personal.update');


    // ========================================================
    // CV BUILDER - EXPERIENCE
    // ========================================================

    Route::get(
        '/resumes/{resume}/builder/experiences',
        [ResumeBuilderController::class, 'experiences']
    )->name('resumes.builder.experiences');

    Route::post(
        '/resumes/{resume}/builder/experiences',
        [ResumeBuilderController::class, 'storeExperience']
    )->name('resumes.builder.experiences.store');

    Route::delete(
        '/resumes/{resume}/builder/experiences/{experience}',
        [ResumeBuilderController::class, 'destroyExperience']
    )->name('resumes.builder.experiences.destroy');


    // ========================================================
    // CV BUILDER - EDUCATION
    // ========================================================

    Route::get(
        '/resumes/{resume}/builder/educations',
        [ResumeBuilderController::class, 'educations']
    )->name('resumes.builder.educations');

    Route::post(
        '/resumes/{resume}/builder/educations',
        [ResumeBuilderController::class, 'storeEducation']
    )->name('resumes.builder.educations.store');

    Route::delete(
        '/resumes/{resume}/builder/educations/{education}',
        [ResumeBuilderController::class, 'destroyEducation']
    )->name('resumes.builder.educations.destroy');


    // ========================================================
    // CV BUILDER - SKILLS
    // ========================================================

    Route::get(
        '/resumes/{resume}/builder/skills',
        [ResumeBuilderController::class, 'skills']
    )->name('resumes.builder.skills');

    Route::post(
        '/resumes/{resume}/builder/skills',
        [ResumeBuilderController::class, 'storeSkill']
    )->name('resumes.builder.skills.store');

    Route::delete(
        '/resumes/{resume}/builder/skills/{skill}',
        [ResumeBuilderController::class, 'destroySkill']
    )->name('resumes.builder.skills.destroy');


    // ========================================================
    // CV BUILDER - LANGUAGES
    // ========================================================

    Route::get(
        '/resumes/{resume}/builder/languages',
        [ResumeBuilderController::class, 'languages']
    )->name('resumes.builder.languages');

    Route::post(
        '/resumes/{resume}/builder/languages',
        [ResumeBuilderController::class, 'storeLanguage']
    )->name('resumes.builder.languages.store');

    Route::delete(
        '/resumes/{resume}/builder/languages/{language}',
        [ResumeBuilderController::class, 'destroyLanguage']
    )->name('resumes.builder.languages.destroy');


    // ========================================================
    // CV BUILDER - CUSTOM SECTIONS
    // ========================================================

    Route::get(
        '/resumes/{resume}/builder/custom-sections',
        [ResumeBuilderController::class, 'customSections']
    )->name('resumes.builder.custom-sections');

    Route::post(
        '/resumes/{resume}/builder/custom-sections',
        [ResumeBuilderController::class, 'storeCustomSection']
    )->name('resumes.builder.custom-sections.store');

    Route::delete(
        '/resumes/{resume}/builder/custom-sections/{customSection}',
        [ResumeBuilderController::class, 'destroyCustomSection']
    )->name('resumes.builder.custom-sections.destroy');

    Route::post(
        '/resumes/{resume}/builder/custom-sections/{customSection}/items',
        [ResumeBuilderController::class, 'storeCustomSectionItem']
    )->name('resumes.builder.custom-sections.items.store');

    Route::delete(
        '/resumes/{resume}/builder/custom-sections/{customSection}/items/{item}',
        [ResumeBuilderController::class, 'destroyCustomSectionItem']
    )->name('resumes.builder.custom-sections.items.destroy');


    // ========================================================
    // FINAL CV PREVIEW
    // ========================================================

    Route::get(
        '/resumes/{resume}/preview',
        [ResumeBuilderController::class, 'preview']
    )->name('resumes.preview');


    // ========================================================
    // TEMPLATE SELECTION
    // ========================================================

    Route::get(
        '/resumes/{resume}/templates',
        [ResumeBuilderController::class, 'templates']
    )->name('resumes.templates');

    Route::put(
        '/resumes/{resume}/templates',
        [ResumeBuilderController::class, 'updateTemplate']
    )->name('resumes.templates.update');


    // ========================================================
    // PAYMENTS
    // ========================================================

    // Display payment page before downloading the CV.
    Route::get(
        '/resumes/{resume}/payment',
        [PaymentController::class, 'create']
    )->name('payments.create');

    // Create a payment.
    Route::post(
        '/resumes/{resume}/payment',
        [PaymentController::class, 'store']
    )->name('payments.store');

    // Display payment status.
    Route::get(
        '/payments/{payment}',
        [PaymentController::class, 'show']
    )->name('payments.show');


    // ========================================================
    // PAYMENT TESTING
    // ========================================================

    // Development/testing-only route to simulate a successful payment.
    if (app()->environment(['local', 'testing'])) {
        Route::post(
            '/payments/{payment}/test-paid',
            [PaymentController::class, 'testPaid']
        )->name('payments.test-paid');
    }


    // ========================================================
    // RESUME DOWNLOAD PAGE
    // ========================================================
    //
    // This is the page shown before the actual PDF download.
    //
    // IMPORTANT:
    // This route has its own URL and is therefore different
    // from the actual PDF download route below.
    //

    Route::get(
        '/resumes/{resume}/download',
        [PaymentController::class, 'downloadPage']
    )->name('resumes.download.page');


    // ========================================================
    // RESUME PDF DOWNLOAD
    // ========================================================
    //
    // This route performs the actual PDF download.
    //

    Route::get(
        '/resumes/{resume}/download/file',
        [ResumeDownloadController::class, 'download']
    )->name('resumes.download');

    Route::get(
        '/resumes/{resume}/versions',
        [ResumeVersionController::class, 'index']
    )->name('resumes.versions.index');

    Route::get(
        '/resumes/{resume}/versions/{version}/download',
        [ResumeDownloadController::class, 'downloadVersion']
    )->name('resumes.versions.download');


});


// ============================================================
// AUTHENTICATION ROUTES
// ============================================================
//
// Breeze authentication routes:
// login, register, logout, password reset, verification, etc.
//

require __DIR__.'/auth.php';

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'account.active', 'admin'])
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::get('/resumes', [AdminResumeController::class, 'index'])->name('resumes.index');
        Route::get('/resumes/{resume}', [AdminResumeController::class, 'show'])->name('resumes.show');
        Route::get('/resumes/{resume}/versions/{version}', [AdminResumeController::class, 'showVersion'])
            ->name('resumes.versions.show');
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/export', [AdminAnalyticsController::class, 'export'])->name('analytics.export');
    });
