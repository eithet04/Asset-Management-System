<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->updateOrInsert(
            ['slug' => 'finance_officer'],
            [
                'name' => 'Finance Officer',
                'description' => 'Create, edit and view purchase records, including supplier and purchase order details.',
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        DB::table('roles')->where('slug', 'finance_officer')
            ->whereNotIn('id', DB::table('users')->select('role_id')->whereNotNull('role_id'))
            ->delete();
    }
};
