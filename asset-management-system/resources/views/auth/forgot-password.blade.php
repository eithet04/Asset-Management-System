<x-layouts.auth title="Forgot password">
    <h1 class="auth-title">Reset your password</h1>
    <p class="auth-subtitle">We'll email a reset link to the Gmail address on your account.</p>

    @if (session('status'))
        <x-alert tone="success" class="auth-notice">{{ session('status') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert tone="danger" class="auth-notice">{{ session('error') }}</x-alert>
    @endif

    <form class="auth-form" method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form.field name="email" label="Gmail address" type="email" autocomplete="email" required autofocus />
        <button class="ui-btn ui-btn-primary auth-submit" type="submit">Send reset link</button>
    </form>

    <p class="auth-switch"><a class="ui-link" href="{{ route('login') }}">Back to sign in</a></p>
</x-layouts.auth>
