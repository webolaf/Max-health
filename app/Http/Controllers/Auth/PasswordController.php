<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        $layout = $request->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.retailer';

        return view('auth.change-password', ['layout' => $layout, 'forced' => $request->user()->must_change_password]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ], [
            'password.different' => 'The new password must be different from the current password.',
        ]);

        $user->forceFill([
            'password' => Hash::make($request->input('password')),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        // Sign out every other session of this user.
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();

        $audit->log('password_changed', 'auth', $user->id);

        return redirect()->route($user->isSuperAdmin() ? 'admin.dashboard' : 'retailer.dashboard')
            ->with('success', 'Your password has been updated.');
    }
}
