<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Server-side role check: role:super_admin or role:retailer. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (! $user || $user->role !== $role) {
            abort(403, 'You are not authorised to access this area.');
        }

        return $next($request);
    }
}
