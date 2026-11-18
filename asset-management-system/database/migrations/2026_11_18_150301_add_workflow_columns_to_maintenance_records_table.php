<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 10 maintenance flow: someone reports a problem ("reported"), Admin or the
 * Asset Controller sends it to IT ("requested", sent_* filled) or turns it down
 * ("rejected", with a reason), IT repairs it and sends it back ("completed").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dateTime('sent_to_it_at')->nullable()->after('reported_at');
            $table->foreignId('sent_by_user_id')->nullable()->after('sent_to_it_at')->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable()->after('outcome');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sent_by_user_id');
            $table->dropColumn(['sent_to_it_at', 'rejection_reason']);
        });
    }
};
