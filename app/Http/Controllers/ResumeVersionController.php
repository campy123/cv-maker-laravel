<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Services\EligiblePayment;
use Illuminate\Http\Request;

class ResumeVersionController extends Controller
{
    public function index(Request $request, Resume $resume, EligiblePayment $eligiblePayment)
    {
        abort_unless((int) $resume->user_id === (int) $request->user()->id, 403);

        $query = $resume->versions()
            ->with('payments')
            ->reorder('version_number', 'desc');

        if ($request->user()->isPendingDeletion()) {
            $eligibleVersionIds = $eligiblePayment->query()
                ->where('p.user_id', $request->user()->id)
                ->where('p.resume_id', $resume->id)
                ->select('p.resume_version_id');
            $query->whereIn('id', $eligibleVersionIds);
        }

        $versions = $query->get();

        return view('resumes.versions.index', [
            'resume' => $resume,
            'versions' => $versions,
        ]);
    }
}
