<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 10: the team's list of changes (permissions, maintenance flow,
 * purchase-to-registration, one-page asset actions).
 */
class Phase10WorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_and_asset_controller_can_open_transfers(): void
    {
        $this->actingAs($this->userWithRole(User::ROLE_ADMIN))->get(route('operations.transfers'))->assertOk();
        $this->actingAs($this->userWithRole(User::ROLE_ASSET_CONTROLLER))->get(route('operations.transfers'))->assertOk();
        $this->actingAs($this->userWithRole(User::ROLE_MANAGER))->get(route('operations.transfers'))->assertForbidden();
        $this->actingAs($this->departmentManager())->get(route('operations.transfers'))->assertForbidden();
        $this->actingAs($this->userWithRole(User::ROLE_EMPLOYEE))->get(route('operations.transfers'))->assertForbidden();
    }

    public function test_asset_controller_runs_maintenance_verification_and_disposals(): void
    {
        $controller = $this->userWithRole(User::ROLE_ASSET_CONTROLLER);
        foreach (['maintenance', 'verification', 'disposals'] as $page) {
            $this->actingAs($controller)->get(route("operations.{$page}"))->assertOk();
        }
        $this->actingAs($this->userWithRole(User::ROLE_IT_TECHNICIAN))->get(route('operations.disposals'))
            ->assertOk()->assertSee('data-dialog-open="request-disposal"', false);
        $this->actingAs($this->userWithRole(User::ROLE_MANAGER))->get(route('operations.disposals'))->assertForbidden();
        $this->actingAs($this->userWithRole(User::ROLE_ADMIN))->get(route('operations.disposals'))
            ->assertOk()->assertDontSee('data-dialog-open="request-disposal"', false);
    }

    public function test_menus_follow_the_new_permissions(): void
    {
        $this->actingAs($this->departmentManager())->get(route('operations.status'))
            ->assertOk()->assertDontSee(route('operations.transfers'), false);
        $this->actingAs($this->userWithRole(User::ROLE_ASSET_CONTROLLER))->get(route('asset-controller.dashboard'))
            ->assertOk()->assertSee(route('operations.maintenance'), false)->assertSee(route('operations.disposals'), false)
            ->assertSee(route('operations.verification'), false);
        $this->actingAs($this->userWithRole(User::ROLE_IT_TECHNICIAN))->get(route('it.dashboard'))
            ->assertOk()->assertSee(route('operations.disposals'), false);
    }

    protected function departmentManager(): User
    {
        $user = $this->userWithRole(User::ROLE_DEPARTMENT_MANAGER);
        $department = Department::query()->firstOrCreate(['code' => 'IT'], ['name' => 'IT']);
        Employee::createForUser($user)->update(['department_id' => $department->id]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function laptop(array $attributes = []): Asset
    {
        $category = Category::query()->firstOrCreate(['code' => 'LAPTOP'], ['name' => 'Laptop']);

        return Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'P10-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => 'Test laptop',
            'status' => 'available',
            'condition' => 'good',
            ...$attributes,
        ]);
    }

    protected function userWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
