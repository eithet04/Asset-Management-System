@php
    $isEmployee = $role === 'employee';
    $canDelete = $isEmployee || in_array($role, ['admin', 'manager', 'asset_controller'], true);
@endphp

<x-page-header title="Your notifications" :description="$unreadNotificationCount.' unread. '.$descriptions['notifications']">
    @if ($unreadNotificationCount > 0)
        <x-slot:actions>
            <form method="POST" action="{{ $isEmployee ? route('employee.notifications.read-all') : route('operations.notifications.read-all') }}">
                @csrf
                <button class="ui-btn ui-btn-secondary" type="submit">Mark all read</button>
            </form>
        </x-slot:actions>
    @endif
</x-page-header>

<x-flash-messages />

<x-table caption="Notifications">
    <thead><tr><th>Notification</th><th>Date</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($notifications as $notification)
            <tr>
                <td><span class="ui-cell-main">{{ $notification->data['title'] ?? 'Asset update' }}</span><span class="ui-cell-sub">{{ $notification->data['message'] ?? '' }}</span></td>
                <td>{{ $notification->created_at?->format('M j, Y H:i') }}</td>
                <td>@if ($notification->read_at)<x-badge tone="neutral">Read</x-badge>@else<x-badge tone="primary">Unread</x-badge>@endif</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        @if (! empty($notification->data['url']))<a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ $notification->data['url'] }}">Open</a>@endif
                        @if (! $notification->read_at)
                            <form method="POST" action="{{ $isEmployee ? route('employee.notifications.read', $notification->id) : route('operations.notifications.read', $notification->id) }}">
                                @csrf
                                <button class="ui-btn ui-btn-secondary ui-btn-sm" type="submit">Mark read</button>
                            </form>
                        @endif
                        @if ($canDelete)
                            <x-delete-button :action="$isEmployee ? route('employee.notifications.destroy', $notification->id) : route('operations.records.destroy', ['type' => 'notification', 'record' => $notification->id])" confirm="Permanently delete this notification?" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="4" title="You have no notifications." icon="notifications" />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $notifications->links() }}</x-slot:footer>
</x-table>
