<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PurchaseMaster;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRecordingFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_draft_keeps_multiple_items_and_can_be_submitted_with_a_discount(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_FINANCE_OFFICER], ['name' => 'Finance Officer']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $laptop = Category::query()->create(['code' => 'LAP-PUR', 'name' => 'Laptop']);
        $monitor = Category::query()->create(['code' => 'MON-PUR', 'name' => 'Monitor']);
        $supplier = Supplier::query()->create(['name' => 'Example Supplier', 'normalized_name' => 'example supplier', 'is_active' => true]);
        $data = [
            'master_only' => 1,
            'supplier_id' => $supplier->id,
            'received_at' => today()->toDateString(),
            'purchase_order_reference' => 'INV-42',
            'payment_method' => 'bank_transfer',
            'discount' => '10.00',
            'notes' => 'Delivered together',
            'items' => [
                ['category_id' => $laptop->id, 'model' => 'ThinkPad T14', 'quantity' => 2, 'purchase_cost' => '100.00'],
                ['category_id' => $monitor->id, 'quantity' => 1, 'purchase_cost' => '50.00'],
            ],
        ];

        $this->actingAs($user)->post(route('operations.purchases.store'), $data + ['save_action' => 'draft'])
            ->assertRedirect(route('operations.purchases'));

        $draft = PurchaseMaster::query()->with('items')->sole();
        $this->assertSame('draft', $draft->status);
        $this->assertCount(0, $draft->items);
        $this->assertCount(2, $draft->draft_payload['items']);
        $this->assertSame('ThinkPad T14', $draft->draft_payload['items'][0]['model']);
        $this->get(route('operations.purchases.create', ['draft' => $draft->id]))
            ->assertOk()->assertSee('Example Supplier')->assertSee('Delivered together');

        $this->post(route('operations.purchases.store'), $data + ['draft_id' => $draft->id, 'save_action' => 'submit'])
            ->assertRedirect(route('operations.purchases'));
        $this->assertSame('submitted', $draft->fresh()->status);
        $this->assertCount(2, $draft->fresh()->items);
        $this->assertEquals(240, $draft->fresh()->total());
        $this->assertEqualsCanonicalizing(['Laptop', 'Monitor'], $draft->fresh()->items->map->item_name->all());
        $this->assertSame('ThinkPad T14', $draft->fresh()->items->firstWhere('category_id', $laptop->id)->model);
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertDatabaseCount('items', 2);
    }

    public function test_an_incomplete_draft_can_be_saved_and_reopened(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_FINANCE_OFFICER], ['name' => 'Finance Officer']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($user)->post(route('operations.purchases.store'), [
            'save_action' => 'draft', 'items' => [['quantity' => '3', 'purchase_cost' => '12.50']],
        ])->assertRedirect(route('operations.purchases'));

        $draft = PurchaseMaster::query()->sole();
        $this->assertNull($draft->supplier_id);
        $this->assertCount(0, $draft->items);
        $this->assertSame('3', $draft->draft_payload['items'][0]['quantity']);
        $this->get(route('operations.purchases'))->assertOk()->assertSee('Continue draft');
        $this->get(route('operations.purchases.create', ['draft' => $draft->id]))->assertOk()->assertSee('12.50');
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_FINANCE_OFFICER], ['name' => 'Finance Officer']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $category = Category::query()->create(['code' => 'PUR-DISC', 'name' => 'Laptop']);

        $this->actingAs($user)->post(route('operations.purchases.store'), [
            'supplier' => 'Example Supplier',
            'received_at' => today()->toDateString(),
            'discount' => '20.00',
            'items' => [['item_name' => 'Laptop A', 'category_id' => $category->id, 'quantity' => 1, 'purchase_cost' => '10.00']],
        ])->assertSessionHasErrors('discount');

        $this->assertDatabaseCount('purchase_masters', 0);
    }

    public function test_master_only_form_rejects_manual_supplier_and_item_names(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_FINANCE_OFFICER], ['name' => 'Finance Officer']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $category = Category::query()->create(['code' => 'MASTER-ONLY', 'name' => 'Monitor']);

        $this->actingAs($user)->post(route('operations.purchases.store'), [
            'master_only' => 1,
            'supplier' => 'Typed supplier',
            'received_at' => today()->toDateString(),
            'items' => [['category_id' => $category->id, 'item_name' => 'Typed item', 'quantity' => 1, 'purchase_cost' => '10.00']],
        ])->assertSessionHasErrors(['supplier_id', 'supplier', 'items.0.item_name']);

        $this->assertDatabaseCount('purchase_masters', 0);
    }
}
