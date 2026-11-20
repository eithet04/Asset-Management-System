<x-layouts.auth title="Change your password">
    <h1 class="auth-title">Change your password</h1>
    <p class="auth-subtitle">For your security, choose a new password before continuing to your account.</p>
    <x-flash-messages />

    <form class="auth-form" method="POST" action="{{ route('password.change.update') }}">
        @csrf
        <x-form.password name="current_password" label="Current Password" id="current-password" autocomplete="current-password" />
        <x-form.password name="new_password" label="New Password" id="new-password" autocomplete="new-password" />
        <x-form.password name="new_password_confirmation" label="Confirm New Password" id="new-password-confirmation" autocomplete="new-password" />
        <p class="ui-note">Use at least 8 characters. Your new password must differ from your current password.</p>
        <button class="ui-btn ui-btn-primary auth-submit" type="submit">Change password</button>
    </form>
</x-layouts.auth>
