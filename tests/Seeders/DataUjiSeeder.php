<?php

namespace Tests\Seeders;

use App\Enums\JenisLayananVendor;
use App\Enums\Peran;
use App\Models\Gedung;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data uji untuk tes otomatis: akun setiap peran (kata sandi: password), vendor A–D, dan gedung TI milik Jurusan TI.
 * Pihak UPA: admin.upa, emil.yanto (Teknisi UPA.PP), dan suwarto (Ka. UPA.PP), ketiganya berperan Admin UPA.
 * Vendor A melayani perawatan dan perbaikan, dengan akun vendor.a.
 * Dua akun pelapor dari jurusan berbeda (TI dan Teknik Sipil) untuk menguji pembatasan data per jurusan.
 */
class DataUjiSeeder extends Seeder
{
    public function run(): void
    {
        $upa = Unit::firstOrCreate(['nama' => 'UPA Perawatan dan Perbaikan'], ['jenis' => 'unit']);
        $ti = Unit::firstOrCreate(['nama' => 'Teknologi Informasi'], ['jenis' => 'jurusan']);
        $sipil = Unit::firstOrCreate(['nama' => 'Teknik Sipil'], ['jenis' => 'jurusan']);

        // Vendor A: perawatan dan perbaikan. Vendor B, C: perawatan gedung umum. Vendor D: khusus gedung lab.
        $vendorA = Vendor::updateOrCreate(['nama' => 'Vendor A'], ['jenis_layanan' => JenisLayananVendor::Keduanya]);
        Vendor::firstOrCreate(['nama' => 'Vendor B'], ['jenis_layanan' => JenisLayananVendor::Perawatan]);
        Vendor::firstOrCreate(['nama' => 'Vendor C'], ['jenis_layanan' => JenisLayananVendor::Perawatan]);
        Vendor::firstOrCreate(['nama' => 'Vendor D (Lab)'], ['jenis_layanan' => JenisLayananVendor::Perawatan, 'khusus_lab' => true]);

        // Contoh: gedung TI dimiliki Jurusan Teknologi Informasi.
        Gedung::whereIn('kode', ['TIL', 'TIB'])->update(['unit_id' => $ti->id]);

        $akun = [
            ['admin.upa', 'Admin UPA', Peran::AdminUpa, 'Admin UPA.PP', $upa->id, null],
            ['emil.yanto', 'Emil Yanto, A.Md.', Peran::AdminUpa, 'Teknisi UPA.PP', $upa->id, null],
            ['suwarto', 'Ir. Suwarto, ST., MT., IPM', Peran::AdminUpa, 'Ka. UPA.PP', $upa->id, null],
            ['wadir2', 'Wakil Direktur II', Peran::Wadir, 'Wakil Direktur II', null, null],
            ['kajur.ti', 'Ketua Jurusan TI', Peran::Pelapor, 'Ketua Jurusan', $ti->id, null],
            ['kajur.sipil', 'Ketua Jurusan Teknik Sipil', Peran::Pelapor, 'Ketua Jurusan', $sipil->id, null],
            ['vendor.a', 'Teknisi Vendor A', Peran::Vendor, 'Teknisi', null, $vendorA->id],
        ];

        foreach ($akun as [$username, $nama, $peran, $jabatan, $unitId, $vendorId]) {
            User::updateOrCreate(['username' => $username], [
                'name' => $nama,
                'password' => 'password',
                'peran' => $peran,
                'jabatan' => $jabatan,
                'unit_id' => $unitId,
                'vendor_id' => $vendorId,
                'aktif' => true,
            ]);
        }

        $this->gabungkanVendorContoh($vendorA);
    }

    /**
     * Basis data lama masih memiliki "Vendor Perbaikan Contoh" (akun vendor.perbaikan).
     * Semua pekerjaannya dipindahkan ke Vendor A (akun vendor.a), lalu vendor dan akun lama dihapus.
     */
    private function gabungkanVendorContoh(Vendor $vendorA): void
    {
        $lama = Vendor::where('nama', 'Vendor Perbaikan Contoh')->first();
        if (! $lama) {
            return;
        }

        $akunA = User::where('username', 'vendor.a')->firstOrFail();

        DB::transaction(function () use ($lama, $vendorA, $akunA) {
            foreach (['laporan_kerusakan', 'pembagian_vendor', 'kartu_perawatan', 'users'] as $tabel) {
                DB::table($tabel)->where('vendor_id', $lama->id)->update(['vendor_id' => $vendorA->id]);
            }

            $akunLama = User::where('username', 'vendor.perbaikan')->first();
            if ($akunLama) {
                DB::table('riwayat_status')->where('user_id', $akunLama->id)->update(['user_id' => $akunA->id]);
                DB::table('pemeriksaan')->where('user_id', $akunLama->id)->update(['user_id' => $akunA->id]);
                DB::table('sessions')->where('user_id', $akunLama->id)->delete();
                $akunLama->delete();
            }

            $lama->delete();
        });
    }
}
