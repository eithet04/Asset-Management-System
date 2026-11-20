<x-layouts.auth title="Sign in" :support-email="$supportEmail ?? null">
    <h1 class="auth-title">Sign in to Axora</h1>
    <p class="auth-subtitle">Use your Gmail address or employee code.</p>

    <form class="auth-form" method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-form.field name="identifier" label="Gmail address or employee code" autocomplete="username" placeholder="you@gmail.com or EMP-0001" required autofocus />
        <x-form.password name="password" label="Password" id="login-password" autocomplete="current-password" placeholder="Enter your password" />

        <div class="auth-row">
            <label class="auth-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Remember me</label>
            <a class="ui-link" href="{{ route('password.request') }}">Forgot password?</a>
        </div>

        <button class="ui-btn ui-btn-primary auth-submit" type="submit">Sign in</button>
    </form>

    @if (session('status'))
        <x-alert tone="success" class="auth-message">{{ session('status') }}</x-alert>
    @endif
</x-layouts.auth>
