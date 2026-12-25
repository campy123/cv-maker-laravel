<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Models\Skill;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function index(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $skills = $resume->skills;

        return view('skills.index', compact(
            'resume',
            'skills'
        ));
    }

    public function store(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'level' => [
                'nullable',
                'in:Débutant,Intermédiaire,Avancé,Expert'
            ],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['sort_order'] = $resume->skills()->count();

        $resume->skills()->create($validated);

        return redirect()
            ->route('resumes.skills.index', $resume)
            ->with('success', 'Compétence ajoutée avec succès.');
    }

    public function destroy(
        Resume $resume,
        Skill $skill
    ) {
        abort_unless($resume->user_id === auth()->id(), 403);

        abort_unless($skill->resume_id === $resume->id, 404);

        $skill->delete();

        return redirect()
            ->route('resumes.skills.index', $resume)
            ->with('success', 'Compétence supprimée.');
    }
}