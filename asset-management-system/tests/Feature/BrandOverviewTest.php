<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Brand;
use App\Models\Category;
use App\Models\PurchaseMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_page_explains_recorded_purchases_and_excludes_deleted_lines(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
        $category = Category::query()->create(['code' => 'BRAND-ITEM', 'name' => 'Laptop']);
        $brand = Brand::query()->create(['name' => 'ASUS', 'normalized_name' => 'asus']);
        Asset::query()->create([
            'category_id' => $category->id, 'brand_id' => $brand->id,
            'asset_code' => 'ASUS-001', 'name' => 'Laptop', 'status' => 'available', 'condition' => 'good',
            'purchase_cost' => 500,
        ]);
        $master = PurchaseMaster::query()->create(['supplier' => 'Vendor', 'received_at' => today()]);
        $purchase = $master->items()->create([
            'category_id' => $category->id, 'item_name' => 'Laptop', 'brand_id' => $brand->id,
            'quantity' => 3, 'purchase_cost' => 32.50,
        ]);

        $response = $this->actingAs($admin)->get(route('operations.brands'));
        $response->assertOk()->assertSeeText('Registered asset cost')->assertSeeText('Purchase order total')
            ->assertSeeText('1 line')->assertSeeText('3 units')->assertSeeText('97.50')->assertSeeText('500.00');
        $row = $response->viewData('brands')->firstWhere('id', $brand->id);
        $this->assertSame(1, $row->assets_count);
        $this->assertSame(1, $row->purchase_items_count);
        $this->assertSame(3, (int) $row->purchased_units);
        $this->assertSame(500, (int) $row->registered_asset_cost);

        $purchase->delete();
        $response = $this->get(route('operations.brands'));
        $response->assertOk()->assertSeeText('0 lines')->assertSeeText('0 units')->assertDontSeeText('97.50');
        $this->assertSame(1, $response->viewData('brands')->first()->assets_count);
        $response->assertSeeText('500.00');
    }
}
