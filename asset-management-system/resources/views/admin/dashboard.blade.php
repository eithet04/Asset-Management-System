<x-layouts.app title="Asset overview" section="Workspace" content-class="admin-dashboard">
            <div class="page-content">
                @if (session('error'))
                    <div class="management-alert management-alert-error" role="alert">{{ session('error') }}</div>
                @endif
                <section class="page-heading">
                    <div>
                        <p class="eyebrow">OVERVIEW</p>
                        @php
                            $hour = now()->hour;
                        @endphp
                        <h1>Good {{ $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h1>
                        <p class="page-subtitle">Here’s what’s happening with your assets today.</p>
                    </div>
                </section>

                <section class="stats-grid" aria-label="Asset summary">
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-icon icon-blue"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2.5" stroke="currentColor" stroke-width="1.7"/><path d="M8 8h8v8H8zM9 2v4m6-4v4M9 18v4m6-4v4M2 9h4m-4 6h4m12-6h4m-4 6h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="stat-trend trend-blue">All assets</span></div>
                        <p class="stat-label">Total Assets</p><div class="stat-value">{{ number_format($totalAssets) }}</div><p class="stat-foot"><span class="stat-foot-muted">Registered in the system</span></p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-icon icon-green"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 12.5 4.3 4.3L19.5 6.7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/></svg></span><span class="stat-trend trend-green">Ready</span></div>
                        <p class="stat-label">Available Assets</p><div class="stat-value">{{ number_format($availableAssets) }}</div><p class="stat-foot"><span class="stat-foot-muted">Ready for assignment</span></p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-icon icon-blue"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8" r="3.2" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20M16 5.2a3.2 3.2 0 0 1 0 6.2m1.3 3.7a5.3 5.3 0 0 1 3.2 4.9V20" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="stat-trend trend-blue">In use</span></div>
                        <p class="stat-label">Assigned Assets</p><div class="stat-value">{{ number_format($assignedAssets) }}</div><p class="stat-foot"><span class="stat-foot-muted">Assigned to employees or departments</span></p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-icon icon-amber"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 8v4l2.5 2.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/></svg></span><span class="stat-trend trend-amber">In repair</span></div>
                        <p class="stat-label">Under Maintenance</p><div class="stat-value">{{ number_format($maintenanceAssets) }}</div><p class="stat-foot"><span class="stat-foot-muted">Currently being repaired or maintained</span></p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-icon icon-red"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 8v4m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="stat-trend trend-amber">Needs attention</span></div>
                        <p class="stat-label">Damaged Assets</p><div class="stat-value">{{ number_format($damagedAssets) }}</div><p class="stat-foot"><span class="stat-foot-muted">Marked as damaged</span></p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-icon icon-red"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5.5 7l1 13h11l1-13M9 7V4h6v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="stat-trend trend-neutral">Inactive</span></div>
                        <p class="stat-label">Disposed Assets</p><div class="stat-value">{{ number_format($disposedAssets) }}</div><p class="stat-foot"><span class="stat-foot-muted">Marked as disposed</span></p>
                    </article>
                </section>

                <section class="inventory-section activity-section" aria-labelledby="activity-heading">
                    <div class="section-heading">
                        <div><h2 id="activity-heading">Recent Activities</h2><p>Latest registrations, assignments, returns, transfers and status changes.</p></div>
                        <a class="text-link" href="{{ route('operations.history') }}">View activity history <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="inventory-card activity-card">
                        @forelse ($recentActivities as $activity)
                            <article class="activity-row">
                                <span class="activity-marker" aria-hidden="true"></span>
                                <div class="activity-copy">
                                    <p>{{ $activity->description ?: str($activity->action_type)->replace('_', ' ')->title() }}</p>
                                    <span>{{ $activity->asset?->asset_code ?? 'Asset activity' }} · {{ $activity->user?->name ?? 'System' }}</span>
                                </div>
                                <time datetime="{{ $activity->occurred_at?->toIso8601String() }}">{{ $activity->occurred_at?->diffForHumans() ?? 'Unknown time' }}</time>
                            </article>
                        @empty
                            <p class="activity-empty">No recent activities yet.</p>
                        @endforelse
                    </div>
                </section>

                <section class="inventory-section" id="assets">
                    <div class="section-heading">
                        <div><h2>Asset register</h2><p>Register, search, edit, import and export assets on the shared asset register page.</p></div>
                        <a class="button button-primary" href="{{ route('operations.assets') }}">Open asset register</a>
                    </div>
                </section>
                <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>Asset control made simple.</span></footer>
            </div>

    @if (session('status'))
        <div class="toast is-visible" id="toast" role="status" aria-live="polite">{{ session('status') }}</div>
    @else
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    @endif
</x-layouts.app>
