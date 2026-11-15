<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Preview: the optional glass look is switched on per browser (Preview button or ?look=glass).
 */
class GlassPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_carry_the_look_switch_but_start_in_the_normal_look(): void
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_ADMIN], ['name' => 'Administrator']);
        $admin = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-key="axora-look"', false)
            ->assertSee("['look', 'axora-look', 'glass', 'classic']", false)
            ->assertDontSee('data-look=', false);
    }
}
