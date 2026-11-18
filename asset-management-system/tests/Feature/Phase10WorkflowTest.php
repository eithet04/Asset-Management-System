<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\MaintenanceRecord;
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

    public function test_maintenance_goes_from_report_to_asset_controller_to_it_and_back(): void
    {
        [$employeeUser, $asset] = $this->employeeWithLaptop();
        $controller = $this->userWithRole(User::ROLE_ASSET_CONTROLLER);
        $technician = $this->userWithRole(User::ROLE_IT_TECHNICIAN);

        // 1. The employee reports a problem: it waits for the Asset Controller, nothing changes yet.
        $this->actingAs($employeeUser)->post(route('employee.maintenance.report'), [
            'asset_id' => $asset->id,
            'description' => 'The fan is very loud and it overheats.',
        ])->assertRedirect(route('employee.dashboard'));
        $record = MaintenanceRecord::query()->firstOrFail();
        $this->assertSame('reported', $record->status);
        $this->assertSame('assigned', $asset->fresh()->status);
        $this->assertSame(1, $controller->notifications()->where('data->kind', 'maintenance_report')->count());
        $this->assertSame(0, $technician->notifications()->count(), 'IT only hears about it once it is sent.');
        $this->actingAs($technician)->get(route('operations.maintenance'))->assertOk()->assertDontSeeText('The fan is very loud');
        $this->actingAs($controller)->get(route('operations.maintenance'))->assertOk()
            ->assertSeeText('Reported problems')->assertSeeText('The fan is very loud');

        // A second report for the same asset is refused.
        $this->actingAs($employeeUser)->from(route('employee.dashboard'))->post(route('employee.maintenance.report'), [
            'asset_id' => $asset->id, 'description' => 'Still loud.',
        ])->assertSessionHas('error');

        // IT cannot work on it before it is sent.
        $this->actingAs($technician)->from(route('operations.maintenance'))->put(route('operations.maintenance.update', $record), [
            'status' => 'in_progress', 'technical_notes' => 'Looking at it.',
        ])->assertSessionHas('error');

        // 2. The Asset Controller sends it to IT: the asset shows Damaged, the employee and IT are told.
        $this->actingAs($controller)->put(route('operations.maintenance.send', $record), [
            'assigned_to_user_id' => $technician->id,
        ])->assertSessionHasNoErrors();
        $record->refresh();
        $this->assertSame('requested', $record->status);
        $this->assertSame($controller->id, $record->sent_by_user_id);
        $this->assertSame('damaged', $asset->fresh()->status);
        $this->assertSame(1, $employeeUser->notifications()->where('data->title', 'Sent to IT')->count());
        $this->assertSame(1, $technician->notifications()->where('data->kind', 'maintenance_update')->count());

        // 3. IT repairs it and sends it back: the holder keeps it, so it is Assigned again.
        $this->actingAs($technician)->put(route('operations.maintenance.update', $record), [
            'status' => 'completed', 'outcome' => 'repaired', 'technical_notes' => 'Cleaned the fan.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('assigned', $asset->fresh()->status);
        $this->assertSame(1, $controller->notifications()->where('data->title', 'Back from IT: repaired')->count());
    }

    public function test_a_repaired_asset_nobody_holds_becomes_available(): void
    {
        $controller = $this->userWithRole(User::ROLE_ASSET_CONTROLLER);
        $technician = $this->userWithRole(User::ROLE_IT_TECHNICIAN);
        $asset = $this->laptop(['status' => 'damaged']);

        $this->actingAs($controller)->post(route('operations.maintenance.store'), [
            'asset_id' => $asset->id, 'description' => 'Hinge broken.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('damaged', $asset->fresh()->status);

        $this->actingAs($technician)->put(route('operations.maintenance.update', MaintenanceRecord::query()->firstOrFail()), [
            'status' => 'completed', 'outcome' => 'repaired', 'technical_notes' => 'New hinge.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('available', $asset->fresh()->status);
    }

    public function test_the_asset_controller_can_turn_a_report_down(): void
    {
        [$employeeUser, $asset] = $this->employeeWithLaptop();
        $controller = $this->userWithRole(User::ROLE_ASSET_CONTROLLER);
        $this->actingAs($employeeUser)->post(route('employee.maintenance.report'), [
            'asset_id' => $asset->id, 'description' => 'Keyboard is a bit sticky.',
        ]);
        $record = MaintenanceRecord::query()->firstOrFail();

        $this->actingAs($controller)->put(route('operations.maintenance.reject', $record), [])->assertSessionHasErrors('rejection_reason');
        $this->actingAs($controller)->put(route('operations.maintenance.reject', $record), [
            'rejection_reason' => 'Clean it with the kit from the office; no repair needed.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $record->fresh()->status);
        $this->assertSame('assigned', $asset->fresh()->status);
        $this->assertSame(1, $employeeUser->notifications()->where('data->title', 'Problem report turned down')->count());
        // After a rejection the employee can report again.
        $this->actingAs($employeeUser)->get(route('employee.dashboard'))->assertOk()->assertSee('data-dialog-open="report-problem"', false);
    }

    public function test_employee_sees_only_the_actions_their_asset_allows(): void
    {
        [$employeeUser, $asset] = $this->employeeWithLaptop();

        $this->actingAs($employeeUser)->get(route('employee.dashboard'))->assertOk()
            ->assertSee('data-fill-asset_id="'.$asset->id.'"', false)->assertSeeText('Report a problem');

        $this->actingAs($employeeUser)->post(route('employee.maintenance.report'), [
            'asset_id' => $asset->id, 'description' => 'Battery drains fast.',
        ]);
        $this->actingAs($employeeUser)->get(route('employee.dashboard'))->assertOk()
            ->assertSeeText('Problem reported')->assertDontSee('data-fill-asset_id="'.$asset->id.'"', false);
    }

    /**
     * @return array{0: User, 1: Asset}
     */
    protected function employeeWithLaptop(): array
    {
        $employeeUser = $this->userWithRole(User::ROLE_EMPLOYEE);
        $employee = Employee::createForUser($employeeUser);
        $asset = $this->laptop(['status' => 'assigned', 'current_employee_id' => $employee->id]);
        AssetAssignment::query()->create(['asset_id' => $asset->id, 'employee_id' => $employee->id, 'assigned_at' => now()->subDay()]);

        return [$employeeUser, $asset];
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
