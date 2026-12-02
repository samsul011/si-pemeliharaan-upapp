<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Kartu hasil perbaikan dibagi dua tahap, sama seperti kartu perawatan:
 *   1. vendor memotret kondisi sebelum dan sesudah perbaikan lewat kamera aplikasi;
 *   2. Admin UPA mengisi uraian pekerjaan, tanggal, material, dan biaya, lalu kartu masuk pemeriksaan.
 * - status            : menunggu_isian / diperiksa / dikembalikan / selesai (App\Enums\StatusKartu)
 * - catatan_kembali   : alasan kartu dikembalikan (oleh Admin UPA atau pemeriksa)
 * - diisi_oleh        : Admin UPA yang terakhir mengisi kartu
 * - kegiatan_sebelum,
 *   kegiatan_sesudah  : nama kegiatan di bawah foto pada lembar dokumentasi, mis. "Bongkar AC" / "Pasang AC"
 * uraian_pekerjaan boleh kosong selama kartu menunggu isian Admin UPA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kartu_perbaikan', function (Blueprint $table) {
            $table->text('uraian_pekerjaan')->nullable()->change();
            $table->string('status', 20)->default('menunggu_isian')->after('laporan_kerusakan_id');
            $table->text('catatan_kembali')->nullable()->after('status');
            $table->foreignId('diisi_oleh')->nullable()->after('catatan_kembali')->constrained('users')->nullOnDelete();
            $table->string('kegiatan_sebelum', 60)->nullable()->after('tanggal_pengerjaan');
            $table->string('kegiatan_sesudah', 60)->nullable()->after('kegiatan_sebelum');
        });

        // Kartu lama sudah diisi lengkap: ikuti status laporannya.
        $status = fn (array $statusLaporan) => DB::table('laporan_kerusakan')->whereIn('status', $statusLaporan)->select('id');
        DB::table('kartu_perbaikan')->whereIn('laporan_kerusakan_id', $status(['selesai']))->update(['status' => 'selesai']);
        DB::table('kartu_perbaikan')->whereIn('laporan_kerusakan_id', $status(['diperiksa']))->update(['status' => 'diperiksa']);
        DB::table('kartu_perbaikan')->whereIn('laporan_kerusakan_id', $status(['dikerjakan']))->update(['status' => 'dikembalikan']);
    }

    public function down(): void
    {
        DB::table('kartu_perbaikan')->whereNull('uraian_pekerjaan')->update(['uraian_pekerjaan' => '']);

        Schema::table('kartu_perbaikan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diisi_oleh');
            $table->dropColumn(['status', 'catatan_kembali', 'kegiatan_sebelum', 'kegiatan_sesudah']);
        });

        Schema::table('kartu_perbaikan', function (Blueprint $table) {
            $table->text('uraian_pekerjaan')->nullable(false)->change();
        });
    }
};
