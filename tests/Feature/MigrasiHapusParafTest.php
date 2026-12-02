<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Data lama yang berstatus "diperiksa" (Verifikasi Hasil) dijadikan Selesai saat tahap paraf dihapus. */
class MigrasiHapusParafTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_dan_kartu_diperiksa_menjadi_selesai(): void
    {
        $gedung = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)']);
        $ruang = $gedung->ruang()->create(['nama' => 'R. Kelas I']);
        $aset = Aset::create(['kode_aset' => 'AC-TIL-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC', 'ruang_id' => $ruang->id]);
        $pelapor = User::factory()->peran(Peran::Pelapor)->create();

        $idLaporan = DB::table('laporan_kerusakan')->insertGetId([
            'nomor' => 'LK-2026-0001', 'tanggal' => '2026-11-01', 'aset_id' => $aset->id, 'pelapor_id' => $pelapor->id,
            'tingkat_kerusakan' => 'sedang', 'jenis_kerusakan' => 'AC tidak dingin', 'status' => 'diperiksa',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('kartu_perbaikan')->insert([
            'laporan_kerusakan_id' => $idLaporan, 'uraian_pekerjaan' => 'Ganti kapasitor', 'nama_teknisi' => 'Budi', 'tanggal_pengerjaan' => '2026-11-02', 'total_biaya' => 0, 'status' => 'diperiksa',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        (require database_path('migrations/2026_11_26_100000_hapus_tahap_paraf.php'))->up();

        $laporan = LaporanKerusakan::findOrFail($idLaporan);
        $this->assertSame('selesai', $laporan->status->value);
        $this->assertNotNull($laporan->selesai_at);
        $this->assertSame('selesai', $laporan->kartuPerbaikan->status->value);
        $this->assertSame('selesai', $laporan->riwayatStatus()->latest('id')->first()->status->value);
    }
}
