<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetPurchaseRecord;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SerialNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_generates_serials_and_rejects_duplicate_manual_serials(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Admin']);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));
        $category = Category::query()->create(['code' => 'SERIAL', 'name' => 'Laptop']);
        $attributes = ['name' => 'Laptop', 'category_id' => $category->id, 'condition' => 'good', 'status' => 'available'];

        $this->get(route('operations.assets'))->assertOk();
        $this->post(route('operations.assets.store'), $attributes)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('assets', ['serial_number' => 'SN-1']);
        $this->post(route('operations.assets.store'), [...$attributes, 'serial_number' => 'SN-8'])->assertSessionHasNoErrors();
        $this->post(route('operations.assets.store'), [...$attributes, 'serial_number' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('assets', ['serial_number' => 'SN-9']);
        $this->post(route('operations.assets.store'), [...$attributes, 'serial_number' => 'sn-8'])->assertSessionHasErrors('serial_number');
        $this->assertSame(3, Asset::query()->count());
    }

    public function test_purchased_units_continue_from_the_highest_used_serial_across_batches(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Admin']);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));
        $category = Category::query()->create(['code' => 'PURCHASE-SERIAL', 'name' => 'Laptop']);

        $this->post(route('operations.assets.store'), [
            'name' => 'Existing laptop', 'category_id' => $category->id,
            'serial_number' => 'SN-305', 'condition' => 'good', 'status' => 'available',
        ])->assertSessionHasNoErrors();

        foreach (['PO-SERIAL-1', 'PO-SERIAL-2'] as $reference) {
            $this->post(route('operations.purchases.store'), [
                'supplier' => 'Supplier', 'purchase_order_reference' => $reference,
                'received_at' => today()->toDateString(),
                'items' => [[
                    'category_id' => $category->id, 'item_name' => 'Laptop',
                    'inventory_type' => 'asset', 'quantity' => 2, 'purchase_cost' => '100.00',
                ]],
            ])->assertSessionHasNoErrors();
            $purchase = AssetPurchaseRecord::query()->orderByDesc('id')->firstOrFail();
            $this->post(route('operations.assets.store'), [
                'purchase_record_id' => $purchase->id, 'registration_quantity' => 2,
                'condition' => 'good', 'status' => 'available',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(
            ['SN-306', 'SN-307', 'SN-308', 'SN-309'],
            Asset::query()->whereNotNull('purchase_record_id')->orderBy('id')->pluck('serial_number')->all(),
        );
    }

    public function test_dedicated_asset_create_page_renders_and_accepts_per_unit_serials(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Admin']);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));
        $category = Category::query()->create(['code' => 'PAGE-REG', 'name' => 'Monitor']);

        $this->post(route('operations.purchases.store'), [
            'supplier' => 'Supplier', 'purchase_order_reference' => 'PO-PAGE-1',
            'received_at' => today()->toDateString(),
            'items' => [[
                'category_id' => $category->id, 'item_name' => 'Monitor',
                'inventory_type' => 'asset', 'quantity' => 3, 'purchase_cost' => '200.00',
            ]],
        ])->assertSessionHasNoErrors();
        $purchase = AssetPurchaseRecord::query()->sole();

        $this->get(route('operations.assets.create', ['purchase' => $purchase->id]))
            ->assertOk()
            ->assertSee('Register asset')
            ->assertSee('data-asset-register-page', false)
            ->assertSee('Auto: AST-1001')
            ->assertSee('Auto: SN-1');

        $this->post(route('operations.assets.store'), [
            '_from_page' => 'asset-create',
            'purchase_record_id' => $purchase->id,
            'registration_quantity' => 2,
            'condition' => 'good',
            'status' => 'available',
            'unit_details' => [
                ['serial_number' => 'CUSTOM-MON-1', 'condition' => 'good'],
                ['serial_number' => '', 'condition' => 'fair'],
            ],
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('operations.assets.create', ['purchase' => $purchase->id]));

        $this->assertSame(
            ['CUSTOM-MON-1', 'SN-1'],
            Asset::query()->orderBy('id')->pluck('serial_number')->all(),
        );
    }
}
