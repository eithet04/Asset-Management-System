<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetReturnRequest;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 8: an employee returns a broken asset straight to the Asset Controller,
 * who can check it himself or send it to IT.
 */
class BrokenAssetFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_return_request_is_saved_and_shown_to_the_asset_controller(): void
    {
        [$employeeUser, $assignment] = $this->assignedLaptop();
        $controller = $this->userWithRole(User::ROLE_ASSET_CONTROLLER);

        $this->actingAs($employeeUser)->post(route('employee.returns.store'), [
            'assignment_id' => $assignment->id,
            'reason_type' => 'damaged',
            'return_reason' => 'Screen cracked and it will not boot.',
        ])->assertRedirect(route('employee.dashboard'));

        $this->assertDatabaseHas('asset_return_requests', [
            'asset_assignment_id' => $assignment->id,
            'reason_type' => 'damaged',
            'status' => 'pending',
        ]);
        $notification = $controller->notifications()->where('data->kind', 'asset_return_request')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Screen cracked', $notification->data['message']);

        $this->actingAs($employeeUser)->get(route('employee.dashboard'))
            ->assertOk()->assertSeeText('Return requested')->assertSeeText('Cancel request');

        $this->actingAs($controller)->get(route('operations.assignments'))
            ->assertOk()->assertSeeText('Damaged or broken')->assertSeeText('Screen cracked and it will not boot.')
            ->assertSeeText('Receive return');
    }

    public function test_employee_cannot_send_a_second_return_request_for_the_same_asset(): void
    {
        [$employeeUser, $assignment] = $this->assignedLaptop();
        $payload = ['assignment_id' => $assignment->id, 'reason_type' => 'no_longer_needed', 'return_reason' => 'I moved to a new role.'];

        $this->actingAs($employeeUser)->post(route('employee.returns.store'), $payload);
        $this->actingAs($employeeUser)->from(route('employee.dashboard'))
            ->post(route('employee.returns.store'), $payload)
            ->assertRedirect(route('employee.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame(1, AssetReturnRequest::query()->count());
    }

    public function test_employee_can_cancel_a_pending_return_request(): void
    {
        [$employeeUser, $assignment] = $this->assignedLaptop();
        $this->actingAs($employeeUser)->post(route('employee.returns.store'), [
            'assignment_id' => $assignment->id, 'reason_type' => 'other', 'return_reason' => 'Changed my mind later.',
        ]);
        $returnRequest = AssetReturnRequest::query()->firstOrFail();

        $this->actingAs($this->userWithRole(User::ROLE_EMPLOYEE))
            ->post(route('employee.returns.cancel', $returnRequest))->assertForbidden();
        $this->actingAs($employeeUser)->post(route('employee.returns.cancel', $returnRequest))
            ->assertRedirect(route('employee.dashboard'));

        $this->assertSame('cancelled', $returnRequest->fresh()->status);
    }

    public function test_recording_the_return_marks_the_request_received_and_undo_reopens_it(): void
    {
        [$employeeUser, $assignment] = $this->assignedLaptop();
        $controller = $this->userWithRole(User::ROLE_ASSET_CONTROLLER);
        $this->actingAs($employeeUser)->post(route('employee.returns.store'), [
            'assignment_id' => $assignment->id, 'reason_type' => 'no_longer_needed', 'return_reason' => 'Project finished.',
        ]);

        $this->actingAs($controller)->post(route('operations.returns.store', $assignment), [
            'returned_at' => now()->toDateTimeString(),
            'returned_condition' => 'good',
            'next_status' => 'available',
        ])->assertSessionHasNoErrors();

        $returnRequest = AssetReturnRequest::query()->firstOrFail();
        $this->assertSame('received', $returnRequest->status);
        $this->assertNotNull($returnRequest->asset_return_id);

        $this->actingAs($controller)->delete(route('operations.records.destroy', ['type' => 'return', 'record' => $returnRequest->asset_return_id]));
        $this->assertSame('pending', $returnRequest->fresh()->status);
    }

    public function test_transfer_cancels_a_pending_return_request(): void
    {
        [$employeeUser, $assignment] = $this->assignedLaptop();
        $this->actingAs($employeeUser)->post(route('employee.returns.store'), [
            'assignment_id' => $assignment->id, 'reason_type' => 'no_longer_needed', 'return_reason' => 'Give it to my colleague.',
        ]);
        $colleague = Employee::createForUser($this->userWithRole(User::ROLE_EMPLOYEE));

        $this->actingAs($this->userWithRole(User::ROLE_ASSET_CONTROLLER))->post(route('operations.transfers.store'), [
            'asset_id' => $assignment->asset_id,
            'to_employee_id' => $colleague->id,
            'transferred_at' => now()->toDateTimeString(),
            'reason' => 'Handed over to a colleague.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('cancelled', AssetReturnRequest::query()->firstOrFail()->status);
    }

    /**
     * An employee who holds a laptop through an open assignment.
     *
     * @return array{0: User, 1: AssetAssignment}
     */
    protected function assignedLaptop(): array
    {
        $employeeUser = $this->userWithRole(User::ROLE_EMPLOYEE);
        $employee = Employee::createForUser($employeeUser);
        $category = Category::query()->firstOrCreate(['code' => 'LAPTOP'], ['name' => 'Laptop']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'BRK-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => 'Test laptop',
            'status' => 'assigned',
            'condition' => 'good',
            'current_employee_id' => $employee->id,
        ]);
        $assignment = AssetAssignment::query()->create([
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'assigned_at' => now()->subDay(),
        ]);

        return [$employeeUser, $assignment];
    }

    protected function userWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
