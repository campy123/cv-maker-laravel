<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Models\CustomSection;
use App\Models\CustomSectionItem;
use Illuminate\Http\Request;

class CustomSectionController extends Controller
{
    /**
     * Affiche les sections personnalisées du CV.
     */
    public function index(Resume $resume)
    {
        // Vérifie que le CV appartient bien à l'utilisateur connecté.
        abort_unless($resume->user_id === auth()->id(), 403);

        // Récupère toutes les sections personnalisées du CV.
        // Elles sont triées selon leur ordre d'affichage.
        $sections = $resume->customSections()
            ->with('items')
            ->orderBy('sort_order')
            ->get();

        // Retourne la page contenant les sections personnalisées.
        return view('resumes.custom-sections.index', compact(
            'resume',
            'sections'
        ));
    }

    /**
     * Crée une nouvelle section personnalisée.
     */
    public function storeSection(Request $request, Resume $resume)
    {
        // Vérifie que le CV appartient à l'utilisateur connecté.
        abort_unless($resume->user_id === auth()->id(), 403);

        // Vérifie les données envoyées par le formulaire.
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
        ]);

        // Détermine automatiquement la position de la nouvelle section.
        $sortOrder = $resume->customSections()->count();

        // Crée la section dans la base de données.
        $resume->customSections()->create([
            'title' => $validated['title'],
            'sort_order' => $sortOrder,
        ]);

        // Retourne vers la page des sections.
        return back()->with('success', 'Section ajoutée avec succès.');
    }

    /**
     * Supprime une section personnalisée.
     */
    public function destroySection(
        Resume $resume,
        CustomSection $customSection
    ) {
        // Vérifie que le CV appartient à l'utilisateur connecté.
        abort_unless($resume->user_id === auth()->id(), 403);

        // Vérifie que la section appartient bien à ce CV.
        abort_unless($customSection->resume_id === $resume->id, 404);

        // Supprime la section.
        $customSection->delete();

        // Retourne à la page précédente avec un message.
        return back()->with('success', 'Section supprimée.');
    }

    /**
     * Ajoute un élément dans une section personnalisée.
     */
    public function storeItem(
        Request $request,
        Resume $resume,
        CustomSection $customSection
    ) {
        // Vérifie que le CV appartient à l'utilisateur connecté.
        abort_unless($resume->user_id === auth()->id(), 403);

        // Vérifie que la section appartient bien au CV.
        abort_unless($customSection->resume_id === $resume->id, 404);

        // Validate the item fields submitted by the form.
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],

            // IMPORTANT: the database column is called "content".
            'content' => ['nullable', 'string'],
        ]);

        // Put the new item at the end of the current section.
        $sortOrder = $customSection->items()->count();

        // Create the item using the real database column name.
        $customSection->items()->create([
            'title' => $validated['title'],
            'content' => $validated['content'] ?? null,
            'sort_order' => $sortOrder,
        ]);

        // Retourne à la page des sections.
        return back()->with('success', 'Élément ajouté avec succès.');
    }

    /**
     * Supprime un élément d'une section.
     */
    public function destroyItem(
        Resume $resume,
        CustomSection $customSection,
        CustomSectionItem $item
    ) {
        // Vérifie que le CV appartient à l'utilisateur connecté.
        abort_unless($resume->user_id === auth()->id(), 403);

        // Vérifie que la section appartient au CV.
        abort_unless($customSection->resume_id === $resume->id, 404);

        // Vérifie que l'élément appartient à la section.
        abort_unless($item->custom_section_id === $customSection->id, 404);

        // Supprime l'élément.
        $item->delete();

        // Retourne à la page précédente.
        return back()->with('success', 'Élément supprimé.');
    }
}