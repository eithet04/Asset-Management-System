<x-layouts.app title="Dashboard" :section="$department->name.' department'" content-class="manager-dashboard">
            <div class="page-content manager-page">
                <section class="page-heading"><div><p class="eyebrow">DEPARTMENT WORKSPACE</p><h1>{{ $department->name }}</h1><p class="page-subtitle">Department assets, employee allocations, and requests in one place.</p></div></section>
                @include('components.flash-messages')
                <section class="stats-grid manager-stats" aria-label="Department asset summary">
                    <article class="manager-stat manager-stat-blue"><p class="stat-label">Total Department Assets</p><strong class="stat-value">{{ $assets->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Available Assets</p><strong class="stat-value">{{ $assets->where('status', 'available')->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Assigned Assets</p><strong class="stat-value">{{ $assets->where('status', 'assigned')->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Under Maintenance</p><strong class="stat-value">{{ $assets->where('status', 'under_maintenance')->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Damaged Assets</p><strong class="stat-value">{{ $assets->where('status', 'damaged')->count() }}</strong></article>
                    <a class="manager-stat" href="{{ route('operations.requests') }}"><p class="stat-label">Pending Asset Requests</p><strong class="stat-value">{{ $pendingRequestCount }}</strong></a>
                </section>

                <section class="management-section department-dashboard-section">
                    <div class="management-section-heading"><div><h2>Department Assets</h2><p>Assets assigned to this department and assets returned to its pool.</p></div><a class="button button-secondary" href="{{ route('operations.status') }}">View department assets</a></div>
                    <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Asset Code</th><th>Asset Name</th><th>Category</th><th>Current Holder</th><th>Location</th><th>Condition</th><th>Status</th></tr></thead><tbody>
                        @forelse ($assets->take(8) as $asset)
                            <tr><td>{{ $asset->asset_code }}</td><td>{{ $asset->name }}</td><td>{{ $asset->category?->name ?? '—' }}</td><td>{{ $asset->currentEmployee ? trim($asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name) : 'Available' }}</td><td>{{ $asset->location?->name ?? '—' }}</td><td>{{ ucfirst($asset->condition) }}</td><td>{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</td></tr>
                        @empty
                            <tr><td colspan="7">No assets are currently recorded for this department.</td></tr>
                        @endforelse
                    </tbody></table></div>
                </section>

                <section class="management-section department-dashboard-section">
                    <div class="management-section-heading"><div><h2>Recent Asset Requests</h2><p>{{ $pendingRequestCount }} pending request(s) from your department.</p></div><a class="button button-secondary" href="{{ route('operations.requests') }}">Review requests</a></div>
                    <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Employee</th><th>Requested Item and Reason</th><th>Status</th><th>Review Details</th></tr></thead><tbody>
                        @forelse ($recentRequests as $assetRequest)
                            <tr><td>{{ $assetRequest->requester?->name }}<br><span class="management-note">{{ $assetRequest->requester?->email }}</span></td><td>{{ $assetRequest->category?->name ?? 'Any category' }}<br>{{ $assetRequest->business_reason }}</td><td>{{ ucfirst($assetRequest->status) }}</td><td>{{ $assetRequest->reviewedBy?->name ?? 'Awaiting review' }}<br>{{ $assetRequest->reviewer_remarks ?? '—' }}</td></tr>
                        @empty
                            <tr><td colspan="4">There are no department requests yet.</td></tr>
                        @endforelse
                    </tbody></table></div>
                </section>

                <section class="management-section department-dashboard-section" id="profile">
                    <div class="management-section-heading"><div><h2>My Profile</h2><p>Your account and department details.</p></div></div>
                    <div class="inventory-card employee-profile-card"><div class="employee-profile-identity"><span class="employee-profile-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div class="employee-profile-name"><h3>{{ auth()->user()->name }}</h3><p>Department Manager</p></div></div><div class="employee-profile-details"><div class="employee-profile-detail"><span>Email address</span><strong>{{ auth()->user()->email }}</strong></div><div class="employee-profile-detail"><span>Department</span><strong>{{ $profileEmployee?->department?->name ?? $department->name }}</strong></div></div></div>
                </section>
                <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>Department workspace · {{ $department->name }}</span></footer>
            </div>
</x-layouts.app>
