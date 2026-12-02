<?php

namespace Database\Seeders;

use App\Enums\JenisLayananVendor;
use App\Enums\Peran;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

/**
 * Jurusan/unit, vendor, dan akun awal saat aplikasi pertama kali dipasang.
 * Kata sandi awal semua akun diambil dari UPA_KATA_SANDI_AWAL di berkas .env;
 * setiap pengguna menggantinya sendiri lewat menu Akun saya.
 * Data berikutnya (jurusan lain, pemilik gedung, akun baru) diisi Admin UPA lewat menu Data.
 */
class AkunAwalSeeder extends Seeder
{
    /** Jurusan/unit awal: [nama, jenis]. */
    private const UNIT = [
        ['UPA Perawatan dan Perbaikan', 'unit'],
        ['Teknologi Informasi', 'jurusan'],
    ];

    /** Vendor: [nama, layanan (perawatan/perbaikan/keduanya), khusus gedung lab/bengkel, no. HP]. */
    private const VENDOR = [
    ];

    /**
     * Akun: [nama pengguna, nama lengkap, peran, jabatan, jurusan/unit, vendor].
     * Teknisi dan Ka. UPA.PP memakai peran Admin UPA (tanpa tahap paraf), jadi alur kerja tetap sama.
     */
    private const AKUN = [
        ['admin.upa', 'Admin UPA', Peran::AdminUpa, 'Admin UPA.PP', 'UPA Perawatan dan Perbaikan', null],
        ['emil.yanto', 'Emil Yanto, A.Md.', Peran::AdminUpa, 'Teknisi UPA.PP', 'UPA Perawatan dan Perbaikan', null],
        ['suwarto', 'Ir. Suwarto, ST., MT., IPM', Peran::AdminUpa, 'Ka. UPA.PP', 'UPA Perawatan dan Perbaikan', null],
    ];

    public function run(): void
    {
        foreach (self::UNIT as [$nama, $jenis]) {
            Unit::firstOrCreate(['nama' => $nama], ['jenis' => $jenis]);
        }

        foreach (self::VENDOR as [$nama, $layanan, $khususLab, $hp]) {
            Vendor::firstOrCreate(['nama' => $nama], [
                'jenis_layanan' => JenisLayananVendor::from($layanan),
                'khusus_lab' => $khususLab,
                'no_hp' => $hp,
            ]);
        }

        $sandi = (string) config('upa.kata_sandi_awal');
        foreach (self::AKUN as [$username, $nama, $peran, $jabatan, $unit, $vendor]) {
            User::firstOrCreate(['username' => $username], [
                'name' => $nama,
                'password' => $sandi,
                'peran' => $peran,
                'jabatan' => $jabatan,
                'unit_id' => $unit ? Unit::where('nama', $unit)->value('id') : null,
                'vendor_id' => $vendor ? Vendor::where('nama', $vendor)->value('id') : null,
                'aktif' => true,
            ]);
        }

        $this->command?->info('Akun awal dibuat. Kata sandi awal: '.$sandi.' (ganti lewat menu Akun saya).');
    }
}
