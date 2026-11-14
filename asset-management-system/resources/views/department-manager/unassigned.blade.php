<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2b">
    <title>Department assignment required · Axora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card" aria-labelledby="assignment-required-title">
            <p class="eyebrow">DEPARTMENT WORKSPACE</p>
            <h1 id="assignment-required-title">Department assignment required</h1>
            <p class="auth-subtitle">Your account has the Department Manager role, but no department is assigned yet.</p>
            <div class="management-alert" role="status">
                Ask an administrator to open <strong>Admin → User Roles</strong>, choose your department on your account row, and click <strong>Update</strong>. You’ll be able to access this workspace after that change is saved.
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button-secondary" type="submit">Sign out</button>
            </form>
        </section>
    </main>
</body>
</html>
