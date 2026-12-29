<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Database-driven maintenance mode for the retailer portal (admins are unaffected). */
class RetailerMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(\App\Services\SettingsService::class)->bool('maintenance_mode')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => setting('maintenance_message')], 503);
            }

            return response()->view('errors.maintenance', ['message' => setting('maintenance_message')], 503);
        }

        return $next($request);
    }
}
