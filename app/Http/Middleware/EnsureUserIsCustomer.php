<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsCustomer
{
    /**
     * Keep employees out of the customer API. They share the sign-in flow with
     * customers, so they hold a valid token, but they have no wallet, deposits,
     * trading or withdrawals of their own. Usage: ->middleware('customer')
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if($user === null || $user->isEmployee(), 403, 'This endpoint is only available to customers.');

        return $next($request);
    }
}
