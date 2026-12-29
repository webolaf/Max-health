<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Http\Middleware\RetailerMaintenance;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureAccountActive::class,
            'password.changed' => EnsurePasswordChanged::class,
            'admin.2fa' => EnsureTwoFactorVerified::class,
            'retailer.maintenance' => RetailerMaintenance::class,
        ]);

        // Unauthenticated users go to the login page of the portal they tried to open.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.login')
            : route('retailer.login'));

        // Authenticated users visiting a login page go to their own dashboard.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isSuperAdmin()
            ? route('admin.dashboard')
            : route('retailer.dashboard'));

        // Trusted proxies are set from config (TRUSTED_PROXIES) in AppServiceProvider.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Expired CSRF token / session: send the user back with a friendly message instead of a 419 page.
        // Laravel converts TokenMismatchException into an HttpException(419) before render callbacks run.
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $e->getPrevious() instanceof TokenMismatchException) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your session has expired. Please reload the page.'], 419);
            }

            return redirect()->back()->withInput($request->except('password', 'password_confirmation', 'current_password'))
                ->with('error', 'Your session expired. Please try again.');
        });

        // Never leak SQL / connection details to end users (APP_DEBUG=false in production).
        $exceptions->dontReportDuplicates();
    })->create();
