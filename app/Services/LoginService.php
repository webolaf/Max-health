<?php

namespace App\Services;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginService
{
    public function __construct(protected AuditLogger $audit) {}

    /**
     * Authenticate a user for the given portal ("admin" or "retailer").
     * Uses one generic error for unknown users and wrong passwords to avoid account enumeration.
     */
    public function attempt(Request $request, string $portal): User
    {
        $username = Str::lower(trim((string) $request->input('username')));
        $throttleKey = 'login:'.$portal.'|'.$username.'|'.$request->ip();
        $perMinute = (int) config('mhc.auth.throttle_per_minute', 10);

        if (RateLimiter::tooManyAttempts($throttleKey, $perMinute)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->record(null, $username, $portal, 'throttled', $request);
            throw ValidationException::withMessages(['username' => "Too many login attempts. Please try again in {$seconds} seconds."]);
        }
        RateLimiter::hit($throttleKey, 60);

        $role = $portal === 'admin' ? User::ROLE_ADMIN : User::ROLE_RETAILER;
        $user = User::where('username', $username)->where('role', $role)->first();
        $generic = ValidationException::withMessages(['username' => 'These credentials do not match our records.']);

        if (! $user) {
            Hash::check((string) $request->input('password'), '$2y$12$'.str_repeat('a', 53)); // equalise timing
            $this->record(null, $username, $portal, 'failed', $request);
            throw $generic;
        }

        if ($user->isLocked()) {
            $this->record($user, $username, $portal, 'locked', $request);
            $minutes = (int) ceil(now()->diffInSeconds($user->locked_until) / 60);
            throw ValidationException::withMessages(['username' => "This account is temporarily locked after repeated failed attempts. Try again in {$minutes} minute(s)."]);
        }

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            $attempts = $user->failed_login_attempts + 1;
            $max = (int) config('mhc.auth.max_attempts', 5);
            $user->forceFill([
                'failed_login_attempts' => $attempts >= $max ? 0 : $attempts,
                'locked_until' => $attempts >= $max ? now()->addMinutes((int) config('mhc.auth.lockout_minutes', 15)) : null,
            ])->save();
            $this->record($user, $username, $portal, $attempts >= $max ? 'locked' : 'failed', $request);
            throw $generic;
        }

        if (! $user->is_active || ($user->isRetailer() && (! $user->retailer || $user->retailer->trashed()))) {
            $this->record($user, $username, $portal, 'inactive', $request);
            throw ValidationException::withMessages(['username' => 'Your account is inactive. Please contact Max Health Care.']);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user);
        $request->session()->regenerate();   // session fixation protection
        $request->session()->put('auth_portal', $portal);

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->record($user, $username, $portal, 'success', $request);
        if ($user->isSuperAdmin()) {
            $this->audit->log('admin_login', 'auth', $user->id);
        }

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();
        if ($user) {
            $this->record($user, $user->username, $user->isSuperAdmin() ? 'admin' : 'retailer', 'logout', $request);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function record(?User $user, ?string $username, string $portal, string $event, Request $request): void
    {
        $log = new LoginLog();
        $log->forceFill([
            'user_id' => $user?->id,
            'username' => Str::limit((string) $username, 95, ''),
            'portal' => $portal,
            'event' => $event,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            'created_at' => now(),
        ])->save();
    }
}
