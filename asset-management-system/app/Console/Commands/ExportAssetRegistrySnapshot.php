<?php

namespace App\Console\Commands;

use App\Models\Asset;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('assets:export-seed-data')]
#[Description('Refresh the Git-tracked asset seeder data from the configured database')]
class ExportAssetRegistrySnapshot extends Command
{
    public function handle(): int
    {
        $assets = Asset::query()
            ->with(['category', 'location', 'currentEmployee.department'])
            ->orderBy('asset_code')
            ->get();

        if ($assets->isEmpty()) {
            $this->error('No assets were found. The existing asset snapshot was left unchanged.');

            return self::FAILURE;
        }

        $data = [
            'categories' => $assets->pluck('category')->filter()->unique('id')->map(fn ($row) => [
                'code' => $row->code,
                'name' => $row->name,
                'description' => $row->description,
                'is_active' => $row->is_active,
            ])->values(),
            'locations' => $assets->pluck('location')->filter()->unique('id')->map(fn ($row) => [
                'code' => $row->code,
                'name' => $row->name,
                'location_type' => $row->location_type,
                'description' => $row->description,
                'is_active' => $row->is_active,
            ])->values(),
            'employees' => $assets->pluck('currentEmployee')->filter()->unique('employee_code')->map(fn ($row) => [
                'employee_code' => $row->employee_code,
                'first_name' => $row->first_name,
                'last_name' => $row->last_name,
                'employment_status' => $row->employment_status,
                'department' => $row->department ? [
                    'code' => $row->department->code,
                    'name' => $row->department->name,
                ] : null,
            ])->values(),
            'assets' => $assets->map(fn ($row) => [
                'asset_code' => $row->asset_code,
                'name' => $row->name,
                'category_code' => $row->category?->code,
                'location_code' => $row->location?->code,
                'location_name' => $row->location?->name,
                'current_employee_code' => $row->currentEmployee?->employee_code,
                'brand' => $row->brand,
                'model' => $row->model,
                'serial_number' => $row->serial_number,
                'purchase_date' => $row->purchase_date?->format('Y-m-d'),
                'purchase_cost' => $row->purchase_cost,
                'warranty_expiry_date' => $row->warranty_expiry_date?->format('Y-m-d'),
                'condition' => $row->condition,
                'status' => $row->status,
                'description' => $row->description,
            ])->values(),
        ];

        $path = database_path('seeders/asset-registry.json');
        $written = file_put_contents(
            $path,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR).PHP_EOL,
            LOCK_EX,
        );

        if ($written === false) {
            $this->error('Could not write the asset snapshot.');

            return self::FAILURE;
        }

        $this->info("Exported {$assets->count()} asset records to database/seeders/asset-registry.json.");
        $this->line('Review the snapshot, then commit and push it to share the records.');

        return self::SUCCESS;
    }
}
