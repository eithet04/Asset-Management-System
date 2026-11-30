<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Category;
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
                ->assertDontSee('<th>Type</th>', false)->assertDontSee('name="location_type"', false);
            $this->delete(route('admin.locations.destroy', $location))->assertSessionHasNoErrors();
            $this->assertFalse($location->fresh()->is_active);
        }
    }
}
