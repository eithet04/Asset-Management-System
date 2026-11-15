<x-page-header :title="$pageTitle" :description="$descriptions['settings']" />

<x-flash-messages />

<x-card title="Company details">
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="ui-form-grid">
            <x-form.field name="company_name" label="Company name" :value="$settings->company_name" required maxlength="255" />
            <x-form.field name="contact_email" label="Contact email" type="email" :value="$settings->contact_email" maxlength="255" hint="Shown on the sign-in page as the support contact." />
            <x-form.field name="phone" label="Phone" :value="$settings->phone" maxlength="50" />
            <x-form.field name="timezone" label="Timezone" :value="$settings->timezone" required list="timezones" placeholder="e.g. Asia/Yangon" />
            <x-form.field name="currency" label="Currency code" :value="$settings->currency" required minlength="3" maxlength="3" pattern="[A-Za-z]{3}" placeholder="USD" />
        </div>
        <datalist id="timezones">@foreach (timezone_identifiers_list() as $timezone)<option value="{{ $timezone }}">@endforeach</datalist>
        <div class="ui-form-actions">
            <button class="ui-btn ui-btn-primary" type="submit">Save settings</button>
        </div>
    </form>
</x-card>
