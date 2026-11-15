@php
    $user = auth()->user();
    $groups = \App\Support\Navigation::for($user);
@endphp

<aside class="app-sidebar" id="app-sidebar" aria-label="Main navigation">
    <div class="app-sidebar-head">
        <a class="app-brand" href="{{ route('home') }}" aria-label="Axora home">
            <span class="app-brand-mark"><x-icon name="assets" /></span>
            <span class="app-brand-name">Axora</span>
        </a>
        <button class="app-icon-button app-sidebar-close" type="button" data-sidebar-close aria-label="Close menu">
            <x-icon name="close" />
        </button>
    </div>

    <nav class="app-nav" data-app-nav>
        @foreach ($groups as $group)
            <div class="app-nav-group">
                <p class="app-nav-label">{{ $group['label'] }}</p>
                <ul>
                    @foreach ($group['items'] as $item)
                        <li>
                            <a @class(['app-nav-link', 'is-active' => $item['active']]) href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>
                                <x-icon :name="$item['icon']" />
                                <span class="app-nav-text">{{ $item['label'] }}</span>
                                @if ($item['badge'])
                                    <span class="app-nav-badge" aria-label="{{ $item['badge'] }} new">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="app-sidebar-foot">
        <div class="app-user">
            <span class="app-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="app-user-text">
                <strong>{{ $user->name }}</strong>
                <small>{{ $user->role?->name }}</small>
            </span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="app-icon-button app-signout" type="submit" aria-label="Sign out" title="Sign out">
                <x-icon name="logout" />
            </button>
        </form>
    </div>
</aside>
