<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsEmployee
{
    /**
     * The mirror of EnsureUserIsCustomer: attendance and performance warnings
     * belong to employees only. Usage: ->middleware('employee')
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $user->isEmployee(), 403, 'This endpoint is only available to employees.');

        return $next($request);
    }
}
