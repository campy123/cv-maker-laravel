@props([
    'resume',
    'previous' => null,
    'next' => null,
    'nextText' => 'Next →',
])

{{-- 
    Ce composant affiche les boutons Previous et Next
    en bas de chaque étape du CV Builder.
--}}

<div class="mt-8 pt-6 border-t border-gray-200 flex items-center justify-between">

    {{-- 
        Bouton Previous.
        Il n'est affiché que si une route précédente
        a été fournie.
    --}}
    <div>
        @if ($previous)
            <a
                href="{{ route($previous, $resume) }}"
                class="inline-flex items-center px-5 py-2.5 bg-gray-100
                       border border-gray-300 rounded-lg text-sm font-medium
                       text-gray-700 hover:bg-gray-200 transition"
            >
                ← Previous
            </a>
        @endif
    </div>

    {{-- 
        Bouton Next.
        Il n'est affiché que si une route suivante
        a été fournie.
    --}}
    <div>
        @if ($next)
            <a
                href="{{ route($next, $resume) }}"
                class="inline-flex items-center px-5 py-2.5 bg-blue-600
                       border border-transparent rounded-lg text-sm font-medium
                       text-white hover:bg-blue-700 transition"
            >
                {{ $nextText }}
            </a>
        @endif
    </div>

</div>