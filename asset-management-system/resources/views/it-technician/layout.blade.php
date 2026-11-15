<x-layouts.app :title="$__env->yieldContent('breadcrumb', 'Dashboard')" section="IT operations" content-class="general-user-dashboard it-technician-dashboard">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/general-user.css') }}">
        <link rel="stylesheet" href="{{ asset('css/it-technician-dashboard.css') }}">
    </x-slot:head>

        <div class="page-content general-user-page it-page">
            @include('components.flash-messages')
            @if ($errors->any())
                <div class="management-alert management-alert-error" role="alert">
                    <strong>Please review the form:</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
            <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>IT asset monitoring · Authorized technician access</span></footer>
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
