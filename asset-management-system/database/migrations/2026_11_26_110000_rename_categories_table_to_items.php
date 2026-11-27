<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories') && ! Schema::hasTable('items')) {
            Schema::rename('categories', 'items');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('items') && ! Schema::hasTable('categories')) {
            Schema::rename('items', 'categories');
        }
    }
};
