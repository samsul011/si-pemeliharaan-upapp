<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Kartu hasil perawatan AC dibagi dua tahap:
 *   1. vendor memotret Cleaning Indoor dan Cleaning Outdoor lewat kamera aplikasi;
 *   2. Admin UPA mengisi uraian pekerjaan, material, dan biaya, lalu kartu masuk pemeriksaan.
 * - catatan_kembali : alasan kartu dikembalikan (oleh Admin UPA atau pemeriksa), ditampilkan ke vendor.
 * - diisi_oleh      : Admin UPA yang terakhir mengisi kartu.
 * Foto pekerjaan perawatan yang sudah ada dianggap foto Cleaning Indoor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kartu_perawatan', function (Blueprint $table) {
            $table->text('catatan_kembali')->nullable()->after('status');
            $table->foreignId('diisi_oleh')->nullable()->after('catatan_kembali')->constrained('users')->nullOnDelete();
        });

        DB::table('foto_kegiatan')->where('kartu_type', 'perawatan')->where('jenis', 'pekerjaan')
            ->update(['jenis' => 'cleaning_indoor']);
    }

    public function down(): void
    {
        DB::table('foto_kegiatan')->where('kartu_type', 'perawatan')->whereIn('jenis', ['cleaning_indoor', 'cleaning_outdoor'])
            ->update(['jenis' => 'pekerjaan']);

        Schema::table('kartu_perawatan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diisi_oleh');
            $table->dropColumn('catatan_kembali');
        });
    }
};
