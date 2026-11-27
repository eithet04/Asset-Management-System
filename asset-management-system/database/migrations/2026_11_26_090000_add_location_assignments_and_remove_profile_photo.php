<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('asset_assignments', 'assignment_type')) {
            Schema::table('asset_assignments', function (Blueprint $table): void {
                $table->string('assignment_type')->default('employee')->after('employee_id');
                $table->foreignId('location_id')->nullable()->after('assignment_type')->constrained()->nullOnDelete();
                $table->foreignId('employee_id')->nullable()->change();
            });
        }

        if (Schema::hasColumn('users', 'profile_photo_path')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('profile_photo_path');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'profile_photo_path')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('profile_photo_path')->nullable();
            });
        }
        if (Schema::hasColumn('asset_assignments', 'location_id')) {
            Schema::table('asset_assignments', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('location_id');
                $table->dropColumn('assignment_type');
                $table->foreignId('employee_id')->nullable(false)->change();
            });
        }
    }
};
