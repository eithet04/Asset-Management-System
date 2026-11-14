<?php

namespace App\Http\Controllers;

use App\Support\MyanmarPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $oldPhoto = $user->profile_photo_path;
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            ...($request->hasFile('profile_photo') ? [
                'profile_photo_path' => $request->file('profile_photo')->store('profile-photos', 'public'),
            ] : []),
        ]);
        if ($oldPhoto && $user->profile_photo_path !== $oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return to_route($user->dashboardRoute() ?? 'viewer.dashboard')->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);
        $request->user()->update(['password' => $validated['password']]);
        $request->session()->regenerate();

        return to_route($request->user()->dashboardRoute() ?? 'viewer.dashboard')->with('status', 'Password changed successfully.');
    }
}
