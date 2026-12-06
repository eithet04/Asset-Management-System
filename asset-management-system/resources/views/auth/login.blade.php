<x-layouts.auth title="Sign in">
    <x-slot:intro>
        <h2 class="auth-intro-title" data-headline-spotlight>Your asset workspace</h2>
        @unless (request()->boolean('effects'))
            <div class="auth-hologram" aria-hidden="true">
                <img src="{{ asset('sign-in-studio.webp') }}" alt="" width="900" height="600" decoding="async">
                <span class="auth-particles">
                    @foreach ([[12, 32], [24, 18], [40, 24], [62, 16], [83, 30], [92, 48], [78, 76], [58, 85], [34, 79], [15, 65], [48, 52], [69, 59], [8, 48], [18, 22], [32, 14], [51, 18], [74, 22], [89, 37], [95, 64], [86, 83], [68, 89], [44, 88], [23, 84], [7, 75], [27, 42], [56, 36], [73, 44], [38, 61], [54, 71], [88, 60], [20, 54], [64, 73], [36, 34], [80, 53]] as $index => [$left, $top])
                        <i style="--particle-x: {{ $left }}%; --particle-y: {{ $top }}%; --particle-delay: {{ -$index * 0.7 }}s; --particle-duration: {{ 4 + $index % 4 }}s;"></i>
                    @endforeach
                </span>
            </div>
        @else
        <div class="auth-intro-icons" role="group" aria-label="Asset illustrations" data-auth-icon-lights data-effect="glass">
            <button type="button" class="auth-intro-icon" aria-label="Press laptop tile">
                <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
                    <rect x="6" y="6" width="20" height="15" rx="2" pathLength="1" />
                    <path d="M3 25h26" pathLength="1" />
                </svg>
            </button>
            <button type="button" class="auth-intro-icon" aria-label="Press barcode tag tile">
                <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
                    <path d="M4 13v13a2 2 0 0 0 2 2h13l9-9V6a2 2 0 0 0-2-2H13z" pathLength="1" />
                    <path d="M10 15v7m4-8v8m4-7v7m4-9v5" pathLength="1" />
                    <circle cx="23" cy="9" r="1" pathLength="1" />
                </svg>
            </button>
            <button type="button" class="auth-intro-icon" aria-label="Press barcode scanner tile">
                <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
                    <rect x="4" y="6" width="24" height="12" rx="3" pathLength="1" />
                    <path d="M8 11h16m-12 7v8a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2v-8" pathLength="1" />
                </svg>
            </button>
        </div>
        @endunless
        <p>Find equipment, check who has it, and see what’s ready to use.</p>
        @if (request()->boolean('effects'))
            <div class="auth-effect-preview" role="group" aria-label="Preview icon effects" data-auth-effect-preview>
                <span>Dev mode</span>
                @foreach (['glass' => 'Glass lift', 'ripple' => 'Ink ripple', 'outline' => 'Icon draw', 'spotlight' => 'Spotlight', 'scanner' => 'Scanner', 'flip' => '3D flip', 'magnet' => 'Magnet', 'glitch' => 'Glitch', 'orbit' => 'Orbit'] as $effect => $label)
                    <button type="button" class="ui-btn ui-btn-secondary ui-btn-sm" data-effect-choice="{{ $effect }}" aria-pressed="{{ $effect === 'glass' ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
        @endif
    </x-slot:intro>

    <h1 class="auth-title">Welcome to Axora</h1>

    <form class="auth-form" method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-form.field name="identifier" label="Gmail address or employee code" autocomplete="username" placeholder="you@gmail.com or EMP-0001" required autofocus />
        <x-form.password name="password" label="Password" id="login-password" autocomplete="current-password" placeholder="Enter your password" />

        <div class="auth-row">
            <label class="auth-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Remember me</label>
            <a class="ui-link" href="{{ route('password.request') }}">Forgot password?</a>
        </div>

        <button class="ui-btn ui-btn-primary auth-submit" type="submit">Sign in</button>
    </form>

    @if (session('status'))
        <x-alert tone="success" class="auth-message">{{ session('status') }}</x-alert>
    @endif
</x-layouts.auth>
