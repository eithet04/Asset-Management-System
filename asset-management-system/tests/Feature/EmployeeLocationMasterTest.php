<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeLocationMasterTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_employee_code_is_unique_when_editing_and_the_same_code_can_be_retained(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $one = $this->user(User::ROLE_EMPLOYEE);
        $two = $this->user(User::ROLE_EMPLOYEE);
        $profile = Employee::createForUser($one);
        $other = Employee::createForUser($two);
        $payload = ['role_id' => $one->role_id, 'is_active' => true, 'employee_code' => $other->employee_code];
        $this->actingAs($admin)->put(route('admin.users.update', $one), $payload)->assertSessionHasErrors('employee_code');
        $this->assertNotSame($other->employee_code, $profile->fresh()->employee_code);
        $payload['employee_code'] = '  '.strtolower($profile->employee_code).'  ';
        $this->put(route('admin.users.update', $one), $payload)->assertSessionHasNoErrors();
        $this->assertSame($profile->employee_code, $profile->fresh()->employee_code);
    }

    public function test_inactive_employee_preserves_closed_and_active_assignments_and_history_visibility(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $account = $this->user(User::ROLE_EMPLOYEE);
        $employee = Employee::createForUser($account);
        $category = Category::query()->create(['code' => 'HISTORY-MASTER', 'name' => 'History master']);
        $asset = Asset::query()->create(['category_id' => $category->id, 'asset_code' => 'MASTER-1', 'name' => 'Historical asset', 'status' => 'assigned', 'condition' => 'good', 'current_employee_id' => $employee->id]);
        $closed = AssetAssignment::query()->create(['asset_id' => $asset->id, 'employee_id' => $employee->id, 'assigned_at' => now()->subDays(3), 'closed_at' => now()->subDays(2)]);
        $active = AssetAssignment::query()->create(['asset_id' => $asset->id, 'employee_id' => $employee->id, 'assigned_at' => now()->subDay()]);
        $this->actingAs($admin)->put(route('admin.users.update', $account), ['role_id' => $account->role_id, 'is_active' => true, 'employment_status' => 'inactive', 'employee_code' => $employee->employee_code])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $employee->fresh()->employment_status);
        $this->assertSame(2, $employee->assetAssignments()->count());
        $this->assertNotNull($closed->fresh()->closed_at);
        $this->assertNull($active->fresh()->closed_at);
        $this->assertEquals($employee->id, $asset->fresh()->current_employee_id);
        $this->get(route('operations.people'))->assertOk()->assertSeeText($employee->employee_code)->assertSeeText('Inactive');
        $history = $this->get(route('operations.assignments', ['asset_id' => $asset->id]))->assertOk()->assertSeeText($employee->first_name);
        $this->assertCount(2, $history->viewData('assignments'));
        $this->assertFalse($history->viewData('employees')->contains('id', $employee->id));
    }

    public function test_location_master_manages_locations_by_name_without_a_type(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        foreach (['Insein Godown', 'Main Storeroom', 'Head Office', 'Meeting Room 1'] as $name) {
            $this->actingAs($admin)->post(route('admin.locations.store'), ['name' => $name])->assertSessionHasNoErrors();
            $location = Location::query()->where('name', $name)->sole();
            $this->put(route('admin.locations.update', $location), ['name' => 'Updated '.$name, 'is_active' => true])->assertSessionHasNoErrors();
            $this->assertSame('Updated '.$name, $location->fresh()->name);
            $this->get(route('admin.locations'))->assertOk()->assertSeeText('Updated '.$name)
                ->assertDontSee('<th>Type</th>', false)->assertDontSee('name="location_type"', false)
                ->assertDontSee('name="department_id"', false);
            $this->delete(route('admin.locations.destroy', $location))->assertSessionHasNoErrors();
            $this->assertFalse($location->fresh()->is_active);
        }
    }

    public function test_location_department_and_deactivation_require_current_assets_to_be_moved_first(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $department = Department::query()->create(['code' => 'LOC-ONE', 'name' => 'Location one']);
        $otherDepartment = Department::query()->create(['code' => 'LOC-TWO', 'name' => 'Location two']);
        $location = Location::query()->create([
            'code' => 'LOC-ACTIVE-ASSET',
            'name' => 'Active asset storage',
            'department_id' => $department->id,
            'is_active' => true,
        ]);
        $category = Category::query()->create(['code' => 'LOC-ASSET', 'name' => 'Location asset']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_code' => 'LOC-ASSET-1',
            'name' => 'Stored asset',
            'status' => 'assigned',
        ]);
        AssetAssignment::query()->create([
            'asset_id' => $asset->id,
            'location_id' => $location->id,
            'assignment_type' => 'location',
            'assigned_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->put(route('admin.locations.update', $location), [
            'name' => 'Renamed asset storage',
            'is_active' => true,
        ])->assertSessionHasNoErrors();
        $this->assertSame($department->id, $location->fresh()->department_id);

        $this->actingAs($admin)->put(route('admin.locations.update', $location), [
            'name' => $location->fresh()->name,
            'department_id' => $otherDepartment->id,
            'is_active' => true,
        ])->assertSessionHasErrors('department_id');
        $this->delete(route('admin.locations.destroy', $location))->assertSessionHasErrors('is_active');

        $this->assertSame($department->id, $location->fresh()->department_id);
        $this->assertTrue($location->fresh()->is_active);
        $this->assertSame($location->id, $asset->fresh()->location_id);
    }

    public function test_employee_department_cannot_change_while_an_asset_is_currently_assigned(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $employeeUser = $this->user(User::ROLE_EMPLOYEE);
        $firstDepartment = Department::query()->create(['code' => 'EMP-DEP-1', 'name' => 'First team']);
        $secondDepartment = Department::query()->create(['code' => 'EMP-DEP-2', 'name' => 'Second team']);
        $employee = Employee::createForUser($employeeUser);
        $employee->update(['department_id' => $firstDepartment->id]);
        $category = Category::query()->create(['code' => 'EMP-DEP-ASSET', 'name' => 'Department asset']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'EMP-DEP-ASSET-1',
            'name' => 'Assigned department asset',
            'status' => 'assigned',
            'current_employee_id' => $employee->id,
        ]);
        AssetAssignment::query()->create([
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'assigned_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->put(route('admin.users.update', $employeeUser), [
            'role_id' => $employeeUser->role_id,
            'is_active' => true,
            'department_id' => $secondDepartment->id,
        ])->assertSessionHasErrors('department_id');

        $this->assertSame($firstDepartment->id, $employee->fresh()->department_id);
        $this->assertSame($employee->id, $asset->fresh()->current_employee_id);
    }

    public function test_department_cannot_be_deactivated_while_active_employees_reference_it(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $employeeUser = $this->user(User::ROLE_EMPLOYEE);
        $department = Department::query()->create(['code' => 'ACTIVE-DEPT', 'name' => 'Active department']);
        $employee = Employee::createForUser($employeeUser);
        $employee->update(['department_id' => $department->id]);

        $this->actingAs($admin)->delete(route('admin.departments.destroy', $department))
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($department->fresh()->is_active);
        $this->assertSame($department->id, $employee->fresh()->department_id);
    }
}
