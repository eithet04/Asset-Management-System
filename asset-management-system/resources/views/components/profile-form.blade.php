{{-- Contact and password forms for roles allowed to update their own account. --}}
@props([
    'user',
    'profileAction',
    'passwordAction',
])

<div class="account-layout account-layout-edit">
    <section class="ui-card account-panel" aria-labelledby="account-contact-title">
        <header class="account-panel-head"><span class="account-panel-icon"><x-icon name="edit" /></span><div><h3 id="account-contact-title">Contact details</h3><p>Keep your name and contact information up to date.</p></div></header>
        <form class="account-form-body" method="POST" action="{{ $profileAction }}">
            @csrf
            @method('PUT')
            <div class="ui-form-grid">
                <x-form.field name="name" label="Full name" :value="$user->name" autocomplete="name" required maxlength="255" />
                <x-form.field name="email" label="Email address" type="email" :value="$user->email" autocomplete="email" required maxlength="255" />
                <x-form.field name="phone" label="Phone number" type="tel" :value="$user->phone" autocomplete="tel" placeholder="+959..." hint="Use a Myanmar mobile number." />
            </div>
            <div class="ui-form-actions"><button class="ui-btn ui-btn-primary" type="submit">Save profile</button></div>
        </form>
    </section>
    <section class="ui-card account-panel account-security" aria-labelledby="account-security-title">
        <header class="account-panel-head"><span class="account-panel-icon"><x-icon name="warranties" /></span><div><h3 id="account-security-title">Password & security</h3><p>Choose a new password for your account.</p></div></header>
        <form class="account-form-body" method="POST" action="{{ $passwordAction }}">
            @csrf
            @method('PUT')
            <div class="ui-form-grid">
                <x-form.field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
                <x-form.field name="password" label="New password" type="password" autocomplete="new-password" required />
                <x-form.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
            </div>
            <div class="ui-form-actions"><button class="ui-btn ui-btn-secondary" type="submit">Update password</button></div>
        </form>
    </section>
</div>
