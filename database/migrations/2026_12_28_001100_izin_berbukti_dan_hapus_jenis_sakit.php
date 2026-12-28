<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jenis "sakit" dihapus (sakit masuk kategori izin) dan lampiran pengajuan
     * menjadi bukti umum: jenis lampiran `surat_dokter` diganti `bukti_izin`.
     * Setting kuota lama diganti setting izin berbukti.
     */
    public function up(): void
    {
        DB::table('leave_requests')->where('type', 'sakit')->update(['type' => 'izin']);
        DB::table('attendances')->where('status', 'sakit')->update(['status' => 'izin']);
        DB::table('attachments')->where('kind', 'surat_dokter')->update(['kind' => 'bukti_izin']);

        DB::table('settings')->where('key', 'sick_without_letter_cuts_balance')->delete();
        DB::table('settings')->updateOrInsert(
            ['key' => 'izin_with_attachment_exempts_quota'],
            ['value' => '1', 'group' => 'bool', 'created_at' => now(), 'updated_at' => now()],
        );

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE leave_requests MODIFY type ENUM('cuti','izin') NOT NULL");
            DB::statement("ALTER TABLE attendances MODIFY status ENUM('hadir','terlambat','pulang_cepat','alpha','izin','cuti') NOT NULL DEFAULT 'hadir'");
            DB::statement("ALTER TABLE attachments MODIFY kind ENUM('selfie','nota','foto_barang','bukti_transfer','bukti_izin') NOT NULL");
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('leave_requests', fn (Blueprint $table) => $table->enum('type', ['cuti', 'izin'])->change());
            Schema::table('attendances', fn (Blueprint $table) => $table->enum('status', ['hadir', 'terlambat', 'pulang_cepat', 'alpha', 'izin', 'cuti'])->default('hadir')->change());
            Schema::table('attachments', fn (Blueprint $table) => $table->enum('kind', ['selfie', 'nota', 'foto_barang', 'bukti_transfer', 'bukti_izin'])->change());
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE leave_requests MODIFY type ENUM('cuti','izin','sakit') NOT NULL");
            DB::statement("ALTER TABLE attendances MODIFY status ENUM('hadir','terlambat','pulang_cepat','alpha','izin','cuti','sakit') NOT NULL DEFAULT 'hadir'");
            DB::statement("ALTER TABLE attachments MODIFY kind ENUM('selfie','nota','foto_barang','bukti_transfer','surat_dokter') NOT NULL");
        }

        DB::table('attachments')->where('kind', 'bukti_izin')->update(['kind' => 'surat_dokter']);
        DB::table('settings')->where('key', 'izin_with_attachment_exempts_quota')->delete();
        DB::table('settings')->updateOrInsert(
            ['key' => 'sick_without_letter_cuts_balance'],
            ['value' => '1', 'group' => 'bool', 'created_at' => now(), 'updated_at' => now()],
        );
    }
};
