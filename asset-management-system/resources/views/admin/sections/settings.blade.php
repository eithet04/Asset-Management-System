@php
    $currencies = [
        'MMK' => 'MMK · Myanmar kyat',
        'USD' => 'USD · US dollar',
        'EUR' => 'EUR · Euro',
        'GBP' => 'GBP · British pound',
        'SGD' => 'SGD · Singapore dollar',
        'THB' => 'THB · Thai baht',
        'CNY' => 'CNY · Chinese yuan',
        'JPY' => 'JPY · Japanese yen',
        'INR' => 'INR · Indian rupee',
        'AUD' => 'AUD · Australian dollar',
    ];
    if ($settings->currency && ! isset($currencies[strtoupper($settings->currency)])) {
        $currencies = [strtoupper($settings->currency) => strtoupper($settings->currency)] + $currencies;
    }
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['settings']" />

<x-flash-messages />

<x-card title="Company details" description="Your organisation's name and the contact shown to people who need help." class="ui-card-narrow">
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="ui-form-grid ui-form-grid-2">
            <x-form.field name="company_name" label="Company name" :value="$settings->company_name" required maxlength="255" :wide="true" />
            <x-form.field name="contact_email" label="Support email" type="email" :value="$settings->contact_email" maxlength="255" hint="Shown on the sign-in page as the support contact." />
            <x-form.field name="phone" label="Phone" :value="$settings->phone" maxlength="50" />
        </div>

        <h3 class="ui-section-title">Money and time</h3>
        <div class="ui-form-grid ui-form-grid-2">
            <x-form.field name="currency" label="Currency" type="select" :options="$currencies" :value="strtoupper((string) $settings->currency)" required />
            <div class="ui-field">
                <span class="ui-label">Timezone</span>
                <p class="ui-readonly">{{ config('app.timezone') }}</p>
                <p class="ui-hint">Every date and time in Axora uses this timezone. It is set on the server, so ask your IT team to change it.</p>
            </div>
        </div>

        <div class="ui-form-actions">
            <button class="ui-btn ui-btn-primary" type="submit">Save settings</button>
        </div>
    </form>
</x-card>
