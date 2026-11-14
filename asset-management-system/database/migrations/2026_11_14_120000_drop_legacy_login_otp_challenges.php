<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('login_otp_challenges');
    }

    public function down(): void
    {
        if (! Schema::hasTable('login_otp_challenges')) {
            Schema::create('login_otp_challenges', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('otp_hash');
                $table->timestamp('expires_at');
                $table->timestamp('sent_at');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'expires_at']);
            });
        }
    }
};
