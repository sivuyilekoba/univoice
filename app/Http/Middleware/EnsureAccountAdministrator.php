<?php

namespace App\Http\Middleware;

use App\Models\AccountUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountAdministrator
{
    /**
     * Restrict workspace administration to members with the administrator role.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $membership = $request->attributes->get('account_user');

        abort_unless(
            $membership instanceof AccountUser && $membership->isAdministrator(),
            403,
            'Only workspace administrators can manage settings.',
        );

        return $next($request);
    }
}
