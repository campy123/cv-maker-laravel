<?php

namespace App\Http\Controllers;

use App\Models\Education;
use App\Models\Resume;
use Illuminate\Http\Request;

class EducationController extends Controller
{
    public function index(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $educations = $resume->educations;

        return view('educations.index', compact(
            'resume',
            'educations'
        ));
    }

    public function store(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'degree' => ['required', 'string', 'max:200'],
            'institution' => ['required', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:150'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $validated['is_current'] = $request->boolean('is_current');

        if ($validated['is_current']) {
            $validated['end_date'] = null;
        }

        $validated['sort_order'] = $resume->educations()->count();

        $resume->educations()->create($validated);

        return redirect()
            ->route('resumes.educations.index', $resume)
            ->with('success', 'Formation ajoutée avec succès.');
    }

    public function destroy(
        Resume $resume,
        Education $education
    ) {
        abort_unless($resume->user_id === auth()->id(), 403);

        abort_unless($education->resume_id === $resume->id, 404);

        $education->delete();

        return redirect()
            ->route('resumes.educations.index', $resume)
            ->with('success', 'Formation supprimée.');
    }
}