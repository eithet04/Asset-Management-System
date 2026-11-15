<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use App\Support\AssetIcon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5: sign-in/error pages on the shared design, asset type icons, removed leftovers.
 */
class PolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_page_uses_the_shared_design_with_a_theme_switch(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="auth-body"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee("localStorage.getItem('axora-theme')", false)
            ->assertSee('data-password-toggle', false)
            ->assertDontSee('YOUR WORKSPACE AWAITS');
    }

    public function test_password_reset_pages_use_the_shared_design(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('class="auth-body"', false)->assertDontSee('CONTROL CENTER');
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'someone@gmail.com']))
            ->assertOk()
            ->assertSee('class="auth-body"', false)
            ->assertSee('value="someone@gmail.com"', false);
    }

    public function test_error_pages_use_the_shared_design(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('class="auth-body"', false)
            ->assertSeeText('Page not found')
            ->assertSeeText('Go to my dashboard');
    }

    public function test_department_manager_without_a_department_sees_the_new_page(): void
    {
        $manager = $this->createUserWithRole(User::ROLE_DEPARTMENT_MANAGER);

        $this->actingAs($manager)->get(route('department.dashboard'))
            ->assertOk()
            ->assertSee('class="auth-body"', false)
            ->assertSeeText('No department assigned yet')
            ->assertSeeText('User roles');
    }

    public function test_asset_icon_is_picked_from_the_category(): void
    {
        $this->assertSame('laptop', AssetIcon::forText('LAPTOP Laptop'));
        $this->assertSame('phone', AssetIcon::forText('MOBILE-PHONE Mobile Phone'));
        $this->assertSame('tablet', AssetIcon::forText('Tablets'));
        $this->assertSame('monitor', AssetIcon::forText('Monitors'));
        $this->assertSame('furniture', AssetIcon::forText('Office Chairs'));
        $this->assertSame('assets', AssetIcon::forText('Miscellaneous'));
        $this->assertSame('assets', AssetIcon::for(null));
        $this->assertSame('assets', AssetIcon::forText('Carpet'), 'Only whole words match, so "car" does not match "carpet".');
    }

    public function test_asset_register_shows_the_type_icon(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);
        $category = Category::query()->create(['code' => 'TABLET', 'name' => 'Tablet']);
        Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'AST-ICON-1',
            'name' => 'Icon tablet',
            'status' => 'available',
            'condition' => 'good',
        ]);

        $this->actingAs($admin)->get(route('operations.assets'))
            ->assertOk()
            ->assertSee('<span class="ui-asset-icon" title="Tablet">', false);
    }

    public function test_unused_templates_are_gone(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/welcome.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/components/theme-toggle.blade.php'));
        $this->assertFileDoesNotExist(public_path('css/general-user.css'));
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('_', ' ', $slug))]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
