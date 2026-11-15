<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2b">
    <title>@yield('title') · Axora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card error-card" aria-labelledby="error-title">
            <p class="eyebrow">ERROR @yield('code')</p>
            <h1 id="error-title">@yield('title')</h1>
            <p class="auth-subtitle">@yield('message')</p>
            <div class="error-actions">
                <a class="button button-primary" href="{{ route('home') }}">Go to my dashboard</a>
                @hasSection('secondary-action')
                    @yield('secondary-action')
                @else
                    <a class="button button-secondary" href="javascript:history.back()">Go back</a>
                @endif
            </div>
        </section>
    </main>
</body>
</html>
