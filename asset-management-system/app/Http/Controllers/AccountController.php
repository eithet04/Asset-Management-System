<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * "My profile": one page for every role, opened from the user menu in the top bar.
 *
 * Roles that could already edit their own details (IT Technician, Management Viewer,
 * Asset Controller) get the edit form; everyone else sees their details read-only,
 * because an administrator manages those accounts.
 */
class AccountController extends Controller
{
    /** @var array<string, array{profile: string, password: string}> */
    private const EDIT_ROUTES = [
        User::ROLE_IT_TECHNICIAN => ['profile' => 'it.profile.update', 'password' => 'it.password.update'],
        User::ROLE_MANAGEMENT_VIEWER => ['profile' => 'viewer.profile.update', 'password' => 'viewer.password.update'],
        User::ROLE_ASSET_CONTROLLER => ['profile' => 'asset-controller.profile.update', 'password' => 'asset-controller.password.update'],
    ];

    public function __invoke(Request $request): View
    {
        $user = $request->user()->load(['role', 'employee.department']);
        $editRoutes = self::EDIT_ROUTES[$user->role?->slug] ?? null;

        return view('account.show', [
            'user' => $user,
            'avatarUrl' => $user->profile_photo_path ? Storage::disk('public')->url($user->profile_photo_path) : null,
            'profileAction' => $editRoutes ? route($editRoutes['profile']) : null,
            'passwordAction' => $editRoutes ? route($editRoutes['password']) : null,
        ]);
    }
}
