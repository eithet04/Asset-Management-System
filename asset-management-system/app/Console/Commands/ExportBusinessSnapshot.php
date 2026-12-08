<?php

namespace App\Console\Commands;

use Database\Seeders\BusinessSnapshotSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

#[Signature('business:export-seed-data')]
#[Description('Export the current business tables to a private, restorable seed snapshot')]
class ExportBusinessSnapshot extends Command
{
    public function handle(): int
    {
        foreach (BusinessSnapshotSeeder::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $this->error("Missing migrated table: {$table}.");

                return self::FAILURE;
            }
        }

        $tables = DB::transaction(function (): array {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            }

            $tables = [];
            foreach (BusinessSnapshotSeeder::TABLES as $table) {
                $tables[$table] = DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all();
            }

            return $tables;
        });

        $path = database_path('seeders/business-snapshot.json');
        $contents = json_encode(['version' => 1, 'tables' => $tables],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR).PHP_EOL;
        $temporary = $path.'.tmp';
        if (file_put_contents($temporary, $contents, LOCK_EX) === false || ! rename($temporary, $path)) {
            throw new RuntimeException('Could not write the business snapshot.');
        }

        $this->info('Exported '.array_sum(array_map('count', $tables)).' real records from '.count($tables).' business tables.');
        $this->line('The snapshot is ignored by Git because it contains user and audit data.');

        return self::SUCCESS;
    }
}
