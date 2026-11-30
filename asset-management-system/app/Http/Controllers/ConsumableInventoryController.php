<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\AssetPurchaseRecord;
use App\Actions\Consumables\LinkConsumablePurchase;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\ConsumableItem;
use App\Models\ConsumableTransaction;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsumableInventoryController extends Controller
{
    private const MANAGERS = [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER];
    private const VIEWERS = [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER, User::ROLE_FINANCE_OFFICER];

    public function index(Request $request): View
    {
        $this->viewAllowed($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:items,id'],
            'stock_status' => ['nullable', Rule::in(['healthy', 'low', 'out'])],
            'active' => ['nullable', Rule::in(['1', '0'])],
        ]);
        $query = ConsumableItem::query()->with(['masterItem', 'category', 'brand', 'storageLocation']);
        if (filled($filters['q'] ?? null)) {
            $term = $filters['q'];
            $query->where(fn (Builder $q) => $q->whereHas('masterItem', fn (Builder $master) => $master->where('name', 'like', "%{$term}%"))
                ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', "%{$term}%")));
        }
        if (filled($filters['category_id'] ?? null)) $query->where(fn (Builder $query) => $query->where('category_id', $filters['category_id'])->orWhere('item_id', $filters['category_id']));
        if (isset($filters['active'])) $query->where('is_active', $filters['active'] === '1');
        if (isset($filters['stock_status'])) {
            match ($filters['stock_status']) {
                'out' => $query->where('current_stock', 0),
                'low' => $query->where('current_stock', '>', 0)->whereColumn('current_stock', '<=', 'minimum_stock'),
                'healthy' => $query->whereColumn('current_stock', '>', 'minimum_stock'),
            };
        }
        $all = ConsumableItem::query()->with('category')->get();
        $recent = ConsumableTransaction::query()->with(['item', 'recordedBy', 'recipientEmployee', 'recipientLocation'])
            ->latest('occurred_at')->latest('id')->limit(12)->get();
        $monthly = ConsumableTransaction::query()->whereIn('type', ['in', 'out'])
            ->where('occurred_at', '>=', now()->subMonths(5)->startOfMonth())->get()
            ->groupBy(fn (ConsumableTransaction $transaction) => $transaction->occurred_at->format('Y-m'));

        return view('operations.consumables.index', [
            'items' => $query->orderBy('name')->paginate(20)->withQueryString(), 'filters' => $filters,
            'totalItems' => $all->count(), 'totalStock' => $all->sum('current_stock'),
            'lowStock' => $all->filter(fn (ConsumableItem $item) => $item->current_stock <= $item->minimum_stock)->count(),
            'outOfStock' => $all->filter(fn (ConsumableItem $item) => $item->stockStatus() === 'out')->count(),
            'knownValue' => $all->filter(fn (ConsumableItem $item) => $item->unit_cost !== null)
                ->sum(fn (ConsumableItem $item) => $item->current_stock * (float) $item->unit_cost),
            'unknownValueCount' => $all->filter(fn (ConsumableItem $item) => $item->current_stock > 0 && $item->unit_cost === null)->count(),
            'byCategory' => $all->groupBy(fn (ConsumableItem $item) => $item->category?->name ?? 'Unknown')
                ->map(fn ($items) => $items->sum('current_stock'))->sortDesc(),
            'recent' => $recent, 'recentIn' => $recent->where('type', 'in')->count(), 'recentOut' => $recent->where('type', 'out')->count(),
            'monthly' => collect(range(5, 0))->map(function (int $offset) use ($monthly): array {
                $date = now()->subMonths($offset);
                $rows = $monthly->get($date->format('Y-m'), collect());
                return ['label' => $date->format('M Y'), 'in' => $rows->where('type', 'in')->sum('quantity_change'),
                    'out' => abs($rows->where('type', 'out')->sum('quantity_change'))];
            }),
            'purchaseLines' => AssetPurchaseRecord::query()->with('purchaseMaster')->where('inventory_type', 'consumable')->orderByDesc('id')->get()->filter(fn ($line) => $line->remainingToRegister() > 0),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'employees' => Employee::query()->where('employment_status', 'active')
                ->whereHas('user', fn (Builder $query) => $query->where('is_active', true))
                ->orderBy('first_name')->orderBy('last_name')->get(),
            'departmentManagers' => User::query()->where('is_active', true)
                ->whereHas('role', fn (Builder $query) => $query->where('slug', User::ROLE_DEPARTMENT_MANAGER))
                ->orderBy('name')->get(),
            'canManage' => $this->canManage($request), 'currency' => CompanySetting::query()->value('currency') ?: 'USD',
        ]);
    }

    public function show(Request $request, ConsumableItem $consumable): View
    {
        $this->viewAllowed($request);
        $consumable->load(['category', 'brand', 'storageLocation']);
        return view('operations.consumables.show', [
            'item' => $consumable, 'transactions' => $consumable->transactions()
                ->with(['purchaseRecord.purchaseMaster', 'recordedBy', 'recipientEmployee', 'recipientLocation', 'recipientManager', 'storageLocation'])
                ->latest('occurred_at')->latest('id')->paginate(25),
            'currency' => CompanySetting::query()->value('currency') ?: 'USD',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->manageAllowed($request);
        $data = $this->itemData($request);
        $item = ConsumableItem::query()->create([...$data, 'current_stock' => 0, 'is_active' => true]);
        return to_route('operations.consumables.index', ['q' => $item->name, 'purchase' => $request->input('purchase')])
            ->with('status', 'Item created. Use Stock in on its row to record the first delivery.');
    }

    public function update(Request $request, ConsumableItem $consumable): RedirectResponse
    {
        $this->manageAllowed($request);
        $data = $this->itemData($request);
        if ($consumable->transactions()->exists()) {
            foreach (['item_id', 'brand_id', 'unit_of_measure'] as $field) {
                if (array_key_exists($field, $data) && (string) ($data[$field] ?? '') !== (string) ($consumable->{$field} ?? '')) {
                    throw ValidationException::withMessages([$field => 'An item with stock history must retain its Item, brand, and unit. Create another inventory entry.']);
                }
            }
        }
        $consumable->update($data);
        return back()->with('status', 'Consumable item updated.');
    }

    public function status(Request $request, ConsumableItem $consumable): RedirectResponse
    {
        $this->manageAllowed($request);
        $consumable->update(['is_active' => ! $consumable->is_active]);
        return back()->with('status', $consumable->is_active ? 'Item activated.' : 'Item deactivated.');
    }

    public function transact(Request $request, ConsumableItem $consumable): RedirectResponse
    {
        $this->manageAllowed($request);
        $data = $request->validate([
            'type' => ['required', Rule::in(['in', 'out', 'adjustment'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'direction' => ['required_if:type,adjustment', 'nullable', Rule::in(['increase', 'decrease'])],
            'purchase_record_id' => ['nullable', 'integer', 'exists:asset_purchase_records,id'],
            'unit_cost' => [Rule::requiredIf($request->input('type') === 'in' && ! $request->filled('purchase_record_id')), 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'supplier' => [Rule::requiredIf($request->input('type') === 'in' && ! $request->filled('purchase_record_id')), 'nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'storage_location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'recipient_type' => ['required_if:type,out', 'nullable', Rule::in(['employee', 'location'])],
            'recipient_employee_id' => ['required_if:recipient_type,employee', 'nullable', 'integer', 'exists:employees,id'],
            'recipient_location_id' => ['required_if:recipient_type,location', 'nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'recipient_manager_user_id' => ['required_if:recipient_type,location', 'nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'purpose' => ['required_if:type,out', 'nullable', 'string', 'max:255'],
            'reason' => ['required_if:type,adjustment', 'nullable', Rule::in(['damaged', 'lost', 'count_correction', 'expired', 'other'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
        ]);
        DB::transaction(function () use ($data, $consumable, $request): void {
            $item = ConsumableItem::query()->lockForUpdate()->findOrFail($consumable->id);
            if (! $item->is_active) throw ValidationException::withMessages(['type' => 'Activate this item before changing stock.']);
            $employee = $data['type'] === 'out' && ($data['recipient_type'] ?? null) === 'employee'
                ? Employee::query()->with('user')->findOrFail($data['recipient_employee_id']) : null;
            if ($employee && ($employee->employment_status !== 'active' || ! $employee->user?->is_active)) {
                throw ValidationException::withMessages(['recipient_employee_id' => 'Choose an active employee with an active account.']);
            }
            $manager = $data['type'] === 'out' && ($data['recipient_type'] ?? null) === 'location'
                ? User::query()->with('role')->findOrFail($data['recipient_manager_user_id']) : null;
            if ($manager && (! $manager->is_active || $manager->role?->slug !== User::ROLE_DEPARTMENT_MANAGER)) {
                throw ValidationException::withMessages(['recipient_manager_user_id' => 'Choose an active Department Manager.']);
            }
            $purchase = null;
            if ($data['type'] === 'in') {
                $purchase = app(LinkConsumablePurchase::class)->handle($item, $data, $request->user()->id);
                $data['unit_cost'] = $purchase->purchase_cost;
                $data['supplier'] = $purchase->purchaseMaster->supplier;
                $data['reference'] = $purchase->purchaseMaster->purchase_order_reference;
            }
            $quantity = (int) $data['quantity'];
            $change = match ($data['type']) {
                'in' => $quantity,
                'out' => -$quantity,
                default => $data['direction'] === 'increase' ? $quantity : -$quantity,
            };
            $previous = $item->current_stock;
            $new = $previous + $change;
            if ($new < 0) throw ValidationException::withMessages(['quantity' => "Only {$previous} units are available."]);
            if ($new > 4294967295) throw ValidationException::withMessages(['quantity' => 'The resulting quantity exceeds the stock limit.']);
            $cost = $item->unit_cost;
            if ($data['type'] === 'in') {
                $receivedCost = (float) $data['unit_cost'];
                $cost = $previous > 0 && $cost === null ? null : number_format(
                    (($previous * (float) $cost) + ($quantity * $receivedCost)) / $new, 2, '.', ''
                );
            }
            $item->update([
                'current_stock' => $new, 'unit_cost' => $cost,
                'storage_location_id' => $data['type'] === 'in' ? ($data['storage_location_id'] ?? $item->storage_location_id) : $item->storage_location_id,
            ]);
            $transaction = ConsumableTransaction::query()->create([
                'purchase_record_id' => $purchase?->id, 'consumable_item_id' => $item->id, 'type' => $data['type'], 'quantity_change' => $change,
                'previous_stock' => $previous, 'new_stock' => $new,
                'unit_cost' => $data['type'] === 'in' ? $data['unit_cost'] : $cost,
                'supplier' => $data['type'] === 'in' ? $data['supplier'] : null,
                'reference' => $data['reference'] ?? null,
                'storage_location_id' => $data['type'] === 'in' ? ($data['storage_location_id'] ?? $item->storage_location_id) : null,
                'recipient_employee_id' => $data['type'] === 'out' && $data['recipient_type'] === 'employee' ? $data['recipient_employee_id'] : null,
                'recipient_location_id' => $data['type'] === 'out' && $data['recipient_type'] === 'location' ? $data['recipient_location_id'] : null,
                'recipient_manager_user_id' => $manager?->id,
                'purpose' => $data['type'] === 'out' ? $data['purpose'] : null,
                'reason' => $data['type'] === 'adjustment' ? $data['reason'] : null,
                'notes' => $data['notes'] ?? null, 'occurred_at' => $data['occurred_at'],
                'recorded_by_user_id' => $request->user()->id,
            ]);
            if ($employee) {
                $employee->user->notify(new AssetOperationNotification(
                    kind: 'consumable_given_out', title: 'Consumables given to you',
                    message: "{$quantity} {$item->unit_of_measure} of {$item->name} were given to you.",
                    url: route('operations.my-consumables'),
                    details: ['consumable_transaction_id' => $transaction->id, 'consumable_item_id' => $item->id],
                ));
            }
            if ($manager) {
                $location = Location::query()->findOrFail($data['recipient_location_id']);
                $manager->notify(new AssetOperationNotification(
                    kind: 'consumable_location_delivery', title: 'Consumables given to your location',
                    message: "{$quantity} {$item->unit_of_measure} of {$item->name} were given to {$location->name}.",
                    url: route('operations.my-consumables'),
                    details: ['consumable_transaction_id' => $transaction->id, 'consumable_item_id' => $item->id, 'location_id' => $location->id],
                ));
            }
        }, 3);
        return back()->with('status', $data['type'] === 'out' ? 'Items given out and the recipient notified.' : 'Stock transaction recorded.');
    }

    public function reports(Request $request): View|StreamedResponse
    {
        $this->viewAllowed($request);
        $filters = $request->validate([
            'report' => ['nullable', Rule::in(['stock', 'in', 'out', 'low', 'adjustment', 'usage', 'value'])],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $report = $filters['report'] ?? 'stock';
        if (in_array($report, ['stock', 'low', 'value'], true)) {
            $query = ConsumableItem::query()->with(['masterItem', 'category', 'brand', 'storageLocation'])->orderBy('name');
            if ($report === 'low') $query->whereColumn('current_stock', '<=', 'minimum_stock');
            $rows = $query->get()->map(fn (ConsumableItem $item) => [
                $item->name, $item->category?->name, $item->brand?->name, $item->current_stock,
                $item->minimum_stock, $item->stockStatus(), $item->unit_of_measure,
                $item->storageLocation?->name, $item->unit_cost, $item->unit_cost === null ? null : $item->current_stock * (float) $item->unit_cost,
            ]);
            $headers = ['Item', 'Category', 'Brand', 'Stock', 'Minimum', 'Status', 'Unit', 'Storage location', 'Unit cost', 'Known stock value'];
        } else {
            $query = ConsumableTransaction::query()->with(['item', 'recordedBy', 'recipientEmployee', 'recipientLocation', 'recipientManager'])->orderByDesc('occurred_at');
            if ($report !== 'usage') $query->where('type', $report);
            else $query->where('type', 'out');
            if (filled($filters['from'] ?? null)) $query->whereDate('occurred_at', '>=', $filters['from']);
            if (filled($filters['to'] ?? null)) $query->whereDate('occurred_at', '<=', $filters['to']);
            $rows = $query->get()->map(fn (ConsumableTransaction $tx) => [
                $tx->occurred_at->format('Y-m-d H:i'), $tx->item?->name, $tx->type,
                $tx->quantity_change, $tx->previous_stock, $tx->new_stock, $tx->unit_cost,
                $tx->supplier, $tx->reference,
                $tx->recipientEmployee ? trim($tx->recipientEmployee->first_name.' '.$tx->recipientEmployee->last_name) : $tx->recipientLocation?->name,
                $tx->purpose, $tx->reason, $tx->recordedBy?->name, $tx->recipientManager?->name,
            ]);
            $headers = ['Date', 'Item', 'Type', 'Change', 'Previous', 'New', 'Unit cost', 'Supplier', 'Reference', 'Recipient', 'Purpose', 'Reason', 'Recorded by', 'Notified manager'];
        }
        if (($filters['export'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($headers, $rows): void {
                $stream = fopen('php://output', 'w');
                fputcsv($stream, $headers);
                foreach ($rows as $row) {
                    fputcsv($stream, array_map(static fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r]/u', $value)
                        ? "'".$value : $value, $row));
                }
                fclose($stream);
            }, 'consumables-'.$report.'-'.today()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
        }
        $currency = CompanySetting::query()->value('currency') ?: 'USD';
        return view('operations.consumables.reports', compact('headers', 'rows', 'filters', 'report', 'currency'));
    }

    private function itemData(Request $request): array
    {
        return $request->validate([
            'item_id' => ['nullable', 'integer', Rule::exists('items', 'id')->where('is_active', true)],
            'name' => [Rule::requiredIf(! $request->filled('item_id')), 'string', 'max:255'],
            'category_id' => [Rule::requiredIf(! $request->filled('item_id')), 'nullable', 'integer', 'exists:items,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit_of_measure' => ['required', 'string', 'max:40'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:100000000'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'storage_location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ]);
    }

    private function viewAllowed(Request $request): void
    {
        abort_unless(in_array($request->user()->role?->slug, self::VIEWERS, true), 403);
    }

    private function manageAllowed(Request $request): void
    {
        abort_unless($this->canManage($request), 403);
    }

    private function canManage(Request $request): bool
    {
        return in_array($request->user()->role?->slug, self::MANAGERS, true);
    }
}
