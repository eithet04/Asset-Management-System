<?php

namespace Tests\Feature;

use App\Models\AssetPurchaseRecord;
use App\Models\Category;
use App\Models\PurchaseMaster;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupplierMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_suppliers_and_link_a_purchase_to_the_master_record(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
        $category = Category::query()->create(['code' => 'SUPPLIER-ITEM', 'name' => 'Laptop']);

        $this->actingAs($admin)->post(route('operations.suppliers.store'), [
            'name' => 'Example  Supplier',
            'description' => 'Hardware vendor',
            'is_active' => '1',
        ])->assertRedirect(route('operations.suppliers'));

        $supplier = Supplier::query()->sole();
        $this->assertSame('Example Supplier', $supplier->name);
        $this->assertSame('example supplier', $supplier->normalized_name);
        $this->get(route('operations.suppliers'))
            ->assertOk()->assertSeeText('Example Supplier')
            ->assertSee('name="supplier_id"', false)->assertSee('data-searchable', false);
        $this->get(route('operations.suppliers', ['supplier_id' => $supplier->id]))
            ->assertOk()->assertSeeText('Example Supplier');
        $this->put(route('operations.suppliers.update', $supplier), [
            'name' => $supplier->name,
            'description' => 'Updated vendor details',
            'is_active' => '1',
        ])->assertRedirect(route('operations.suppliers'));

        $this->post(route('operations.purchases.store'), [
            'supplier_id' => $supplier->id,
            'received_at' => today()->toDateString(),
            'items' => [[
                'category_id' => $category->id,
                'item_name' => 'Laptop',
                'quantity' => 2,
                'purchase_cost' => '500.00',
            ]],
        ])->assertSessionHasNoErrors();

        $master = PurchaseMaster::query()->sole();
        $this->assertSame($supplier->id, $master->supplier_id);
        $this->assertSame($supplier->name, $master->supplier);
        $this->assertSame($supplier->id, $master->supplierMaster->id);
        $this->assertInstanceOf(AssetPurchaseRecord::class, $master->items()->sole());
    }

    public function test_supplier_names_are_reused_case_insensitively_when_imported(): void
    {
        $supplier = Supplier::resolveOrCreate('Example Supplier');
        $sameSupplier = Supplier::resolveOrCreate('  EXAMPLE   SUPPLIER ');

        $this->assertSame($supplier->id, $sameSupplier->id);
        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_purchase_csv_import_creates_and_links_a_new_supplier(): void
    {
        Storage::fake('local');
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
        Category::query()->create(['code' => 'CSV-SUPPLIER-ITEM', 'name' => 'Laptop']);
        $csv = implode("\n", [
            'Item Name,Item,Brand,Model,Quantity,Unit Cost,Supplier,Purchase Order Reference,Received Date,Description',
            'Laptop,Laptop,,Latitude,2,850.00,CSV Supplier,CSV-PO,'.today()->subDay()->toDateString().',Laptop',
        ]);

        $this->actingAs($admin)->post(route('operations.purchases.import.preview'), [
            'csv_file' => UploadedFile::fake()->createWithContent('purchases.csv', $csv),
        ])->assertRedirect();
        $token = array_key_first(session('purchase_csv_imports'));
        $this->post(route('operations.purchases.import.confirm'), ['token' => $token])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, session('purchase_csv_results.'.$token)['imported']);
        $supplier = Supplier::query()->sole();
        $master = PurchaseMaster::query()->sole();
        $this->assertSame('CSV Supplier', $supplier->name);
        $this->assertSame($supplier->id, $master->supplier_id);
    }
}
