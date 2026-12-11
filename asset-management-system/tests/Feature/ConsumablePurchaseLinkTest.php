<?php

namespace Tests\Feature;

use App\Models\AssetPurchaseRecord;
use App\Models\Category;
use App\Models\ConsumableItem;
use App\Models\ConsumableTransaction;
use App\Models\PurchaseMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsumablePurchaseLinkTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Admin']);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_main_item_dropdown_and_purchase_receipts_share_the_same_item_and_enforce_purchase_quantity(): void
    {
        $admin = $this->admin();
        $masterItem = Category::query()->create(['code' => 'TONER', 'name' => 'Black toner']);
        $this->actingAs($admin)->post(route('operations.purchases.store'), [
            'supplier' => 'Existing supplier', 'received_at' => today()->toDateString(), 'purchase_order_reference' => 'PO-CONSUMABLE',
            'items' => [['category_id' => $masterItem->id, 'item_name' => 'Black toner', 'inventory_type' => 'consumable', 'quantity' => 10, 'purchase_cost' => '4.00']],
        ])->assertSessionHasNoErrors();
        $purchase = AssetPurchaseRecord::query()->sole();
        $this->post(route('operations.consumables.store'), ['item_id' => $masterItem->id, 'unit_of_measure' => 'cartridge', 'minimum_stock' => 2])->assertSessionHasNoErrors();
        $inventory = ConsumableItem::query()->sole();
        $this->assertEquals($masterItem->id, $inventory->item_id);
        $this->assertSame('Black toner', $inventory->name);
        $this->assertDatabaseCount('items', 1);
        $this->get(route('operations.consumables.index'))->assertOk()->assertSee('name="item_id"', false)->assertSee('name="purchase_record_id"', false)->assertSeeText('PO-CONSUMABLE');
        $receipt = ['type' => 'in', 'purchase_record_id' => $purchase->id, 'occurred_at' => now()->toDateTimeString(), 'unit_cost' => '999.00', 'supplier' => 'Untrusted override'];
        $this->post(route('operations.consumables.transact', $inventory), $receipt + ['quantity' => 6])->assertSessionHasNoErrors();
        $this->assertSame(6, $inventory->fresh()->current_stock);
        $this->assertSame('4.00', $inventory->fresh()->unit_cost);
        $this->assertDatabaseHas('consumable_transactions', ['purchase_record_id' => $purchase->id, 'supplier' => 'Existing supplier', 'unit_cost' => '4.00', 'reference' => 'PO-CONSUMABLE']);
        $this->post(route('operations.consumables.transact', $inventory), $receipt + ['quantity' => 5])->assertSessionHasErrors('quantity');
        $this->assertSame(6, $inventory->fresh()->current_stock);
        $this->assertSame(4, $purchase->remainingToRegister());
        $this->post(route('operations.consumables.transact', $inventory), $receipt + ['quantity' => 4])->assertSessionHasNoErrors();
        $this->assertSame(0, $purchase->remainingToRegister());
        $this->assertDatabaseCount('purchase_masters', 1);
        $this->get(route('operations.purchases'))->assertOk()->assertSee(route('operations.purchases.show', $purchase->purchaseMaster), false);
        $this->get(route('operations.purchases.show', $purchase->purchaseMaster))->assertOk()->assertSeeText('Consumable stock');
        $this->get(route('operations.consumables.show', $inventory))->assertOk()->assertSeeText('Purchase #'.$purchase->purchase_master_id);
        $this->put(route('operations.records.update', ['type' => 'purchase', 'record' => $purchase->id]), [
            'item_name' => 'Black toner', 'category_id' => $masterItem->id, 'inventory_type' => 'consumable',
            'supplier' => 'Existing supplier', 'purchase_order_reference' => 'PO-CONSUMABLE', 'received_at' => today()->toDateString(),
            'quantity' => 9, 'purchase_cost' => '4.00',
        ])->assertSessionHasErrors('quantity');
        $this->assertEquals(10, $purchase->fresh()->quantity);
        $this->delete(route('operations.records.destroy', ['type' => 'purchase', 'record' => $purchase->id]))->assertSessionHas('error');
        $this->assertDatabaseCount('asset_purchase_records', 1);
        $masterItem->update(['name' => 'Updated black toner']);
        $this->assertSame('Updated black toner', $inventory->fresh()->name);
        $this->get(route('operations.consumables.index', ['q' => 'Updated black toner']))->assertOk()->assertSeeText('Updated black toner');
    }

    public function test_receipt_rejects_a_purchase_for_another_item_without_changing_stock(): void
    {
        $admin = $this->admin();
        $one = Category::query()->create(['code' => 'ONE', 'name' => 'One']);
        $two = Category::query()->create(['code' => 'TWO', 'name' => 'Two']);
        $inventory = ConsumableItem::query()->create(['item_id' => $one->id, 'unit_of_measure' => 'piece']);
        $master = PurchaseMaster::query()->create(['supplier' => 'Vendor', 'received_at' => today(), 'recorded_by_user_id' => $admin->id]);
        $purchase = $master->items()->create(['category_id' => $two->id, 'item_name' => 'Two', 'inventory_type' => 'consumable', 'quantity' => 2, 'purchase_cost' => 5]);
        $this->actingAs($admin)->post(route('operations.consumables.transact', $inventory), ['type' => 'in', 'quantity' => 1, 'purchase_record_id' => $purchase->id, 'occurred_at' => now()->toDateTimeString()])->assertSessionHasErrors('purchase_record_id');
        $this->assertSame(0, $inventory->fresh()->current_stock);
        $this->assertDatabaseCount('consumable_transactions', 0);
    }

    public function test_legacy_receipt_reuses_an_existing_purchase_and_preserves_stock_history(): void
    {
        $admin = $this->admin();
        $parent = Category::query()->create(['code' => 'SUPPLIES', 'name' => 'Supplies']);
        $inventory = ConsumableItem::query()->create(['name' => 'Legacy paper', 'category_id' => $parent->id, 'unit_of_measure' => 'pack', 'current_stock' => 5]);
        $master = PurchaseMaster::query()->create(['supplier' => 'Vendor', 'purchase_order_reference' => 'LEGACY-PO', 'received_at' => today(), 'recorded_by_user_id' => $admin->id]);
        $purchase = $master->items()->create(['category_id' => $parent->id, 'item_name' => 'Legacy paper', 'quantity' => 5, 'purchase_cost' => 2]);
        $receipt = ConsumableTransaction::query()->create(['consumable_item_id' => $inventory->id, 'type' => 'in', 'quantity_change' => 5, 'previous_stock' => 0, 'new_stock' => 5, 'unit_cost' => 2, 'supplier' => 'Vendor', 'reference' => 'LEGACY-PO', 'occurred_at' => now(), 'recorded_by_user_id' => $admin->id]);
        (require database_path('migrations/2026_11_28_110000_link_consumables_to_items_and_purchases.php'))->up();
        $this->assertEquals($purchase->id, $receipt->fresh()->purchase_record_id);
        $this->assertSame('consumable', $purchase->fresh()->inventory_type);
        $this->assertEquals($inventory->item_id, $purchase->fresh()->category_id);
        $this->assertSame(5, $inventory->fresh()->current_stock);
        $this->assertDatabaseCount('purchase_masters', 1);
    }
}
