<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AccountDeletionPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function __construct(private readonly AccountDeletionPolicy $policy)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user instanceof User || $user->account_status === User::ACCOUNT_STATUS_ACTIVE) {
            return $next($request);
        }

        if ($user->isPendingDeletion()) {
            abort_if($this->policy->hasExpired($user), 403, 'The account retention period has expired.');

            if ($request->routeIs(
                'profile.edit',
                'profile.deletion.cancel',
                'logout',
                'resumes.versions.index',
                'resumes.versions.download'
            )) {
                return $next($request);
            }

            if ($request->isMethodSafe()) {
                return redirect()->route('profile.edit')->with('account_notice',
                    'Votre compte est en attente de suppression. Les opérations de création, modification et paiement sont désactivées.');
            }
        }

        abort(403, 'This account cannot perform this operation.');
    }
}
