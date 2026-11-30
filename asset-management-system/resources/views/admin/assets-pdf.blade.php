<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Asset register</title>
    <style>
        body { color: #172033; font: 12px Arial, sans-serif; margin: 24px; }
        header { align-items: flex-start; display: flex; justify-content: space-between; margin-bottom: 20px; }
        h1 { font-size: 22px; margin: 0 0 6px; }
        p { color: #586174; margin: 3px 0; }
        button { background: #172033; border: 0; border-radius: 5px; color: white; cursor: pointer; padding: 10px 14px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #d8dde6; padding: 7px; text-align: left; vertical-align: top; }
        th { background: #f1f4f8; }
        @media print {
            body { margin: 10mm; }
            .print-action { display: none; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
            @page { size: landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    <header>
        <div>
            <h1>Asset register</h1>
            <p>{{ $assets->count() }} assets · Generated {{ $generatedAt->format('M j, Y H:i') }}</p>
            @if (collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty())
                <p>Filters: {{ collect($filters)->filter(fn ($value) => filled($value))->map(fn ($value, $key) => \Illuminate\Support\Str::headline(str_replace('_id', '', $key)).': '.(in_array($key, ['status', 'condition'], true) ? \Illuminate\Support\Str::headline($value) : $value))->implode(' · ') }}</p>
            @endif
        </div>
        <button class="print-action" type="button" onclick="window.print()">Print / Save as PDF</button>
    </header>
    <table>
        <thead>
            <tr><th>Asset</th><th>Asset code</th><th>Item</th><th>Serial number</th><th>Location</th><th>Purchase date</th><th>Purchase cost</th><th>Warranty expiry</th><th>Condition</th><th>Status</th><th>Brand</th><th>Model</th></tr>
        </thead>
        <tbody>
            @forelse ($assets as $asset)
                <tr>
                    <td>{{ $asset->name }}</td><td>{{ $asset->asset_code }}</td><td>{{ $asset->category?->name ?? '—' }}</td>
                    <td>{{ $asset->serial_number ?? '—' }}</td><td>{{ $asset->location?->name ?? '—' }}</td>
                    <td>{{ $asset->purchase_date?->format('Y-m-d') ?? '—' }}</td><td>{{ $asset->purchase_cost ?? '—' }}</td>
                    <td>{{ $asset->warranty_expiry_date?->format('Y-m-d') ?? '—' }}</td><td>{{ \Illuminate\Support\Str::headline($asset->condition) }}</td>
                    <td>{{ \Illuminate\Support\Str::headline($asset->display_status) }}</td><td>{{ $asset->brand ?? '—' }}</td><td>{{ $asset->model ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="12">No assets match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
