<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasAccountStatus = Schema::hasColumn('users', 'account_status');
        $hasRejectionMessage = Schema::hasColumn('users', 'rejection_message');

        if ($hasAccountStatus || $hasRejectionMessage) {
            Schema::table('users', function (Blueprint $table) use ($hasAccountStatus, $hasRejectionMessage): void {
                if ($hasAccountStatus) {
                    $table->dropIndex(['account_status']);
                }

                $columns = array_filter([
                    $hasAccountStatus ? 'account_status' : null,
                    $hasRejectionMessage ? 'rejection_message' : null,
                ]);
                $table->dropColumn($columns);
            });
        }

        $generalUserRoleId = DB::table('roles')->where('slug', 'user')->value('id');
        if ($generalUserRoleId !== null) {
            DB::table('users')->where('role_id', $generalUserRoleId)->update(['role_id' => null]);
            DB::table('roles')->where('id', $generalUserRoleId)->delete();
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'account_status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('account_status')->default('active')->index();
            });
        }
        if (! Schema::hasColumn('users', 'rejection_message')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->text('rejection_message')->nullable();
            });
        }

        DB::table('roles')->updateOrInsert(
            ['slug' => 'user'],
            [
                'name' => 'General User',
                'description' => 'New account awaiting administrator review.',
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
    }
};
