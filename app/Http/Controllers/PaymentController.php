<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Services\PaymentSimulationService;
use App\Services\ResumeVersionService;
use App\Support\ResumeTemplates;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PaymentController extends Controller
{
    /**
     * Display the payment page for a resume.
     */
    public function create(Request $request, Resume $resume, ResumeVersionService $versionService)
    {
        $this->authorizeResume($resume);
        $requestedVersionId = $request->query('version_id');
        if ($requestedVersionId !== null && filter_var($requestedVersionId, FILTER_VALIDATE_INT) === false) {
            abort(404);
        }
        $version = $requestedVersionId !== null
            ? $resume->versions()->whereKey($requestedVersionId)->firstOrFail()
            : $versionService->prepare($resume);

        abort_if(
            ResumeTemplates::pdfView((string) ($version->snapshot['template'] ?? '')) === null,
            422,
            'Le modèle de cette version ne peut pas être rendu en PDF. Sélectionnez un modèle compatible avant le paiement.'
        );

        if ($version->isPaid()) {
            return redirect()->route('resumes.versions.download', [$resume, $version])
                ->with('success', 'Cette version est déjà payée.');
        }

        return view('payments.create', [
            'resume' => $resume,
            'version' => $version,
            'template' => $version->snapshot['template'],
            'amount' => PaymentSimulationService::AMOUNT,
        ]);
    }


    /**
     * Create a pending payment.
     */
    public function store(Request $request, Resume $resume): RedirectResponse
    {
        $this->authorizeResume($resume);

        if ($request->exists('amount') || $request->exists('currency') || $request->exists('status')) {
            throw ValidationException::withMessages([
                'payment' => 'Le montant, la devise et le statut sont déterminés par le serveur.',
            ]);
        }

        $validated = $request->validate(['version_id' => ['required', 'integer']]);
        $version = $resume->versions()->whereKey($validated['version_id'])->firstOrFail();

        abort_if(
            ResumeTemplates::pdfView((string) ($version->snapshot['template'] ?? '')) === null,
            422,
            'Le modèle de cette version ne peut pas être rendu en PDF.'
        );

        if ($version->isPaid()) {
            return redirect()->route('resumes.versions.download', [$resume, $version])
                ->with('success', 'Cette version est déjà payée.');
        }

        try {
            $payment = DB::connection($resume->getConnectionName())->transaction(function () use ($request, $resume, $version): Payment {
                $lockedResume = Resume::query()->whereKey($resume->id)->lockForUpdate()->firstOrFail();
                abort_unless((int) $lockedResume->user_id === (int) $request->user()->id, 403);
                $lockedVersion = ResumeVersion::query()->whereKey($version->id)->lockForUpdate()->firstOrFail();
                abort_unless((int) $lockedVersion->resume_id === (int) $lockedResume->id, 404);

                if ($lockedVersion->isPaid()) {
                    throw new ConflictHttpException('This resume version has already been paid.');
                }

                $pending = Payment::query()->where('resume_version_id', $lockedVersion->id)
                    ->where('user_id', $request->user()->id)
                    ->where('resume_id', $lockedResume->id)
                    ->where('status', 'pending')->first();

                return $pending ?? Payment::create([
                    'user_id' => $request->user()->id,
                    'resume_id' => $lockedResume->id,
                    'resume_version_id' => $lockedVersion->id,
                    'amount' => PaymentSimulationService::AMOUNT,
                    'currency' => PaymentSimulationService::CURRENCY,
                    'provider' => 'simulation',
                    'status' => 'pending',
                ]);
            }, 3);
        } catch (QueryException $exception) {
            $payment = Payment::query()->where('resume_version_id', $version->id)
                ->where('user_id', $request->user()->id)->where('status', 'pending')->first();
            if (!$payment) {
                throw $exception;
            }
        }

        return redirect()->route('payments.show', $payment)
            ->with('success', 'Tentative de paiement simulé créée.');
    }

    private function legacyStore(
        Request $request,
        Resume $resume
    ) {
        // Make sure the CV belongs to the authenticated user.
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );

        // Validate payment provider.
        $validated = $request->validate([
            'provider' => [
                'required',
                'in:wave,orange_money',
            ],
        ]);

        // Check if this CV has already been paid.
        $alreadyPaid = Payment::where('user_id', auth()->id())
            ->where('resume_id', $resume->id)
            ->where('status', 'paid')
            ->exists();

        /*
        |--------------------------------------------------------------------------
        | Already paid
        |--------------------------------------------------------------------------
        |
        | If the CV has already been paid, there is no reason to create
        | another payment.
        |
        */

        if ($alreadyPaid) {
            return redirect()
                ->route(
                    'resumes.download.page',
                    $resume
                )
                ->with(
                    'success',
                    'Ce CV a déjà été payé. Vous pouvez maintenant le télécharger.'
                );
        }


        // Create the pending payment.
        $payment = $request->user()->payments()->create([
            'resume_id' => $resume->id,
            'amount' => 1000,
            'currency' => 'XOF',
            'provider' => $validated['provider'],
            'status' => 'pending',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Real payment integration
        |--------------------------------------------------------------------------
        |
        | Wave / Orange Money integration will be added later.
        |
        */

        return redirect()
            ->route(
                'payments.show',
                $payment
            )
            ->with(
                'success',
                'Paiement créé. Nous allons maintenant procéder au paiement.'
            );
    }


    /**
     * Display a payment.
     */
    public function show(Payment $payment)
    {
        // Make sure the payment belongs to the authenticated user.
        abort_unless(
            $payment->user_id === auth()->id(),
            403
        );

        abort_unless(
            $payment->resume_version_id
                && (int) $payment->resume_id === (int) $payment->resumeVersion?->resume_id
                && (int) $payment->resume?->user_id === (int) $payment->user_id,
            404
        );

        return view('payments.show', [
            'payment' => $payment->load(['resume', 'resumeVersion']),
        ]);
    }


    /**
     * Simulate a successful payment.
     *
     * Development/testing only.
     */
    public function testPaid(Request $request, Payment $payment, PaymentSimulationService $simulation): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless((int) $payment->user_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'scenario' => ['required', 'in:succeeded,failed,cancelled,pending'],
        ]);
        $payment = $simulation->simulate($payment, $validated['scenario']);

        if ($payment->status === 'paid') {
            return redirect()->route('resumes.versions.download', [
                $payment->resume_id,
                $payment->resume_version_id,
            ])
                ->with('success', 'Paiement simulé confirmé pour cette version.');
        }

        return redirect()->route('payments.show', $payment)
            ->with($payment->status === 'failed' ? 'error' : 'success', match ($payment->status) {
                'failed' => 'La simulation représente un paiement échoué.',
                'cancelled' => 'La simulation représente un paiement annulé.',
                default => 'Le paiement reste en attente.',
            });
    }

    private function legacyTestPaid(Payment $payment)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        // Make sure the payment belongs to the authenticated user.
        abort_unless(
            $payment->user_id === auth()->id(),
            403
        );


        // Make sure the payment is associated with a resume.
        if (!$payment->resume_id) {

            return redirect()
                ->route(
                    'payments.show',
                    $payment
                )
                ->with(
                    'error',
                    'Ce paiement n’est associé à aucun CV.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Mark payment as paid
        |--------------------------------------------------------------------------
        */

        throw new LogicException('Legacy payment simulation path is disabled.');


        /*
        |--------------------------------------------------------------------------
        | IMPORTANT
        |--------------------------------------------------------------------------
        |
        | The payment is now successful.
        |
        | We DO NOT return to payments.show.
        |
        | We go directly to the download page.
        |
        */

        return redirect()
            ->route(
                'resumes.download.page',
                $payment->resume_id
            )
            ->with(
                'success',
                'Paiement confirmé avec succès. Votre CV est maintenant disponible.'
            );
    }


    /**
     * Display the download page before the actual PDF download.
     */
    public function downloadPage(Resume $resume, ResumeVersionService $versionService)
    {
        $this->authorizeResume($resume);
        $version = $versionService->prepare($resume);
        $pendingPayment = Payment::query()
            ->where('user_id', auth()->id())
            ->where('resume_id', $resume->id)
            ->where('resume_version_id', $version->id)
            ->where('status', 'pending')
            ->first();
        $resume->load([
            'personalInformation', 'experiences', 'educations', 'skills', 'languages',
            'customSections.items',
        ]);

        return view('resumes.download', [
            'resume' => $resume,
            'version' => $version,
            'paid' => $version->isPaid(),
            'pendingPayment' => $pendingPayment,
        ]);
    }

    private function legacyDownloadPage(Resume $resume)
    {
        // Make sure the CV belongs to the authenticated user.
        abort_unless(
            $resume->user_id === auth()->id(),
            403
        );


        /*
        |--------------------------------------------------------------------------
        | Check payment status
        |--------------------------------------------------------------------------
        */

        $paid = Payment::where('user_id', auth()->id())
            ->where('resume_id', $resume->id)
            ->where('status', 'paid')
            ->exists();


        /*
        |--------------------------------------------------------------------------
        | Load selected template
        |--------------------------------------------------------------------------
        */

        $resume->load([
            'personalInformation',
            'experiences',
            'educations',
            'skills',
            'languages',
            'customSections.items',
        ]);


        return view('resumes.download', [
            'resume' => $resume,
            'paid' => $paid,
        ]);
    }

    private function authorizeResume(Resume $resume): void
    {
        abort_unless((int) $resume->user_id === (int) auth()->id(), 403);
    }
}
