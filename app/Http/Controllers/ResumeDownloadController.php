<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Services\EligiblePayment;
use App\Services\AccountDeletionPolicy;
use App\Services\ResumeVersionSnapshotPresenter;
use App\Services\ResumeVersionService;
use App\Support\ResumeTemplates;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ResumeDownloadController extends Controller
{
    public function download(
        Request $request,
        Resume $resume,
        ResumeVersionService $versionService,
        ResumeVersionSnapshotPresenter $presenter,
        EligiblePayment $eligiblePayment,
        AccountDeletionPolicy $deletionPolicy
    ) {
        abort_unless((int) $resume->user_id === (int) $request->user()->id, 403);

        return $this->downloadPaidVersion(
            $request,
            $resume,
            $versionService->prepare($resume),
            $presenter,
            $eligiblePayment,
            $deletionPolicy
        );
    }

    public function downloadVersion(
        Request $request,
        Resume $resume,
        ResumeVersion $version,
        ResumeVersionSnapshotPresenter $presenter,
        EligiblePayment $eligiblePayment,
        AccountDeletionPolicy $deletionPolicy
    ) {
        abort_unless((int) $resume->user_id === (int) $request->user()->id, 403);
        abort_unless((int) $version->resume_id === (int) $resume->id, 404);

        return $this->downloadPaidVersion($request, $resume, $version, $presenter, $eligiblePayment, $deletionPolicy);
    }

    private function downloadPaidVersion(
        Request $request,
        Resume $resume,
        ResumeVersion $version,
        ResumeVersionSnapshotPresenter $presenter,
        EligiblePayment $eligiblePayment,
        AccountDeletionPolicy $deletionPolicy
    ) {
        abort_if($deletionPolicy->hasExpired($request->user()), 403, 'The account retention period has expired.');

        $payment = $eligiblePayment->existsForVersion(
            $version,
            (int) $request->user()->id,
            (int) $resume->id
        );

        if (!$payment) {
            abort_if($request->user()->isPendingDeletion(), 403, 'Pending deletion accounts cannot pay for new versions.');

            return redirect()->route('payments.create', [
                'resume' => $resume->id,
                'version_id' => $version->id,
            ])->with('error', 'Cette version doit être payée avant son téléchargement.');
        }

        $snapshotResume = $presenter->present($version);
        $template = ResumeTemplates::pdfView((string) $snapshotResume->template);
        abort_if($template === null, 422, 'This resume version uses an unsupported template.');

        $pdf = Pdf::loadView('resumes.templates.' . $template, [
            'resume' => $snapshotResume,
        ]);
        $pdf->setPaper('a4', 'portrait');

        $fileName = str($snapshotResume->title ?: 'CV')
            ->slug('_')
            ->append('_v' . $version->version_number . '.pdf')
            ->toString();

        return $pdf->download($fileName);
    }
}
