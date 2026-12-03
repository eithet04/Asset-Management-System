<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('asset_activities')->where('action_type', 'like', 'warranty%')
            ->orWhereIn('reference_type', ['asset_warranties', 'warranty_claims'])->delete();
        DB::table('audit_logs')->whereIn('subject_type', ['App\\Models\\AssetWarranty', 'App\\Models\\WarrantyClaim'])
            ->orWhere('module', 'warranties')->orWhere('route_name', 'like', 'operations.warranties%')->delete();
        DB::table('notifications')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                $data = json_decode($row->data, true);
                if (str_starts_with($data['kind'] ?? '', 'warranty')) {
                    DB::table('notifications')->where('id', $row->id)->delete();
                }
            }
        });
        // Remove obsolete warranty fields from otherwise unrelated audit history.
        DB::table('audit_logs')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                $updates = [];
                foreach (['changes', 'details'] as $column) {
                    $data = json_decode($row->{$column} ?? 'null', true);
                    if (is_array($data)) {
                        $clean = $this->withoutWarrantyFields($data);
                        if ($clean !== $data) $updates[$column] = json_encode($clean, JSON_THROW_ON_ERROR);
                    }
                }
                if ($updates !== []) DB::table('audit_logs')->where('id', $row->id)->update($updates);
            }
        });
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('asset_warranties');
        foreach (['assets', 'asset_purchase_records'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('warranty_expiry_date'));
        }
    }

    private function withoutWarrantyFields(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array($key, ['warranty_expiry_date', 'warranty_id', 'asset_warranty_id'], true)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = $this->withoutWarrantyFields($value);
            }
        }
        return $data;
    }

    public function down(): void
    {
        // Restore the schema only; deleted warranty records cannot be recovered by rollback.
        foreach (['assets', 'asset_purchase_records'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->date('warranty_expiry_date')->nullable());
        }
        Schema::create('asset_warranties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider');
            $table->date('starts_at');
            $table->date('expires_at')->index();
            $table->string('document_path')->nullable();
            $table->json('reminder_days_sent')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_warranty_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('claim_reference')->nullable();
            $table->text('description');
            $table->date('submitted_at');
            $table->string('status')->default('submitted')->index();
            $table->text('resolution')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

    }
};
