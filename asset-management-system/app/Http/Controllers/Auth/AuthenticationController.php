<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticationController extends Controller
{
    public function dashboard(Request $request): View|RedirectResponse
    {
        return $this->redirectAuthenticatedUser($request) ?? view('auth.login');
    }

    public function createLogin(Request $request): View|RedirectResponse
    {
        return $this->redirectAuthenticatedUser($request) ?? view('auth.login');
    }

    public function storeLogin(LoginRequest $request): RedirectResponse
    {
        $identifier = $request->validated('identifier');
        $user = User::query()
            ->where(str_contains($identifier, '@') ? 'email' : 'phone', $identifier)
            ->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)
            || ! $user->is_active || $user->dashboardRoute() === null) {
            return back()
                ->withErrors(['identifier' => 'These credentials do not match an active account.'])
                ->onlyInput('identifier');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute());
    }

    public function createRegistration(Request $request): View|RedirectResponse
    {
        return $this->redirectAuthenticatedUser($request) ?? view('auth.register');
    }

    public function storeRegistration(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $employeeRole = Role::query()->firstOrCreate(
            ['slug' => User::ROLE_EMPLOYEE],
            ['name' => 'Employee'],
        );

        $user = DB::transaction(function () use ($validated, $employeeRole): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role_id' => $employeeRole->id,
                'is_active' => true,
            ]);
            $employee = Employee::createForUser($user);
            $employee->update(['phone' => $user->phone]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectAuthenticatedUser(Request $request): ?RedirectResponse
    {
        $user = Auth::user();

        if ($user === null) {
            return null;
        }

        if ($user->is_active && $user->dashboardRoute() !== null) {
            return redirect()->route($user->dashboardRoute());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return null;
    }
}
