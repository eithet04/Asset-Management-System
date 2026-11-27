<?php

namespace App\Http\Controllers;

use App\Support\MyanmarPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $phone = trim((string) $request->input('phone', ''));
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => $phone === '' ? null : (MyanmarPhoneNumber::normalize($phone) ?? $phone),
        ]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^\+959[2-9]\d{6,8}$/', Rule::unique('users', 'phone')->ignore($user->id)],
        ]);
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        return to_route('account')->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);
        $request->user()->update(['password' => $validated['password']]);
        $request->session()->regenerate();

        return to_route('account')->with('status', 'Password changed successfully.');
    }
}
