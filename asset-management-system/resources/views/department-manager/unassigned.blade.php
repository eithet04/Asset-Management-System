<x-layouts.auth title="No department assigned" class="auth-card-wide" aria-labelledby="assignment-required-title">
    <div class="auth-card-icon"><x-icon name="departments" /></div>
    <h1 class="auth-title" id="assignment-required-title">No department assigned yet</h1>
    <p class="auth-subtitle">Your account has the Department Manager role, but it isn't linked to a department, so there's nothing to show here yet.</p>

    <x-alert tone="info" class="auth-notice">
        Ask an administrator to open <strong>User roles</strong>, click <strong>Edit</strong> on your account, choose your department and save. This page then turns into your department dashboard.
    </x-alert>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="ui-btn ui-btn-secondary" type="submit">Sign out</button>
    </form>
</x-layouts.auth>
