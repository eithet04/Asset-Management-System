{{-- The single row shown when a table has no records. --}}
@props([
    'colspan',
    'title',
    'message' => null,
    'icon' => 'inbox',
])

<tr>
    <td class="ui-cell-empty" colspan="{{ $colspan }}">
        <x-empty-state :title="$title" :message="$message" :icon="$icon">{{ $slot }}</x-empty-state>
    </td>
</tr>
