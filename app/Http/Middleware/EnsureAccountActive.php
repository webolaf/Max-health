<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checked on every request: a deactivated or archived account loses access immediately,
 * even with an existing session.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $inactive = ! $user || ! $user->is_active || $user->trashed()
            || ($user->isRetailer() && (! $user->retailer || $user->retailer->trashed()));

        if ($inactive) {
            $loginRoute = $user?->isSuperAdmin() ? 'admin.login' : 'retailer.login';
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your account is inactive.'], 401);
            }

            return redirect()->route($loginRoute)->withErrors(['username' => 'Your account is inactive. Please contact Max Health Care.']);
        }

        return $next($request);
    }
}
