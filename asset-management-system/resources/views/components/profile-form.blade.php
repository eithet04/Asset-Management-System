{{--
    "My profile" card: photo, name, email, phone, plus a change-password form.
    Used by roles that can edit their own profile (IT Technician, Viewer, Asset Controller).
--}}
@props([
    'user',
    'avatarUrl' => null,
    'profileAction',
    'passwordAction',
    'title' => 'My profile',
])

<x-card :title="$title" description="Update your own contact details. Your role and permissions are managed by an administrator." id="my-profile">
    <form method="POST" action="{{ $profileAction }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="ui-profile">
            @if ($avatarUrl)
                <img class="ui-avatar" src="{{ $avatarUrl }}" alt="Current profile photo">
            @else
                <span class="ui-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            @endif
            <div><span class="ui-cell-main">{{ $user->name }}</span><span class="ui-cell-sub">{{ $user->role?->name }} · role set by an administrator</span></div>
        </div>
        <div class="ui-form-grid">
            <x-form.field name="name" label="Full name" :value="$user->name" autocomplete="name" required maxlength="255" />
            <x-form.field name="email" label="Email address" type="email" :value="$user->email" autocomplete="email" required maxlength="255" />
            <x-form.field name="phone" label="Phone number" type="tel" :value="$user->phone" autocomplete="tel" placeholder="+959..." hint="Use a Myanmar mobile number." />
            <x-form.field name="profile_photo" label="Profile photo" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, up to 2 MB." />
        </div>
        <div class="ui-form-actions"><button class="ui-btn ui-btn-primary" type="submit">Save profile</button></div>
    </form>

    <h3 class="ui-section-title">Change password</h3>
    <form method="POST" action="{{ $passwordAction }}">
        @csrf
        @method('PUT')
        <div class="ui-form-grid">
            <x-form.field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
            <x-form.field name="password" label="New password" type="password" autocomplete="new-password" required />
            <x-form.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        </div>
        <div class="ui-form-actions"><button class="ui-btn ui-btn-secondary" type="submit">Update password</button></div>
    </form>
</x-card>
