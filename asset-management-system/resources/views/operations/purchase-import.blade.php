<x-layouts.app title="Import purchase CSV" section="Purchasing">
    <x-page-header title="Import purchase records" description="Upload a CSV, review row validation, and confirm the valid purchase records." >
        <x-slot:actions>
            <a class="ui-btn ui-btn-secondary" href="{{ route('operations.purchases') }}">Back to purchases</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash-messages />

    @if ($result)
        <section class="ui-card" aria-labelledby="import-result-title">
            <div class="ui-card-body">
                <h2 id="import-result-title">Import complete</h2>
                <p>{{ number_format($result['total']) }} CSV rows were reviewed.</p>
                <div class="ui-stat-grid" aria-label="Import results">
                    <x-stat-card label="Imported" :value="$result['imported']" />
                    <x-stat-card label="Failed" :value="$result['failed']" />
                    <x-stat-card label="Duplicates skipped" :value="$result['duplicates']" />
                </div>
                @if ($result['failed_path'])
                    <p class="ui-page-actions" style="margin-top: 18px">
                        <a class="ui-btn ui-btn-secondary" href="{{ route('operations.purchases.import.failed', ['token' => $token]) }}">Download failed and duplicate rows</a>
                    </p>
                @endif
                <p>Imported purchases are now listed in Purchases and remain available for asset registration.</p>
            </div>
        </section>
    @elseif ($preview)
        @php
            $validCount = count(array_filter($preview['rows'], fn (array $row): bool => $row['errors'] === [] && ! $row['duplicate']));
            $failedCount = count(array_filter($preview['rows'], fn (array $row): bool => $row['errors'] !== []));
            $duplicateCount = count(array_filter($preview['rows'], fn (array $row): bool => $row['duplicate']));
        @endphp

        <section class="ui-card" aria-labelledby="preview-title">
            <div class="ui-card-body">
                <div class="ui-page-header">
                    <div>
                        <h2 class="ui-page-title" id="preview-title">Review CSV rows</h2>
                        <p class="ui-page-description">{{ count($preview['rows']) }} rows found. Only valid, non-duplicate rows will be imported.</p>
                    </div>
                    <div class="ui-page-actions">
                        <x-stat-card label="Ready to import" :value="$validCount" />
                        <x-stat-card label="Rows with errors" :value="$failedCount" />
                        <x-stat-card label="Duplicates" :value="$duplicateCount" />
                    </div>
                </div>

                @if ($preview['fileErrors'])
                    <x-alert tone="danger">
                        <strong>This file needs to be corrected before importing:</strong>
                        <ul>@foreach ($preview['fileErrors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </x-alert>
                @endif

                <x-alert tone="info">These columns match the Record a purchase form. Category must match an active category by name; Brand, Model, Purchase Order Reference, Warranty Expiry, and Description are saved to their matching purchase fields.</x-alert>

                <x-table caption="CSV preview">
                    <thead><tr><th>Row</th><th>Received</th><th>Item</th><th>Category</th><th>Brand / model</th><th>Supplier</th><th class="ui-col-num">Qty</th><th class="ui-col-num">Unit cost</th><th>Review</th></tr></thead>
                    <tbody>
                        @forelse (array_slice($preview['rows'], 0, 100) as $row)
                            <tr>
                                <td>{{ $row['number'] }}</td>
                                <td>{{ $row['data']['received_at'] ?? ($row['values'][8] ?? '—') }}</td>
                                <td>{{ $row['data']['item_name'] ?? ($row['values'][0] ?? '—') }}</td>
                                <td>{{ $row['values'][1] ?? '—' }}</td>
                                <td>{{ collect([$row['values'][2] ?? null, $row['values'][3] ?? null])->filter()->implode(' / ') ?: '—' }}</td>
                                <td>{{ $row['data']['supplier'] ?? ($row['values'][6] ?? '—') }}</td>
                                <td class="ui-col-num">{{ $row['data']['quantity'] ?? ($row['values'][4] ?? '—') }}</td>
                                <td class="ui-col-num">{{ $row['data']['purchase_cost'] ?? ($row['values'][5] ?? '—') }}</td>
                                <td>
                                    @if ($row['duplicate'])
                                        <x-badge tone="warning">Duplicate; will skip</x-badge>
                                    @elseif ($row['errors'])
                                        <x-badge tone="danger">Needs correction</x-badge>
                                        <ul class="purchase-import-errors">@foreach ($row['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                                    @else
                                        <x-badge tone="success">Ready</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                    <x-table.empty colspan="9" title="No purchase rows were found." />
                        @endforelse
                    </tbody>
                </x-table>
                @if (count($preview['rows']) > 100)
                    <p class="ui-muted">Showing the first 100 rows. All {{ count($preview['rows']) }} rows will be checked when imported.</p>
                @endif

                <div class="ui-page-actions" style="margin-top: 20px">
                    <a class="ui-btn ui-btn-secondary" href="{{ route('operations.purchases.import') }}">Choose another file</a>
                    @if ($validCount > 0 && $preview['fileErrors'] === [])
                        <form method="POST" action="{{ route('operations.purchases.import.confirm') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <button class="ui-btn ui-btn-primary" type="submit">Import {{ $validCount }} valid {{ \Illuminate\Support\Str::plural('purchase', $validCount) }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </section>
    @else
        <section class="ui-card" aria-labelledby="upload-title">
            <div class="ui-card-body">
                <h2 id="upload-title">Upload a CSV file</h2>
                <p>Use one row per purchase record. The maximum file size is 10 MB, with up to 5,000 purchase rows.</p>
                <p><a class="ui-link" href="{{ route('operations.purchases.import.template') }}">Download sample CSV template</a></p>
                <form method="POST" action="{{ route('operations.purchases.import.preview') }}" enctype="multipart/form-data">
                    @csrf
                    <x-form.field scope="purchase-csv-import" name="csv_file" label="CSV file" type="file" accept=".csv,text/csv" required :wide="true" />
                    <p class="ui-hint">Use the sample template, which follows the Record a purchase form column order. Received Date and Warranty Expiry use YYYY-MM-DD. Category must match an active category by name.</p>
                    <div class="ui-page-actions" style="margin-top: 18px">
                        <button class="ui-btn ui-btn-primary" type="submit">Preview CSV</button>
                        <a class="ui-btn ui-btn-secondary" href="{{ route('operations.purchases') }}">Cancel</a>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <style>
        .purchase-import-errors { margin: 6px 0 0; padding-left: 17px; color: #a23b48; font-size: 12px; }
        .purchase-import-errors li + li { margin-top: 3px; }
        @media (max-width: 700px) { .purchase-import-errors { min-width: 220px; } }
    </style>
</x-layouts.app>
