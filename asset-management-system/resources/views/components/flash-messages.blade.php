{{-- Success and error messages flashed after a form submission. --}}
@if (session('status'))
    <div class="management-alert" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="management-alert management-alert-error" role="alert">{{ session('error') }}</div>
@endif
