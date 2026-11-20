<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SendLoginCode;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Throwable;

/**
 * The second sign-in step: "Enter the 6-digit code we sent you".
 *
 * The challenge lives in the session (see SendLoginCode). Rules: the code
 * works once, expires after 10 minutes, allows 5 wrong tries, and a new code
 * can be sent after 60 seconds.
 */
class TwoFactorController extends Controller
{
    public function __construct(private SendLoginCode $sendLoginCode) {}

    public function show(Request $request): View|RedirectResponse
    {
        [$challenge, $user] = $this->challenge($request);
        if ($user === null) {
            return $this->restart($request);
        }

        return view('auth.two-factor', [
            'destination' => SendLoginCode::maskedDestination($user),
            'resendIn' => $this->secondsUntilResend($challenge),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        [$challenge, $user] = $this->challenge($request);
        if ($user === null) {
            return $this->restart($request);
        }
        $request->merge(['code' => preg_replace('/\D/', '', (string) $request->input('code'))]);
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Enter the 6-digit code.',
            'code.digits' => 'The code has 6 digits.',
        ]);

        if (now()->getTimestamp() > $challenge['expires_at']) {
            return back()->withErrors(['code' => 'This code has expired. Send a new code.']);
        }

        if (! Hash::check($request->input('code'), $challenge['code_hash'])) {
            $challenge['attempts']++;
            $triesLeft = (int) config('auth.two_factor.max_attempts') - $challenge['attempts'];
            if ($triesLeft <= 0) {
                return $this->restart($request, 'Too many wrong codes. Sign in again to get a new code.');
            }
            $request->session()->put(SendLoginCode::SESSION_KEY, $challenge);

            return back()->withErrors(['code' => "That code is not right. You have {$triesLeft} ".str('try')->plural($triesLeft).' left.']);
        }

        $request->session()->forget(SendLoginCode::SESSION_KEY);
        Auth::login($user, (bool) $challenge['remember']);
        $request->session()->regenerate();

        if ($user->must_change_password) {
            return to_route('password.change');
        }

        return redirect()->route($user->dashboardRoute());
    }

    public function resend(Request $request): RedirectResponse
    {
        return $this->sendAgain($request);
    }

    public function cancel(Request $request): RedirectResponse
    {
        return $this->restart($request);
    }

    private function sendAgain(Request $request): RedirectResponse
    {
        [$challenge, $user] = $this->challenge($request);
        if ($user === null) {
            return $this->restart($request);
        }
        $waitSeconds = $this->secondsUntilResend($challenge);
        if ($waitSeconds > 0) {
            return back()->withErrors(['code' => "Wait {$waitSeconds} seconds before asking for a new code."]);
        }

        try {
            $this->sendLoginCode->handle($request->session(), $user, (bool) $challenge['remember']);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['code' => 'We could not send a new code right now. Please try again in a moment.']);
        }

        return to_route('login.verify')->with('status', 'A new code was sent to '.SendLoginCode::maskedDestination($user).'.');
    }

    /**
     * The pending challenge and its user, or [null, null] when there is none
     * or the account can no longer sign in.
     *
     * @return array{0: array<string, mixed>|null, 1: User|null}
     */
    private function challenge(Request $request): array
    {
        $challenge = $request->session()->get(SendLoginCode::SESSION_KEY);
        if (! is_array($challenge) || ($challenge['channel'] ?? 'mail') !== 'mail') {
            return [null, null];
        }
        $user = User::query()->find($challenge['user_id']);
        if ($user === null || ! $user->is_active || $user->dashboardRoute() === null) {
            return [null, null];
        }

        return [$challenge, $user];
    }

    /**
     * @param  array<string, mixed>  $challenge
     */
    private function secondsUntilResend(array $challenge): int
    {
        return max(0, $challenge['sent_at'] + (int) config('auth.two_factor.resend_after_seconds') - now()->getTimestamp());
    }

    private function restart(Request $request, ?string $message = null): RedirectResponse
    {
        $request->session()->forget(SendLoginCode::SESSION_KEY);
        $redirect = to_route('login');

        return $message ? $redirect->withErrors(['identifier' => $message]) : $redirect;
    }
}
