<x-layouts.app title="My profile">
    <div class="ui-page account-page">
        <x-page-header title="My profile" :description="$profileAction ? 'Manage your contact details and password.' : 'Your account details at a glance.'" />
        <x-flash-messages />

        <section class="account-hero" id="my-profile" aria-label="Account overview">
            <div class="account-identity">
                <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div>
                    <span class="account-eyebrow">Account profile</span>
                    <h2>{{ $user->name }}</h2>
                    <p>{{ $user->employee?->job_title ?: ($user->role?->name ?? 'User') }}</p>
                </div>
            </div>
            <x-badge :status="$user->is_active ? 'active' : 'inactive'">{{ $user->is_active ? 'Active account' : 'Inactive account' }}</x-badge>
        </section>

        @if ($profileAction)
            <x-profile-form :user="$user" :profile-action="$profileAction" :password-action="$passwordAction" />
        @else
            <div class="account-layout">
                <section class="ui-card account-panel" aria-labelledby="account-details-title">
                    <header class="account-panel-head"><span class="account-panel-icon"><x-icon name="profile" /></span><div><h3 id="account-details-title">Personal information</h3><p>Your current account details</p></div></header>
                    <dl class="account-details">
                        <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
                        <div><dt>Phone number</dt><dd>{{ $user->phone ?: 'Not added' }}</dd></div>
                        <div><dt>Role</dt><dd>{{ $user->role?->name ?? 'Not assigned' }}</dd></div>
                        <div><dt>Location</dt><dd>{{ $user->employee?->location?->name ?? 'Not assigned' }}</dd></div>
                    </dl>
                </section>
                <aside class="ui-card account-help" aria-labelledby="account-help-title">
                    <span class="account-help-icon"><x-icon name="info" /></span>
                    <h3 id="account-help-title">Need to update a detail?</h3>
                    <p>An administrator manages your account. Ask them if something here is wrong.</p>
                </aside>
            </div>
        @endif
    </div>
    <style>
        .account-page{max-width:1080px;margin-inline:auto}
        .account-page .ui-page-header{margin-bottom:22px}
        .account-hero{position:relative;display:flex;align-items:center;justify-content:space-between;gap:24px;overflow:hidden;padding:30px 32px;border:1px solid color-mix(in srgb,var(--color-primary) 18%,var(--color-border));border-radius:20px;background:linear-gradient(110deg,var(--color-surface) 25%,var(--color-primary-soft));box-shadow:var(--shadow-sm)}
        .account-hero::after{position:absolute;right:-70px;bottom:-125px;width:290px;height:290px;border:1px solid color-mix(in srgb,var(--color-primary) 16%,transparent);border-radius:50%;content:"";pointer-events:none}
        .account-hero>*{position:relative;z-index:1}
        .account-identity{display:flex;align-items:center;gap:19px;min-width:0}
        .account-avatar{display:grid;flex:none;place-items:center;width:68px;height:68px;border:3px solid var(--color-surface);border-radius:21px;color:var(--color-primary-ink);background:var(--color-primary-soft);box-shadow:var(--shadow-sm);font-size:1.65rem;font-weight:750}
        .account-eyebrow{color:var(--color-primary-ink);font-size:.7rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
        .account-identity h2{margin:4px 0 3px;color:var(--color-ink);font-size:1.45rem;line-height:1.2;letter-spacing:-.025em;overflow-wrap:anywhere}
        .account-identity p{margin:0;color:var(--color-muted);font-size:.9rem}
        .account-hero .ui-badge{flex:none;padding:7px 11px;font-size:.78rem}
        .account-layout{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(260px,.9fr);align-items:start;gap:20px;margin-top:20px}
        .account-panel,.account-help{border-radius:18px}
        .account-panel{overflow:hidden}
        .account-panel-head{display:flex;align-items:center;gap:13px;padding:24px 26px;border-bottom:1px solid var(--color-border)}
        .account-panel-icon,.account-help-icon{display:grid;flex:none;place-items:center;width:39px;height:39px;border-radius:12px;color:var(--color-primary-ink);background:var(--color-primary-soft)}
        .account-panel-icon .icon,.account-help-icon .icon{width:19px;height:19px}
        .account-panel-head h3,.account-help h3{margin:0;color:var(--color-ink);font-size:1rem;letter-spacing:-.01em}
        .account-panel-head p{margin:3px 0 0;color:var(--color-muted);font-size:.82rem}
        .account-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0;margin:0;padding:4px 26px 12px}
        .account-details>div{min-width:0;padding:19px 8px 19px 0;border-bottom:1px solid var(--color-border)}
        .account-details>div:nth-last-child(-n+2){border-bottom:0}
        .account-details dt{margin-bottom:7px;color:var(--color-muted);font-size:.78rem;font-weight:600}
        .account-details dd{margin:0;color:var(--color-ink);font-size:.91rem;font-weight:650;overflow-wrap:anywhere}
        .account-help{padding:25px 26px;background:linear-gradient(145deg,var(--color-surface),var(--color-surface-muted))}
        .account-help h3{margin:17px 0 8px}
        .account-help p{margin:0;color:var(--color-muted);font-size:.85rem;line-height:1.55}
        .account-form-body{padding:24px 26px 26px}
        .account-form-body .ui-form-grid{grid-template-columns:minmax(0,1fr)}
        .account-form-body .ui-form-actions{margin-top:22px}
        @media(max-width:850px){.account-layout{grid-template-columns:1fr}.account-help{max-width:none}}
        @media(max-width:600px){.account-hero{align-items:flex-start;flex-direction:column;padding:23px}.account-identity{gap:14px}.account-avatar{width:56px;height:56px;border-radius:17px;font-size:1.35rem}.account-panel-head{padding:20px}.account-details{grid-template-columns:1fr;padding:0 20px 10px}.account-details>div:nth-last-child(2){border-bottom:1px solid var(--color-border)}.account-details>div:last-child{border-bottom:0}.account-form-body{padding:20px}}
    </style>
</x-layouts.app>
