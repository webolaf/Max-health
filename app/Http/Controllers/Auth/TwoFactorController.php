<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\LoginService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(protected TwoFactorService $twoFactor, protected AuditLogger $audit) {}

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasTwoFactorEnabled() && $request->session()->get('two_factor_passed') !== true) {
            return redirect()->route('admin.2fa.challenge');
        }
        $secret = $request->session()->get('2fa_pending_secret') ?? $this->twoFactor->generateSecret();
        $request->session()->put('2fa_pending_secret', $secret);

        return view('auth.two-factor-setup', [
            'secret' => $secret,
            'qr' => $this->twoFactor->qrCodeSvg($user->username, $secret),
            'enabled' => $user->hasTwoFactorEnabled(),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        $secret = $request->session()->get('2fa_pending_secret');

        if (! $secret || ! $this->twoFactor->verify($secret, $request->input('code'), $user->id)) {
            return back()->withErrors(['code' => 'The code is invalid. Check the time on your phone and try again.']);
        }

        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('2fa_pending_secret');
        $request->session()->put('two_factor_passed', true);
        $this->audit->log('2fa_enabled', 'auth', $user->id);

        return redirect()->route('admin.dashboard')->with('success', 'Two-factor authentication is now active on your account.');
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled() || $request->session()->get('two_factor_passed') === true) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request, LoginService $login): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled() || ! $this->twoFactor->verify($user->two_factor_secret, $request->input('code'), $user->id)) {
            $login->record($user, $user->username, 'admin', '2fa_failed', $request);

            return back()->withErrors(['code' => 'The authentication code is invalid.']);
        }

        $request->session()->regenerate();
        $request->session()->put('two_factor_passed', true);
        $login->record($user, $user->username, 'admin', '2fa_success', $request);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        if (app(\App\Services\SettingsService::class)->bool('require_admin_2fa')) {
            return back()->with('error', 'Two-factor authentication is mandatory. Turn off the requirement in Settings first.');
        }
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->audit->log('2fa_disabled', 'auth', $request->user()->id);

        return back()->with('success', 'Two-factor authentication has been disabled.');
    }
}
