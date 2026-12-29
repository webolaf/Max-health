<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin two-factor authentication gate. */
class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isSuperAdmin() || $request->session()->get('two_factor_passed') === true) {
            return $next($request);
        }

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.challenge');
        }

        if (app(\App\Services\SettingsService::class)->bool('require_admin_2fa')) {
            return redirect()->route('admin.2fa.setup')->with('warning', 'Two-factor authentication is required for administrator accounts. Please set it up to continue.');
        }

        return $next($request);
    }
}
