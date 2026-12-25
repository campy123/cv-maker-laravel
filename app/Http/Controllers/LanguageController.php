<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Models\Resume;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function index(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $languages = $resume->languages;

        return view('languages.index', compact(
            'resume',
            'languages'
        ));
    }

    public function store(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'level' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['sort_order'] = $resume->languages()->count();

        $resume->languages()->create($validated);

        return redirect()
            ->route('resumes.languages.index', $resume)
            ->with('success', 'Langue ajoutée avec succès.');
    }

    public function destroy(
        Resume $resume,
        Language $language
    ) {
        abort_unless($resume->user_id === auth()->id(), 403);

        abort_unless($language->resume_id === $resume->id, 404);

        $language->delete();

        return redirect()
            ->route('resumes.languages.index', $resume)
            ->with('success', 'Langue supprimée.');
    }
}