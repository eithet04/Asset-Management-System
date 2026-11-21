<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SendLoginCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\CompanySetting;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Throwable;

class AuthenticationController extends Controller
{
    public function __construct(private SendLoginCode $sendLoginCode) {}

    public function dashboard(Request $request): View|RedirectResponse
    {
        return $this->redirectAuthenticatedUser($request) ?? $this->loginView();
    }

    public function createLogin(Request $request): View|RedirectResponse
    {
        return $this->redirectAuthenticatedUser($request) ?? $this->loginView();
    }

    /**
     * The login page, with the support email from Company settings when one is saved.
     * A missing settings table must never stop people from signing in.
     */
    private function loginView(): View
    {
        return view('auth.login', [
            'supportEmail' => rescue(fn (): ?string => CompanySetting::query()->value('contact_email'), null, report: false),
        ]);
    }

    public function storeLogin(LoginRequest $request): RedirectResponse
    {
        $identifier = $request->validated('identifier');
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $user = User::query()
            ->when($isEmail,
                fn ($query) => $query->where('email', $identifier),
                fn ($query) => $query->whereHas('employee', fn ($employee) => $employee->where('employee_code', mb_strtoupper($identifier))),
            )
            ->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)
            || $user->dashboardRoute() === null
            || ! $user->is_active) {
            app(AuditLogger::class)->recordFailedLogin((string) $identifier, $request);

            return back()
                ->withErrors(['identifier' => 'These credentials do not match an active account.'])
                ->onlyInput('identifier');
        }

        if (config('auth.two_factor.enabled')) {
            return $this->startTwoFactor($request, $user);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->must_change_password) {
            return to_route('password.change');
        }

        return redirect()->route($user->dashboardRoute());
    }

    private function startTwoFactor(LoginRequest $request, User $user): RedirectResponse
    {
        try {
            $this->sendLoginCode->handle($request->session(), $user, $request->boolean('remember'));
        } catch (Throwable $exception) {
            report($exception);
            $request->session()->forget(SendLoginCode::SESSION_KEY);

            return back()
                ->withErrors(['identifier' => 'We could not send a code to your email right now. Please try again in a moment.'])
                ->onlyInput('identifier');
        }

        return to_route('login.verify');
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
            if ($user->must_change_password) {
                return to_route('password.change');
            }

            return redirect()->route($user->dashboardRoute());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return null;
    }
}
