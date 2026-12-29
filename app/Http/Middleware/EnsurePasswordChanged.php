<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Forces a password change on first login / after an admin reset. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->must_change_password) {
            $route = $user->isSuperAdmin() ? 'admin.password.edit' : 'retailer.password.edit';
            if (! $request->routeIs($route, str_replace('.edit', '.update', $route))) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Please change your password before continuing.'], 403);
                }

                return redirect()->route($route)->with('warning', 'Please set a new password before continuing.');
            }
        }

        return $next($request);
    }
}
