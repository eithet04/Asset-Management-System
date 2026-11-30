<x-layouts.app title="Import consumable items">
    <div class="ui-page consumable-import-page">
        <x-page-header title="Import consumable items" description="Upload a CSV, check every row, then confirm the import." />
        <x-flash-messages />
        <p><a class="ui-link" href="{{ route('operations.consumables.index') }}">← Back to inventory</a></p>
        <div class="consumable-import-steps" aria-label="Import steps"><span><b>1</b> Prepare CSV</span><span><b>2</b> Preview rows</span><span><b>3</b> Confirm import</span></div>
        <section class="ui-card consumable-import-card">
            <h2>Choose your CSV file</h2>
            <p>Each row creates one stock item. If Opening Quantity is greater than zero, the import also records a Stock In transaction with its supplier, unit cost, and received date.</p>
            <p>Item Type, Brand, and Storage Location must match active records already in Axora. Brand and Storage Location may be blank. An item name cannot already exist within the same item type.</p>
            <p><a class="ui-link" href="{{ route('operations.consumables.import.template') }}">Download sample CSV</a> · Excel users: edit the sample, then save as <strong>CSV UTF-8</strong> before uploading.</p>
            <form method="POST" action="{{ route('operations.consumables.import.preview') }}" enctype="multipart/form-data" class="consumable-import-upload">
                @csrf
                <label for="consumable-csv">CSV file</label>
                <input id="consumable-csv" class="ui-control" type="file" name="csv_file" accept=".csv,text/csv" required>
                @error('csv_file')<span class="ui-error">{{ $message }}</span>@enderror
                <button class="ui-btn ui-btn-primary" type="submit">Preview CSV</button>
            </form>
        </section>
        @if($preview)
            @php($errorCount = collect($preview['rows'])->filter(fn($row) => count($row['errors']))->count())
            <section class="ui-card consumable-import-card">
                <h2>Review before saving</h2>
                <p>{{ count($preview['rows']) }} item rows · {{ $errorCount }} rows need correction. {{ $errorCount || $preview['fileErrors'] ? 'Nothing will be imported until all rows are valid.' : 'All rows are ready to import.' }}</p>
                @foreach($preview['fileErrors'] as $error)<p class="ui-error">{{ $error }}</p>@endforeach
                <div class="consumable-import-table"><table class="ui-table"><thead><tr><th>CSV row</th><th>Item</th><th>Item type</th><th>Opening stock</th><th>Result</th></tr></thead><tbody>
                    @foreach($preview['rows'] as $row)<tr><td>{{ $row['number'] }}</td><td>{{ $row['data']['name'] ?? ($row['values'][0] ?? '—') }}</td><td>{{ $row['values'][1] ?? '—' }}</td><td>{{ $row['data']['opening_quantity'] ?? ($row['values'][6] ?? '—') }}</td><td>@if($row['errors'])<span class="ui-error">{{ implode(' ', $row['errors']) }}</span>@else<span class="consumable-import-ready">Ready</span>@endif</td></tr>@endforeach
                </tbody></table></div>
                @if(!$errorCount && !$preview['fileErrors'])<form method="POST" action="{{ route('operations.consumables.import.confirm') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><button class="ui-btn ui-btn-primary" type="submit">Import {{ count($preview['rows']) }} items</button></form>@endif
            </section>
        @endif
    </div>
    <style>.consumable-import-page{max-width:1100px}.consumable-import-steps{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0}.consumable-import-steps span{display:flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid var(--color-border);border-radius:99px;background:#fff;font-size:.84rem}.consumable-import-steps b{display:grid;place-items:center;width:22px;height:22px;border-radius:99px;background:#e9eeff;color:#3658c5}.consumable-import-card{padding:22px;margin:18px 0}.consumable-import-card h2{margin:0 0 12px;font-size:1.1rem}.consumable-import-card p{color:var(--color-muted);line-height:1.5}.consumable-import-upload{display:grid;gap:10px;max-width:460px;margin-top:18px}.consumable-import-upload button{justify-self:start}.consumable-import-table{overflow:auto;margin:16px 0}.consumable-import-table table{min-width:650px}.consumable-import-ready{color:#15734a;font-weight:700}</style>
</x-layouts.app>
