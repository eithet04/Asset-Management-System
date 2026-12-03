<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Brand;
use App\Models\CatalogItem;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeds the shared asset registry snapshot exported from the owner's database.
 * Rows are keyed by stable codes so running the seeder more than once updates
 * the snapshot records instead of creating duplicates.
 */
class AssetRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/asset-registry.json');
        $contents = is_file($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            throw new RuntimeException('The shared asset snapshot file is missing.');
        }

        $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        $categoryIds = [];
        foreach ($data['categories'] as $row) {
            $category = Category::query()->where('code', $row['code'])->first()
                ?? Category::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($row['name'])])->first();

            if (! $category) {
                $category = new Category;
            }

            $category->fill([
                'code' => $category->exists ? $category->code : $row['code'],
                'name' => $row['name'],
                'description' => $row['description'],
                'is_active' => $row['is_active'],
            ])->save();

            $categoryIds[$row['code']] = $category->id;
        }

        $locationIds = [];
        foreach ($data['locations'] as $row) {
            $location = filled($row['code'] ?? null)
                ? Location::query()->where('code', $row['code'])->first()
                : null;
            $location ??= Location::query()->where('name', $row['name'])->first();
            $location ??= new Location;

            $location->fill([
                'code' => $location->exists ? $location->code : $row['code'],
                'name' => $row['name'],
                'location_type' => $row['location_type'],
                'description' => $row['description'],
                'is_active' => $row['is_active'],
            ])->save();

            $locationIds[$this->locationKey($row)] = $location->id;
        }

        $employeeIds = [];
        foreach ($data['employees'] as $row) {
            $departmentId = null;
            if ($row['department']) {
                $department = Department::query()->updateOrCreate(
                    ['code' => $row['department']['code']],
                    ['name' => $row['department']['name'], 'is_active' => true],
                );
                $departmentId = $department->id;
            }

            $employee = Employee::query()->firstOrNew(['employee_code' => $row['employee_code']]);
            $employee->fill([
                'department_id' => $departmentId,
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'employment_status' => $row['employment_status'],
            ])->save();

            $employeeIds[$row['employee_code']] = $employee->id;
        }

        foreach ($data['assets'] as $row) {
            $locationKey = $row['location_code']
                ? 'code:'.$row['location_code']
                : ($row['location_name'] ? 'name:'.$row['location_name'] : null);
            $brandId = filled($row['brand'])
                ? Brand::query()->firstOrCreate(
                    ['normalized_name' => Brand::normalize($row['brand'])],
                    ['name' => trim($row['brand']), 'is_active' => true],
                )->id
                : null;
            $catalogItem = CatalogItem::resolve($categoryIds[$row['category_code']], $row['name'], $brandId, $row['model']);

            $asset = Asset::query()->updateOrCreate(
                ['asset_code' => $row['asset_code']],
                [
                    'category_id' => $categoryIds[$row['category_code']],
                    'catalog_item_id' => $catalogItem->id,
                    'location_id' => ! $row['current_employee_code'] && $locationKey ? ($locationIds[$locationKey] ?? null) : null,
                    'current_employee_id' => $row['current_employee_code']
                        ? ($employeeIds[$row['current_employee_code']] ?? null)
                        : null,
                    'serial_number' => $row['serial_number'],
                    'purchase_date' => $row['purchase_date'],
                    'purchase_cost' => $row['purchase_cost'],
                    'warranty_expiry_date' => $row['warranty_expiry_date'],
                    'condition' => $row['condition'],
                    'status' => $row['status'],
                    'description' => $row['description'],
                ],
            );
            if ($asset->status === 'assigned' && ($asset->current_employee_id || $asset->location_id)
                && ! $asset->assignments()->whereNull('closed_at')->exists()) {
                $asset->assignments()->create([
                    'employee_id' => $asset->current_employee_id,
                    'location_id' => $asset->current_employee_id ? null : $asset->location_id,
                    'assignment_type' => $asset->current_employee_id ? 'employee' : 'location',
                    'source_action' => 'INITIAL_ASSIGNMENT',
                    'assigned_at' => now(), 'remarks' => 'Initial seeded assignment.',
                ]);
            }
        }
    }

    private function locationKey(array $row): string
    {
        return filled($row['code'] ?? null) ? 'code:'.$row['code'] : 'name:'.$row['name'];
    }
}
