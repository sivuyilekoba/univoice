<?php

namespace App\Http\Middleware;

use App\Support\CurrentAccount;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountMembership
{
    /**
     * Resolve the workspace for the authenticated user and scope the request
     * to it. Agents without a membership are rejected rather than defaulting
     * to an arbitrary account.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $accountId = $request->session()->get('account_id');

        $accountUser = $user->accountUsers()
            ->with('account')
            ->when($accountId, fn ($query) => $query->where('account_id', $accountId))
            ->first();

        abort_if($accountUser?->account === null, 403, 'You do not belong to a workspace.');

        CurrentAccount::set($accountUser->account);
        $request->attributes->set('account', $accountUser->account);
        $request->attributes->set('account_user', $accountUser);

        try {
            return $next($request);
        } finally {
            CurrentAccount::forget();
        }
    }
}
