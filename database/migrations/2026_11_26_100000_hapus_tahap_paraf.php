<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Tahap paraf (pemeriksaan berjenjang) dihapus. Alurnya kini: Admin UPA mengisi kartu, lalu kartu dan
 * laporan langsung Selesai dan masuk Rekap.
 * Data lama yang masih berstatus "diperiksa" (Verifikasi Hasil) dijadikan Selesai. Tabel pemeriksaan
 * tidak dihapus supaya riwayat paraf lama tetap tersimpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $laporan = DB::table('laporan_kerusakan')->where('status', 'diperiksa')->get(['id', 'selesai_at']);
            foreach ($laporan as $l) {
                DB::table('laporan_kerusakan')->where('id', $l->id)->update(['status' => 'selesai', 'selesai_at' => $l->selesai_at ?? now()]);
                DB::table('riwayat_status')->insert([
                    'laporan_kerusakan_id' => $l->id, 'status' => 'selesai', 'user_id' => null,
                    'catatan' => 'Tahap paraf dihapus; kartu yang sudah diisi Admin UPA dinyatakan selesai.',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('kartu_perbaikan')->where('status', 'diperiksa')->update(['status' => 'selesai']);
            DB::table('kartu_perawatan')->where('status', 'diperiksa')->update(['status' => 'selesai']);
        });
    }

    public function down(): void
    {
        // Tidak dapat dikembalikan: status lama tidak dicatat terpisah.
    }
};
