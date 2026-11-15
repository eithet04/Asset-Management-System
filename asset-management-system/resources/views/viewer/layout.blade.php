<x-layouts.app :title="$__env->yieldContent('breadcrumb', 'Dashboard')" section="Asset insights" content-class="general-user-dashboard viewer-dashboard">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/general-user.css') }}">
        <link rel="stylesheet" href="{{ asset('css/viewer-dashboard.css') }}">
    </x-slot:head>

        <div class="page-content general-user-page viewer-page">
            @include('components.flash-messages')
            @if ($errors->any())<div class="management-alert management-alert-error" role="alert"><strong>Please review the form:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
            <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>Company asset information · Read-only access</span></footer>
        </div>
<script>
    document.querySelectorAll('[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-loading-button]');
            if (!button) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.querySelector('[data-button-label]').textContent = 'Loading…';
        });
    });
</script>
</x-layouts.app>
