{{--
    The shell for pages shown outside the signed-in app: sign in, password reset,
    error pages and the "no department assigned" page. Same tokens as the app,
    so light and dark mode match it.

    <x-layouts.auth title="Sign in">...card content...</x-layouts.auth>
--}}
@props([
    'title',
    'supportEmail' => null,
])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f1726">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $title }} · Axora</title>
    <script>try { if (localStorage.getItem('axora-theme') === 'dark') { document.documentElement.dataset.theme = 'dark'; } } catch (error) {}</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <header class="auth-top">
        <a class="auth-brand" href="{{ route('login') }}" aria-label="Axora sign in">
            <x-logo />
            <span class="auth-brand-name">Axora</span>
        </a>
        <div class="auth-top-actions">
            @if ($supportEmail)
                <span class="auth-help">Need help? <a class="ui-link" href="mailto:{{ $supportEmail }}">Contact support</a></span>
            @endif
            <button class="app-icon-button" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                <x-icon name="moon" data-theme-icon="moon" />
                <x-icon name="sun" data-theme-icon="sun" />
            </button>
        </div>
    </header>

    <main class="auth-main" id="main-content">
        <section {{ $attributes->merge(['class' => 'auth-card']) }}>
            {{ $slot }}
        </section>
    </main>

    <footer class="auth-foot">Axora · Asset management</footer>
</body>
</html>
