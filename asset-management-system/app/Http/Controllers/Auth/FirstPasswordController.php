<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class FirstPasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.change-first-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', Password::min(8), 'confirmed', 'different:current_password'],
        ], [
            'new_password.different' => 'Choose a new password that is different from your default password.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => $validated['new_password'],
            'must_change_password' => false,
        ]);
        $request->session()->regenerate();

        return to_route($user->dashboardRoute())->with('status', 'Your password has been changed.');
    }
}
