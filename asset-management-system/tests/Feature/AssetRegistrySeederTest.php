<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The seeder loads the shared asset snapshot (database/seeders/asset-registry.json).
 * The counts come from the file itself, so updating the snapshot with
 * `php artisan assets:export-seed-data` does not break these tests.
 */
class AssetRegistrySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_loads_the_shared_snapshot_and_can_be_repeated(): void
    {
        $snapshot = $this->snapshot();
        $firstAsset = $snapshot['assets'][0];

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('assets', count($snapshot['assets']));
        $this->assertDatabaseCount('locations', count($snapshot['locations']));
        $this->assertDatabaseHas('assets', [
            'asset_code' => $firstAsset['asset_code'],
            'serial_number' => $firstAsset['serial_number'],
            'status' => $firstAsset['status'],
        ]);
        $this->assertSame($firstAsset['name'], Asset::query()->where('asset_code', $firstAsset['asset_code'])->firstOrFail()->name);

        $admin = User::factory()->create([
            'role_id' => Role::query()->where('slug', User::ROLE_ADMIN)->firstOrFail()->id,
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->get(route('operations.assets'))
            ->assertOk()
            ->assertSeeText($firstAsset['asset_code']);
    }

    public function test_database_seeder_loads_the_same_snapshot_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('assets', count($this->snapshot()['assets']));
    }

    /**
     * @return array{categories: list<array<string, mixed>>, locations: list<array<string, mixed>>, employees: list<array<string, mixed>>, assets: list<array<string, mixed>>}
     */
    private function snapshot(): array
    {
        return json_decode((string) file_get_contents(database_path('seeders/asset-registry.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
