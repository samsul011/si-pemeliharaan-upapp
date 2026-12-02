<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * UPA hanya memakai satu akun, yaitu Admin UPA. Akun Teknisi UPA.PP dan Ka. UPA.PP dihapus karena
 * tahap paraf sudah tidak ada (kolom pemeriksa pada formulir cetak ditandatangani di kertas).
 * - Laporan yang pernah dibuat akun tersebut dialihkan ke akun Admin UPA.
 * - Riwayat paraf lama tetap tersimpan; nama dan jabatan pemaraf tercatat di tabel pemeriksaan.
 * Nama Ka. UPA.PP di tanda tangan rekap cetak diatur di .env (UPA_NAMA_KA_UPA).
 */
return new class extends Migration
{
    public function up(): void
    {
        $akun = DB::table('users')->whereIn('peran', ['teknisi_upa', 'ka_upa'])->pluck('id');
        if ($akun->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($akun) {
            $admin = DB::table('users')->where('peran', 'admin_upa')->orderBy('id')->value('id');
            if ($admin) {
                DB::table('laporan_kerusakan')->whereIn('pelapor_id', $akun)->update(['pelapor_id' => $admin]);
            }
            DB::table('sessions')->whereIn('user_id', $akun)->delete();
            DB::table('users')->whereIn('id', $akun)->delete();
        });
    }

    public function down(): void
    {
        // Akun yang sudah dihapus tidak dikembalikan.
    }
};
