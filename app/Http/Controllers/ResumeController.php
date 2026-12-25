<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Support\ResumeTemplates;
use Illuminate\Http\Request;

class ResumeController extends Controller
{
    /**
     * Afficher le formulaire de création.
     */
    public function create()
    {
        return view('cv.create', [
            'templates' => ResumeTemplates::supported(),
        ]);
    }

    /**
     * Enregistrer un nouveau CV.
     */
    public function store(Request $request)
    {
        // Valider les informations saisies lors de la création du CV.
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],

            'language' => ['required', 'in:fr,en'],

            'template' => ['required', 'string', 'in:' . implode(',', ResumeTemplates::supported())],
        ]);

        // Créer le CV associé à l'utilisateur connecté.
        $resume = $request->user()->resumes()->create([
            'title' => $validated['title'],
            'language' => $validated['language'],
            'template' => $validated['template'],
            'status' => 'draft',
        ]);

        // Après la création, commencer le parcours du CV Builder
        // avec la page Personal Information.
        return redirect()
            ->route('resumes.builder.personal', $resume)
            ->with(
                'success',
                'Votre CV a été créé. Commencez maintenant par renseigner vos informations personnelles.'
            );
    }

    /**
     * Supprimer un CV.
     */
    public function destroy(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        // Supprimer le CV.
        $resume->delete();

        // Retourner au Dashboard après la suppression.
        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'CV supprimé avec succès.'
            );
    }

}
