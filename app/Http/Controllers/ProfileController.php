<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AccountDeletionPolicy;
use App\Services\AccountLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, AccountDeletionPolicy $policy): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'deletionPolicyEnabled' => $policy->isEnabled(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request, AccountLifecycleService $lifecycle): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        if (!$lifecycle->requestDeletion($request->user())) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => 'The last active administrator account cannot request deletion.',
            ], 'userDeletion');
        }

        return Redirect::route('profile.edit')->with('account_notice',
            'Votre demande est enregistrée. Aucune donnée n’a été supprimée. Les versions PDF déjà payées restent accessibles tant qu’une politique validée ne fixe pas leur expiration.');
    }

    public function cancelDeletion(Request $request, AccountLifecycleService $lifecycle): RedirectResponse
    {
        abort_unless($request->user()->isPendingDeletion(), 409);

        $lifecycle->cancelDeletion($request->user());

        return Redirect::route('profile.edit')->with('status', 'account-deletion-cancelled');
    }
}
