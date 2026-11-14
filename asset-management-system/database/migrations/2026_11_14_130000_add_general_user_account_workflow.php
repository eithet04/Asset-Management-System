<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('account_status')->default('active')->index();
            $table->text('rejection_message')->nullable();
            $table->string('profile_photo_path')->nullable();
        });

        DB::table('users')->where('is_active', false)->update(['account_status' => 'inactive']);
        DB::table('roles')->updateOrInsert(
            ['slug' => 'user'],
            ['name' => 'General User', 'description' => 'New account awaiting administrator review.', 'updated_at' => now(), 'created_at' => now()],
        );
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['account_status']);
            $table->dropColumn(['account_status', 'rejection_message', 'profile_photo_path']);
        });

        DB::table('roles')->where('slug', 'user')
            ->whereNotIn('id', DB::table('users')->select('role_id')->whereNotNull('role_id'))
            ->delete();
    }
};
