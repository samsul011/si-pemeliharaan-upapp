<?php

namespace Tests\Feature;

use App\Enums\JenisLayananVendor;
use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Enums\StatusLaporan;
use App\Enums\TingkatKerusakan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Seeders\DataUjiSeeder;
use Tests\TestCase;

class DataUjiSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_a_melayani_perawatan_dan_perbaikan(): void
    {
        $this->seed(DataUjiSeeder::class);

        $vendorA = Vendor::where('nama', 'Vendor A')->firstOrFail();
        $this->assertSame(JenisLayananVendor::Keduanya, $vendorA->jenis_layanan);
        $this->assertSame($vendorA->id, User::where('username', 'vendor.a')->value('vendor_id'));
        $this->assertFalse(Vendor::where('nama', 'Vendor Perbaikan Contoh')->exists());
        $this->assertFalse(User::where('username', 'vendor.perbaikan')->exists());
    }

    public function test_pekerjaan_vendor_contoh_lama_dipindah_ke_vendor_a(): void
    {
        // Keadaan basis data lama: laporan sudah ditugaskan ke "Vendor Perbaikan Contoh".
        $contoh = Vendor::create(['nama' => 'Vendor Perbaikan Contoh', 'jenis_layanan' => JenisLayananVendor::Perbaikan]);
        User::factory()->peran(Peran::Vendor)->create(['username' => 'vendor.perbaikan', 'vendor_id' => $contoh->id]);
        $ruang = Gedung::create(['kode' => 'AKT', 'nama' => 'Gedung Akuntansi'])->ruang()->create(['nama' => 'R. Kelas E 16']);
        $aset = Aset::create(['kode_aset' => 'AC-AKT-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 2 PK', 'ruang_id' => $ruang->id]);
        $laporan = LaporanKerusakan::create([
            'nomor' => 'LK-2026-0001', 'pelapor_id' => User::factory()->peran(Peran::Wadir)->create()->id, 'aset_id' => $aset->id,
            'tingkat_kerusakan' => TingkatKerusakan::Sedang, 'jenis_kerusakan' => 'AC tidak dingin',
            'status' => StatusLaporan::Dikerjakan, 'tanggal' => now()->toDateString(), 'vendor_id' => $contoh->id,
        ]);

        $this->seed(DataUjiSeeder::class);

        $vendorA = Vendor::where('nama', 'Vendor A')->firstOrFail();
        $this->assertSame($vendorA->id, $laporan->fresh()->vendor_id);
        $this->assertFalse(Vendor::where('nama', 'Vendor Perbaikan Contoh')->exists());
        $this->assertFalse(User::where('username', 'vendor.perbaikan')->exists());

        // Vendor A melihat pekerjaannya.
        $this->actingAs(User::where('username', 'vendor.a')->firstOrFail())->get('/pekerjaan')->assertOk()->assertSee('LK-2026-0001');
    }
}
