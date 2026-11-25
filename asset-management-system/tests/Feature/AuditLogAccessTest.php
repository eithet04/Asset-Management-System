<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLogAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_technician_can_view_logs_for_it_assets(): void
    {
        $technician = $this->createTechnicianWithAssetLog();

        $this->actingAs($technician)->get(route('audit-logs'))
            ->assertOk()
            ->assertSeeText('IT audit PostgreSQL comparison regression.');
    }

    public function test_it_technician_can_view_it_asset_audit_logs_on_postgresql(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('This regression test requires PostgreSQL.');
        }

        $technician = $this->createTechnicianWithAssetLog();

        $this->actingAs($technician)->get(route('audit-logs'))
            ->assertOk()
            ->assertSeeText('IT audit PostgreSQL comparison regression.');
    }

    private function createTechnicianWithAssetLog(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => User::ROLE_IT_TECHNICIAN],
            ['name' => 'IT Technician'],
        );
        $technician = User::factory()->create(['role_id' => $role->id]);
        $category = Category::query()->create(['code' => 'LAPTOP', 'name' => 'Laptop']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => 'PG-AUDIT-001',
            'name' => 'IT audit test laptop',
            'status' => 'available',
            'condition' => 'good',
        ]);
        AuditLog::query()->create([
            'actor_user_id' => $technician->id,
            'actor_name' => $technician->name,
            'actor_email' => $technician->email,
            'actor_role' => User::ROLE_IT_TECHNICIAN,
            'module' => 'assets',
            'action' => 'updated',
            'result' => 'success',
            'subject_type' => $asset->getMorphClass(),
            'subject_id' => (string) $asset->id,
            'subject_label' => $asset->asset_code,
            'description' => 'IT audit PostgreSQL comparison regression.',
            'created_at' => now(),
        ]);

        return $technician;
    }
}
