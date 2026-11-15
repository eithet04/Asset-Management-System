<x-layouts.app title="My profile">
    <div class="ui-page">
        <x-page-header title="My profile" :description="$profileAction ? 'Your contact details and password.' : 'Your account details.'" />

        <x-flash-messages />

        @if ($profileAction)
            <x-profile-form :user="$user" :avatar-url="$avatarUrl" :profile-action="$profileAction" :password-action="$passwordAction" title="Contact details and password" />
        @else
            <x-card title="Account details" description="An administrator manages your account. Ask them if something here is wrong." class="ui-card-narrow" id="my-profile">
                <div class="ui-profile">
                    @if ($avatarUrl)
                        <img class="ui-avatar" src="{{ $avatarUrl }}" alt="Profile photo">
                    @else
                        <span class="ui-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    @endif
                    <div><span class="ui-cell-main">{{ $user->name }}</span><span class="ui-cell-sub">{{ $user->employee?->job_title ?? $user->role?->name }}</span></div>
                    <x-badge status="active">Active account</x-badge>
                </div>
                <dl class="ui-details">
                    <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
                    <div><dt>Phone</dt><dd>{{ $user->phone ?? '—' }}</dd></div>
                    <div><dt>Role</dt><dd>{{ $user->role?->name ?? '—' }}</dd></div>
                    <div><dt>Department</dt><dd>{{ $user->employee?->department?->name ?? 'Not assigned' }}</dd></div>
                </dl>
            </x-card>
        @endif
    </div>
</x-layouts.app>
