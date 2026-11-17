{{-- Second sign-in step: the 6-digit code sent by email or SMS (TwoFactorController). --}}
<x-layouts.auth title="Enter your code">
    <h1 class="auth-title">Check your {{ $channel === 'sms' ? 'phone' : 'email' }}</h1>
    <p class="auth-subtitle">
        We sent a 6-digit code to <strong>{{ $destination }}</strong>{{ $channel === 'sms' ? ' by text message' : '' }}.
        Enter it to finish signing in. It expires in {{ config('auth.two_factor.code_lifetime_minutes') }} minutes.
    </p>

    @if (session('status'))
        <x-alert tone="success" class="auth-notice">{{ session('status') }}</x-alert>
    @endif

    <form class="auth-form auth-otp" method="POST" action="{{ route('login.verify.store') }}">
        @csrf
        <x-form.field name="code" label="Sign-in code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" placeholder="000000" required autofocus />
        <button class="ui-btn ui-btn-primary auth-submit" type="submit">Verify and sign in</button>
    </form>

    <div class="auth-otp-actions">
        <form method="POST" action="{{ route('login.verify.resend') }}">
            @csrf
            <button class="ui-btn ui-btn-ghost ui-btn-sm" type="submit" data-resend-in="{{ $resendIn }}" @disabled($resendIn > 0)>
                Send a new code<span data-resend-countdown>{{ $resendIn > 0 ? ' in '.$resendIn.'s' : '' }}</span>
            </button>
        </form>
        @if ($channel === 'sms')
            <form method="POST" action="{{ route('login.verify.email') }}">
                @csrf
                <button class="ui-btn ui-btn-ghost ui-btn-sm" type="submit" data-resend-in="{{ $resendIn }}" @disabled($resendIn > 0)>No text message? Send it to my email</button>
            </form>
        @endif
    </div>

    <form class="auth-switch" method="POST" action="{{ route('login.verify.cancel') }}">
        @csrf
        <button class="ui-link auth-link-button" type="submit">Use a different account</button>
    </form>

    <script>
        // Count down until a new code may be sent, then enable the buttons.
        (() => {
            const buttons = document.querySelectorAll('[data-resend-in]');
            let seconds = Number(buttons[0]?.dataset.resendIn || 0);
            if (seconds <= 0) return;
            const label = document.querySelector('[data-resend-countdown]');
            const timer = setInterval(() => {
                seconds -= 1;
                if (label) label.textContent = seconds > 0 ? ` in ${seconds}s` : '';
                if (seconds <= 0) {
                    buttons.forEach((button) => { button.disabled = false; });
                    clearInterval(timer);
                }
            }, 1000);
        })();
    </script>
</x-layouts.auth>
