<?php

namespace App\Http\Controllers;

use App\Models\Experience;
use App\Models\Resume;
use Illuminate\Http\Request;

class ExperienceController extends Controller
{
    /**
     * Afficher les expériences du CV.
     */
    public function index(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $experiences = $resume->experiences;

        return view('experiences.index', compact(
            'resume',
            'experiences'
        ));
    }

    /**
     * Ajouter une expérience.
     */
    public function store(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'job_title' => ['required', 'string', 'max:150'],

            'company' => ['required', 'string', 'max:150'],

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

        $validated['sort_order'] = $resume->experiences()->count();

        $resume->experiences()->create($validated);

        return redirect()
            ->route('resumes.experiences.index', $resume)
            ->with('success', 'Expérience ajoutée avec succès.');
    }

    /**
     * Supprimer une expérience.
     */
    public function destroy(
        Resume $resume,
        Experience $experience
    ) {
        abort_unless($resume->user_id === auth()->id(), 403);

        abort_unless($experience->resume_id === $resume->id, 404);

        $experience->delete();

        return redirect()
            ->route('resumes.experiences.index', $resume)
            ->with('success', 'Expérience supprimée.');
    }
}