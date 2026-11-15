<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5: the Asset Controller menu's "My profile" link now has a profile card to land on.
 */
class AssetControllerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_controller_dashboard_has_the_profile_card_the_menu_links_to(): void
    {
        $controller = $this->createUserWithRole(User::ROLE_ASSET_CONTROLLER);

        $this->actingAs($controller)->get(route('asset-controller.dashboard'))
            ->assertOk()
            ->assertSee('id="my-profile"', false)
            ->assertSee(route('asset-controller.profile.update'), false)
            ->assertSee(route('asset-controller.password.update'), false);
    }

    public function test_asset_controller_can_update_their_own_profile(): void
    {
        $controller = $this->createUserWithRole(User::ROLE_ASSET_CONTROLLER);

        $this->actingAs($controller)
            ->put(route('asset-controller.profile.update'), ['name' => 'Renamed Controller', 'email' => 'controller-new@gmail.com'])
            ->assertRedirect(route('asset-controller.dashboard'))
            ->assertSessionHas('status', 'Profile updated.');

        $this->assertSame('Renamed Controller', $controller->fresh()->name);
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('_', ' ', $slug))]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
