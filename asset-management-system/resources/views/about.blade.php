<x-layouts.auth title="About" class="about-page">
    <section class="about-hero" aria-labelledby="about-title">
        <div>
            <h1 id="about-title">A clearer view of your company assets.</h1>
            <p>Axora brings equipment, people, and stock records together so your team can see what is available, who holds it, and what needs attention.</p>
            <div class="auth-actions">
                @auth
                    <a class="ui-btn ui-btn-primary" href="{{ route('home') }}">Back to dashboard</a>
                @else
                    <a class="ui-btn ui-btn-primary" href="{{ route('login') }}">Sign in to Axora</a>
                @endauth
                <a class="ui-btn ui-btn-secondary" href="#about-features">Explore the features</a>
            </div>
        </div>
        <div class="about-hero-mark" aria-hidden="true"><x-logo /></div>
    </section>

    @if (file_exists(public_path('images/axora-dashboard.png')))
        <figure class="about-preview">
            <img src="{{ asset('images/axora-dashboard.png') }}" alt="Axora dashboard showing asset totals and recent activity" loading="lazy">
            <figcaption>The Axora workspace</figcaption>
        </figure>
    @endif

    <section id="about-features" aria-labelledby="features-title">
        <h2 id="features-title">Keep everyday asset work connected</h2>
        <div class="about-features">
            @foreach ([
                ['assets', 'Asset register', 'Keep asset codes, serial numbers, locations, and conditions in one searchable register.'],
                ['assignments', 'Assignments and returns', 'Record equipment handovers to employees or locations, and track where it goes when returned.'],
                ['maintenance', 'Maintenance', 'Report problems, follow technical work, and record the condition after repair.'],
                ['categories', 'Consumable inventory', 'Receive supplies, issue quantities, and check stock levels and movement history.'],
                ['reports', 'Reports', 'Review availability, allocations, and movement records to support stock checks and planning.'],
                ['history', 'Asset history', 'Follow the recorded changes and transactions throughout an asset’s working life.'],
            ] as [$icon, $title, $description])
                <article class="about-feature">
                    <span class="about-feature-icon"><x-icon :name="$icon" /></span>
                    <h3>{{ $title }}</h3>
                    <p>{{ $description }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="about-lifecycle" aria-labelledby="lifecycle-title">
        <h2 id="lifecycle-title">Follow an asset through its working life</h2>
        <p>Each handover and condition change adds to the record.</p>
        <ol>
            <li><strong>Register</strong><span>Add the asset and its details.</span></li>
            <li><strong>Assign</strong><span>Record an employee or location as the holder.</span></li>
            <li><strong>Return</strong><span>Record its condition and destination.</span></li>
            <li><strong>Maintain</strong><span>Arrange repair when it needs attention.</span></li>
            <li><strong>Dispose</strong><span>Record the end of its service.</span></li>
        </ol>
        <p class="about-lifecycle-note">Assets can be reassigned and maintained throughout their service. Available actions depend on your account role and the asset’s condition.</p>
    </section>

    <section class="about-support" aria-labelledby="support-title">
        <div>
            <h2 id="support-title">Need a hand?</h2>
            <p>Contact your administrator for account access or help with asset records.</p>
        </div>
        @if ($supportEmail)
            <a class="ui-btn ui-btn-secondary" href="mailto:{{ $supportEmail }}">Contact support</a>
        @endif
    </section>
</x-layouts.auth>
