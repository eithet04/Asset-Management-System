{{-- Horizontal bars: how many assets are in each status. $counts is a collection keyed by status. --}}
@props([
    'counts',
    'label' => 'Assets by status',
])

@php
    $total = $counts->sum();
    $statuses = ['available' => 'Available', 'assigned' => 'Assigned', 'under_maintenance' => 'Under maintenance', 'damaged' => 'Damaged', 'disposed' => 'Disposed'];
@endphp

@if ($total > 0)
    <ul class="ui-meter-list" aria-label="{{ $label }}">
        @foreach ($statuses as $status => $statusLabel)
            @php
                $count = (int) $counts->get($status, 0);
                $percentage = round($count / $total * 100, 1);
            @endphp
            <li class="ui-meter-row ui-status-{{ $status }}">
                <span>{{ $statusLabel }}</span>
                <span class="ui-meter-track" role="meter" aria-label="{{ $statusLabel }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}"><span class="ui-meter-bar" style="width: {{ $percentage }}%"></span></span>
                <span class="ui-meter-value"><strong>{{ number_format($count) }}</strong><small>{{ number_format($percentage, 1) }}%</small></span>
            </li>
        @endforeach
    </ul>
@else
    <x-empty-state title="No asset data to chart yet." message="Status totals appear here when assets are added." icon="reports" />
@endif
