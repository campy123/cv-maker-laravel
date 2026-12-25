<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Demander la suppression du compte
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            La demande désactive les opérations sur votre compte sans supprimer immédiatement vos CV, snapshots ou paiements. Les versions PDF déjà payées restent soumises à une politique de conservation qui n’est pas encore activée.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Demander la suppression</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                Confirmer la demande de suppression
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Cette demande bloquera la création et la modification de CV ainsi que tout nouveau paiement. Aucune donnée ne sera supprimée maintenant. La durée commerciale proposée de 30 jours reste non activée et soumise à validation juridique. Saisissez votre mot de passe pour confirmer.
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    Confirmer la demande
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
