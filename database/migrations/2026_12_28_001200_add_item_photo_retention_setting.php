<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Retensi foto bukti barang dipisah dari retensi foto presensi agar
     * lampiran nota/foto barang tidak terhapus secepat foto selfie.
     */
    public function up(): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'item_photo_retention_months'],
            ['value' => '12', 'group' => 'number', 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'item_photo_retention_months')->delete();
    }
};
