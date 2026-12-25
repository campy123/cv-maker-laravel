<?php

namespace App\Http\Controllers;

use App\Models\PersonalInformation;
use App\Models\Resume;
use Illuminate\Http\Request;

class PersonalInformationController extends Controller
{
    /**
     * Afficher le formulaire.
     */
    public function edit(Resume $resume)
    {
        // Vérifier que le CV appartient bien à l'utilisateur connecté
        abort_unless($resume->user_id === auth()->id(), 403);

        $personalInformation = $resume->personalInformation;

        return view('personal-information.edit', compact(
            'resume',
            'personalInformation'
        ));
    }

    /**
     * Enregistrer les informations.
     */
    public function update(Request $request, Resume $resume)
    {
        // Sécurité : le CV doit appartenir à l'utilisateur
        abort_unless($resume->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'professional_title' => ['nullable', 'string', 'max:150'],

            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],

            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],

            'linkedin' => ['nullable', 'url', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],

            'summary' => ['nullable', 'string', 'max:3000'],
        ]);

        $resume->personalInformation()->updateOrCreate(
            [
                'resume_id' => $resume->id,
            ],
            $validated
        );

        return redirect()
            ->route('resumes.personal-information.edit', $resume)
            ->with('success', 'Informations personnelles enregistrées.');
    }
}