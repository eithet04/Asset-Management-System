<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_lands_on_an_overview_of_waiting_work(): void
    {
        $manager = $this->createUserWithRole(User::ROLE_MANAGER);

        $response = $this->actingAs($manager)->get(route('manager.dashboard'));

        $response->assertOk();
        $response->assertViewIs('manager.dashboard');
        $response->assertSeeText('Pending requests');
        $response->assertSeeText('read-only');
        $response->assertDontSeeText('Pending disposals');
        $response->assertSeeText('Admin and the Asset Controller make the review decision.');
        $response->assertSeeText('Assets by status');
        $response->assertSeeText('Asset operations');
        $response->assertSee(route('operations.assignments').'#assign-asset', false);
        $response->assertDontSeeText('Admin view');
    }

    public function test_a_department_manager_opening_the_manager_page_goes_to_their_own_dashboard(): void
    {
        $departmentManager = $this->createUserWithRole(User::ROLE_DEPARTMENT_MANAGER);

        $this->actingAs($departmentManager)->get(route('manager.dashboard'))
            ->assertRedirect(route('department.dashboard'));
    }

    public function test_finance_officer_cannot_open_the_manager_dashboard(): void
    {
        $this->actingAs($this->createUserWithRole(User::ROLE_FINANCE_OFFICER))
            ->get(route('manager.dashboard'))->assertForbidden();
        $this->actingAs($this->createUserWithRole(User::ROLE_MANAGER))
            ->get(route('finance.dashboard'))->assertForbidden();
    }

    public function test_manager_is_forbidden_from_the_admin_dashboard(): void
    {
        $manager = $this->createUserWithRole(User::ROLE_MANAGER);

        $response = $this->actingAs($manager)->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }
}
