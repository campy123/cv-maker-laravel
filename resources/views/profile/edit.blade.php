<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('account_notice'))
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
                    {{ session('account_notice') }}
                </div>
            @endif

            @if (session('status') === 'account-deletion-cancelled')
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    Votre demande a été annulée. Votre compte est de nouveau actif.
                </div>
            @endif

            <section class="rounded-lg border {{ $user->isPendingDeletion() ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-white' }} p-4 shadow-sm sm:p-6" aria-labelledby="account-lifecycle-heading">
                <h2 id="account-lifecycle-heading" class="text-lg font-semibold text-slate-900">État du compte</h2>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">Statut</dt><dd class="mt-1 font-semibold">{{ $user->isPendingDeletion() ? 'Suppression demandée' : 'Actif' }}</dd></div>
                    <div><dt class="text-slate-500">Demande reçue</dt><dd class="mt-1 font-semibold">{{ $user->deletion_requested_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Fin de conservation</dt><dd class="mt-1 font-semibold">{{ $user->scheduled_deletion_at?->format('d/m/Y H:i') ?? 'Non programmée' }}</dd></div>
                </dl>
                @if ($user->isPendingDeletion())
                    <p class="mt-4 text-sm leading-6 text-slate-700">
                        La demande bloque la création, la modification et les nouveaux paiements. Aucune donnée n’est supprimée automatiquement.
                        Les PDF déjà payés restent accessibles tant qu’aucune politique validée ne fixe une échéance.
                        La conservation de 30 jours est une proposition commerciale, non activée et en attente de validation juridique.
                    </p>
                    <form method="POST" action="{{ route('profile.deletion.cancel') }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Annuler ma demande</button>
                    </form>
                @elseif (!$deletionPolicyEnabled)
                    <p class="mt-3 text-sm text-slate-600">La durée commerciale proposée de 30 jours n’est pas activée; aucune suppression automatique n’est programmée.</p>
                @endif
            </section>

            @if (!$user->isPendingDeletion())
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
