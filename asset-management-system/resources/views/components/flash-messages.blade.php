{{-- Success and error messages flashed after a form submission, plus the validation summary. --}}
@props([
    'errorBag' => 'default',
])

@if (session('status'))
    <x-alert tone="success">{{ session('status') }}</x-alert>
@endif
@if (session('error'))
    <x-alert tone="danger">{{ session('error') }}</x-alert>
@endif
@if ($errors->getBag($errorBag)->any())
    <x-alert tone="danger">
        <strong>Please correct the following:</strong>
        <ul>@foreach ($errors->getBag($errorBag)->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </x-alert>
@endif
