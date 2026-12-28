<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `early_minutes` tidak pernah diisi sejak presensi tidak lagi memakai
     * toleransi pulang cepat berbasis menit; kolomnya dibuang agar skema bersih.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropColumn('early_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->integer('early_minutes')->default(0);
        });
    }
};
