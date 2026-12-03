<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /** Deny report access unless the authenticated user is an operator.
     *
     * @param Request $request Incoming request.
     * @param Closure $next Next middleware.
     *
     * @return Response Next response or a 403 error.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 403);

        return $next($request);
    }
}
