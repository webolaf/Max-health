<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(protected LoginService $login) {}

    public function showAdmin(): View
    {
        return view('auth.login', ['portal' => 'admin']);
    }

    public function showRetailer(): View
    {
        return view('auth.login', ['portal' => 'retailer']);
    }

    public function loginAdmin(Request $request): RedirectResponse
    {
        $this->validateLogin($request);
        $this->login->attempt($request, 'admin');

        // Two-factor middleware decides whether a challenge or setup is required.
        return redirect()->intended(route('admin.dashboard'));
    }

    public function loginRetailer(Request $request): RedirectResponse
    {
        $this->validateLogin($request);
        $this->login->attempt($request, 'retailer');

        return redirect()->intended(route('retailer.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $isAdmin = $request->user()?->isSuperAdmin();
        $this->login->logout($request);

        return redirect()->route($isAdmin ? 'admin.login' : 'retailer.login')->with('success', 'You have been logged out securely.');
    }

    protected function validateLogin(Request $request): void
    {
        $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:255'],
        ]);
    }
}
