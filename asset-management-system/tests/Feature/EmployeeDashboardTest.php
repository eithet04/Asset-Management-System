<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetRequest;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmployeeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_sees_their_self_service_dashboard(): void
    {
        $employee = $this->createUserWithRole(User::ROLE_EMPLOYEE);

        $response = $this->actingAs($employee)->get(route('employee.dashboard'));

        $response->assertOk();
        $response->assertViewIs('employee.dashboard');
        $response->assertSeeText('My assigned assets');
        $response->assertSeeText('Admin or Asset Controller review');
        $response->assertDontSeeText('Admin view');
        $response->assertDontSeeText('Manager view');
        $response->assertDontSeeText('Need a hand?');
    }

    public static function privilegedDashboardRoutes(): array
    {
        return [
            'admin dashboard' => ['admin.dashboard'],
            'manager dashboard' => ['manager.dashboard'],
            'asset controller dashboard' => ['asset-controller.dashboard'],
        ];
    }

    #[DataProvider('privilegedDashboardRoutes')]
    public function test_employee_is_forbidden_from_privileged_dashboards(string $routeName): void
    {
        $employee = $this->createUserWithRole(User::ROLE_EMPLOYEE);

        $response = $this->actingAs($employee)->get(route($routeName));

        $response->assertForbidden();
    }

    public function test_guest_is_redirected_to_sign_in_from_employee_dashboard(): void
    {
        $response = $this->get(route('employee.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_employee_can_request_available_asset_and_only_sees_their_assets(): void
    {
        $employee = $this->createUserWithRole(User::ROLE_EMPLOYEE);
        $otherEmployee = $this->createUserWithRole(User::ROLE_EMPLOYEE);
        $category = Category::query()->create(['code' => 'LAPTOP', 'name' => 'Laptop']);
        $profile = Employee::createForUser($employee);
        $otherProfile = Employee::createForUser($otherEmployee);
        $ownAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'EMP-OWN-1',
            'name' => 'Assigned laptop',
            'status' => 'assigned',
            'current_employee_id' => $profile->id,
        ]);
        AssetAssignment::query()->create([
            'asset_id' => $ownAsset->id,
            'employee_id' => $profile->id,
            'assigned_at' => now(),
        ]);
        Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'EMP-OTHER-1',
            'name' => 'Other employee laptop',
            'status' => 'assigned',
            'current_employee_id' => $otherProfile->id,
        ]);
        $this->actingAs($employee)->get(route('employee.dashboard'))
            ->assertOk()->assertSeeText('EMP-OWN-1')->assertDontSeeText('EMP-OTHER-1')
            ->assertSeeText('Admin or the Asset Controller reviews your request.');

        $this->actingAs($employee)->post(route('employee.requests.store'), [
            'category_id' => $category->id,
            'requested_asset' => 'Portable monitor',
            'business_reason' => 'A monitor is required for daily reporting.',
            'additional_remarks' => 'Please include a docking cable.',
        ])->assertRedirect(route('employee.requests'));

        $this->assertDatabaseHas('asset_requests', [
            'requester_user_id' => $employee->id,
            'category_id' => $category->id,
            'status' => 'pending',
            'business_reason' => "Requested asset: Portable monitor\n\nA monitor is required for daily reporting.\n\nAdditional remarks: Please include a docking cable.",
        ]);
        $this->assertSame(1, AssetRequest::query()->where('requester_user_id', $employee->id)->count());
    }

    public function test_employee_return_request_is_limited_to_their_current_assignment(): void
    {
        $employee = $this->createUserWithRole(User::ROLE_EMPLOYEE);
        $otherEmployee = $this->createUserWithRole(User::ROLE_EMPLOYEE);
        $manager = $this->createUserWithRole(User::ROLE_MANAGER);
        $category = Category::query()->create(['code' => 'PHONE', 'name' => 'Phone']);
        $profile = Employee::createForUser($employee);
        $otherProfile = Employee::createForUser($otherEmployee);
        $ownAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'EMP-RETURN-1',
            'name' => 'Assigned phone',
            'status' => 'assigned',
            'current_employee_id' => $profile->id,
        ]);
        $ownAssignment = AssetAssignment::query()->create([
            'asset_id' => $ownAsset->id,
            'employee_id' => $profile->id,
            'assigned_at' => now(),
        ]);
        $otherAsset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'EMP-RETURN-2',
            'name' => 'Other assigned phone',
            'status' => 'assigned',
            'current_employee_id' => $otherProfile->id,
        ]);
        $otherAssignment = AssetAssignment::query()->create([
            'asset_id' => $otherAsset->id,
            'employee_id' => $otherProfile->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($employee)->post(route('employee.returns.store'), [
            'assignment_id' => $ownAssignment->id,
            'reason_type' => 'no_longer_needed',
            'return_reason' => 'My role changed and I no longer need this phone.',
        ])->assertRedirect(route('employee.dashboard'));
        $this->assertSame(1, $employee->notifications()->where('data->kind', 'asset_return_request')->count());
        $this->assertSame(1, $manager->notifications()->where('data->kind', 'asset_return_request')->count());
        $this->assertDatabaseHas('assets', ['id' => $ownAsset->id, 'status' => 'assigned']);

        $this->actingAs($employee)->post(route('employee.returns.store'), [
            'assignment_id' => $otherAssignment->id,
            'reason_type' => 'no_longer_needed',
            'return_reason' => 'I want to return this phone.',
        ])->assertNotFound();
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => ucfirst($slug)],
        );

        return User::factory()->create(['role_id' => $role->id]);
    }
}
