<?php

namespace App\Http\Controllers;

use App\Actions\Consumables\ConsumableCsvImport;
use App\Models\Category;
use App\Models\ConsumableItem;
use App\Models\ConsumableTransaction;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsumableCsvImportController extends Controller
{
    private const DIRECTORY = 'consumable-csv-imports';

    public function index(Request $request, ConsumableCsvImport $importer): View
    {
        $token = $request->query('token');
        $preview = null;
        if (is_string($token) && Str::isUuid($token)) {
            $staged = $this->staged($request, $token);
            abort_unless($staged && Storage::disk('local')->exists($staged['path']), 404);
            $preview = $importer->parse(Storage::disk('local')->path($staged['path']));
        }
        return view('operations.consumables.import', compact('preview', 'token'));
    }

    public function template(): StreamedResponse
    {
        $office = Category::query()->where('is_active', true)->where('name', 'Office Equipment')->value('name')
            ?? Category::query()->where('is_active', true)->orderBy('name')->value('name') ?? '';
        $printer = Category::query()->where('is_active', true)->where('name', 'Printer')->value('name') ?? $office;
        $location = Location::query()->where('is_active', true)->orderBy('name')->value('name') ?? '';
        return response()->streamDownload(function () use ($office, $printer, $location): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ConsumableCsvImport::HEADERS, ',', '"', '');
            fputcsv($stream, ['USB mouse', $office, '', 'Wired USB mouse', 'piece', '5', '20', '8.50', $location, 'Example Supplier', 'TEST-CONS-001', today()->toDateString()], ',', '"', '');
            fputcsv($stream, ['Printer ink cartridge', $printer, '', 'Black ink', 'cartridge', '3', '8', '24.00', $location, 'Example Supplier', 'TEST-CONS-002', today()->toDateString()], ',', '"', '');
            fclose($stream);
        }, 'consumable-import-sample.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request): RedirectResponse
    {
        $data = $request->validate(['csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240']]);
        $token = (string) Str::uuid();
        $path = Storage::disk('local')->putFileAs(self::DIRECTORY, $data['csv_file'], $token.'.csv');
        abort_unless(is_string($path), 500, 'The CSV could not be stored for preview.');
        $request->session()->put('consumable_csv_imports.'.$token, ['path' => $path, 'user_id' => $request->user()->id]);
        return to_route('operations.consumables.import.index', ['token' => $token]);
    }

    public function confirm(Request $request, ConsumableCsvImport $importer): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $staged = $this->staged($request, $data['token']);
        abort_unless($staged && Storage::disk('local')->exists($staged['path']), 404);
        $parsed = $importer->parse(Storage::disk('local')->path($staged['path']));
        $invalid = collect($parsed['rows'])->contains(fn (array $row) => $row['errors'] !== []);
        if ($parsed['fileErrors'] || $invalid) {
            return to_route('operations.consumables.import.index', ['token' => $data['token']])
                ->withErrors(['csv_file' => 'Nothing was imported. Correct the highlighted rows and upload the CSV again.']);
        }
        DB::transaction(function () use ($parsed, $request): void {
            foreach ($parsed['rows'] as $row) {
                $data = $row['data'];
                $item = ConsumableItem::query()->create([
                    'name' => $data['name'], 'category_id' => $data['category_id'], 'brand_id' => $data['brand_id'],
                    'description' => $data['description'], 'unit_of_measure' => $data['unit_of_measure'],
                    'minimum_stock' => $data['minimum_stock'], 'current_stock' => $data['opening_quantity'],
                    'unit_cost' => $data['unit_cost'], 'storage_location_id' => $data['storage_location_id'], 'is_active' => true,
                ]);
                if ((int) $data['opening_quantity'] > 0) {
                    $purchase = app(\App\Actions\Consumables\LinkConsumablePurchase::class)->handle($item, [
                        'quantity' => $data['opening_quantity'], 'unit_cost' => $data['unit_cost'],
                        'supplier' => $data['supplier'], 'reference' => $data['reference'], 'occurred_at' => $data['received_at'],
                    ], $request->user()->id);
                    ConsumableTransaction::query()->create([
                        'purchase_record_id' => $purchase->id, 'consumable_item_id' => $item->id, 'type' => 'in',
                        'quantity_change' => $data['opening_quantity'], 'previous_stock' => 0,
                        'new_stock' => $data['opening_quantity'], 'unit_cost' => $data['unit_cost'],
                        'supplier' => $data['supplier'], 'reference' => $data['reference'],
                        'storage_location_id' => $data['storage_location_id'],
                        'notes' => 'Opening stock imported from CSV row '.$row['number'].'.',
                        'occurred_at' => $data['received_at'], 'recorded_by_user_id' => $request->user()->id,
                    ]);
                }
            }
        });
        Storage::disk('local')->delete($staged['path']);
        $request->session()->forget('consumable_csv_imports.'.$data['token']);
        return to_route('operations.consumables.index')->with('status', count($parsed['rows']).' consumable items imported. Opening quantities were recorded as Stock In transactions.');
    }

    private function staged(Request $request, string $token): ?array
    {
        $staged = $request->session()->get('consumable_csv_imports.'.$token);
        return is_array($staged) && ($staged['user_id'] ?? null) === $request->user()->id ? $staged : null;
    }
}
