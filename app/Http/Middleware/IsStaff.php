<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsStaff
{
    /**
     * Allow admins, complaint officers and department heads (RBAC).
     * Admin-only actions use the stricter IsAdmin middleware.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isStaff()) {
            abort(403, 'Unauthorized. Staff only.');
        }

        return $next($request);
    }
}
