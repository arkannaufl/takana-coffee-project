<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Presensi tanpa auto-checkout: penanda checkout otomatis tidak dipakai lagi.
        Schema::table('attendances', function (Blueprint $table): void {
            $table->renameColumn('balance_days', 'quota_days_used');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropColumn('is_auto_checkout');
        });

        // Kunci setting baru; presensi kini memakai satu batas telat check-in dan
        // satu batas alasan checkout, keduanya dapat diubah admin/manager ops.
        $keys = [
            'late_tolerance_minutes' => ['checkin_late_limit_minutes', '30', 'number'],
            'auto_checkout_grace_minutes' => ['checkout_reason_grace_minutes', '30', 'number'],
        ];

        foreach ($keys as $lama => [$baru, $nilai, $grup]) {
            $row = DB::table('settings')->where('key', $lama)->first();

            if ($row !== null) {
                DB::table('settings')->where('key', $lama)->update(['key' => $baru, 'value' => $nilai]);
            } else {
                DB::table('settings')->updateOrInsert(
                    ['key' => $baru],
                    ['value' => $nilai, 'group' => $grup, 'created_at' => now(), 'updated_at' => now()],
                );
            }
        }

        DB::table('settings')->where('key', 'early_tolerance_minutes')->delete();

        DB::table('settings')->updateOrInsert(
            ['key' => 'checkout_max_days'],
            ['value' => '7', 'group' => 'number', 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->renameColumn('quota_days_used', 'balance_days');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->boolean('is_auto_checkout')->default(false);
        });

        DB::table('settings')->where('key', 'checkout_max_days')->delete();
        DB::table('settings')->where('key', 'checkin_late_limit_minutes')->update(['key' => 'late_tolerance_minutes']);
        DB::table('settings')->where('key', 'checkout_reason_grace_minutes')->update(['key' => 'auto_checkout_grace_minutes']);
        DB::table('settings')->updateOrInsert(
            ['key' => 'early_tolerance_minutes'],
            ['value' => '5', 'group' => 'number', 'created_at' => now(), 'updated_at' => now()],
        );
    }
};
