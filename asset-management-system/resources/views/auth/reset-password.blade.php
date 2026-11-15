<x-layouts.auth title="Choose a new password">
    <h1 class="auth-title">Choose a new password</h1>
    <p class="auth-subtitle">At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol.</p>

    <form class="auth-form" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.field name="email" label="Gmail address" type="email" :value="$email" autocomplete="email" required />
        <x-form.password name="password" label="New password" id="reset-password" autocomplete="new-password" />
        <x-form.password name="password_confirmation" label="Confirm new password" id="reset-password_confirmation" autocomplete="new-password" />
        <button class="ui-btn ui-btn-primary auth-submit" type="submit">Save new password</button>
    </form>

    <p class="auth-switch"><a class="ui-link" href="{{ route('login') }}">Back to sign in</a></p>
</x-layouts.auth>
