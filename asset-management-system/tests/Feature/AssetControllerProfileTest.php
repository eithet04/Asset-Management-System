<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5: the Asset Controller can edit their own profile.
 * Phase 6: the profile lives on the shared "My profile" page (user menu in the top bar).
 */
class AssetControllerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_controller_profile_page_has_the_edit_forms(): void
    {
        $controller = $this->createUserWithRole(User::ROLE_ASSET_CONTROLLER);

        $this->actingAs($controller)->get(route('account'))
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
            ->assertRedirect(route('account'))
            ->assertSessionHas('status', 'Profile updated.');

        $this->assertSame('Renamed Controller', $controller->fresh()->name);
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('_', ' ', $slug))]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
