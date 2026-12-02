<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\StatusLaporan;
use App\Enums\TingkatKerusakan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\KartuPerbaikan;
use App\Models\KelompokRotasi;
use App\Models\LaporanKerusakan;
use App\Models\Ruang;
use App\Models\User;
use Database\Seeders\KelompokRotasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    private function ruangContoh(): Ruang
    {
        $gedung = Gedung::create(['kode' => 'TIK', 'nama' => 'Gedung Teknologi Informasi']);

        return $gedung->ruang()->create(['nama' => 'R. Kelas I', 'lantai' => 'Lantai 1']);
    }

    public function test_kode_aset_dibuat_berurutan_per_gedung_dan_kategori(): void
    {
        $ruang = $this->ruangContoh();
        $gedung = $ruang->gedung;

        $this->assertSame('AC-TIK-001', Aset::kodeBerikutnya(KategoriAset::Ac, $gedung));

        Aset::create(['kode_aset' => 'AC-TIK-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 2 PK', 'ruang_id' => $ruang->id]);
        Aset::create(['kode_aset' => 'AC-TIK-002', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 1 PK', 'ruang_id' => $ruang->id]);

        $this->assertSame('AC-TIK-003', Aset::kodeBerikutnya(KategoriAset::Ac, $gedung));
        $this->assertSame('LB-TIK-001', Aset::kodeBerikutnya(KategoriAset::LabBengkel, $gedung));
        $this->assertSame(2, $gedung->aset()->count());
    }

    public function test_nomor_laporan_dan_relasi_kartu_hasil(): void
    {
        $ruang = $this->ruangContoh();
        $aset = Aset::create(['kode_aset' => 'AC-TIK-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 2 PK', 'ruang_id' => $ruang->id]);
        $pelapor = User::factory()->create();

        $this->assertSame('LK-2026-0001', LaporanKerusakan::nomorBerikutnya(2026));

        $laporan = LaporanKerusakan::create([
            'nomor' => LaporanKerusakan::nomorBerikutnya(2026),
            'tanggal' => '2026-10-30',
            'aset_id' => $aset->id,
            'pelapor_id' => $pelapor->id,
            'tingkat_kerusakan' => TingkatKerusakan::Sedang,
            'jenis_kerusakan' => 'AC tidak dingin',
        ]);

        $this->assertSame('LK-2026-0002', LaporanKerusakan::nomorBerikutnya(2026));
        $this->assertSame(StatusLaporan::Dilaporkan, $laporan->fresh()->status);

        $kartu = KartuPerbaikan::create([
            'laporan_kerusakan_id' => $laporan->id,
            'uraian_pekerjaan' => 'Isi ulang freon',
            'nama_teknisi' => 'Budi',
            'tanggal_pengerjaan' => '2026-10-31',
        ]);
        $kartu->material()->create(['nama' => 'Freon R32', 'harga' => 350000]);
        $kartu->pemeriksaan()->create([
            'tingkat' => 1, 'nama' => 'Ketua Jurusan TI', 'jabatan' => 'Ketua Jurusan', 'keputusan' => 'setuju',
        ]);

        $this->assertSame('AC Split 2 PK', $laporan->kartuPerbaikan->laporanKerusakan->aset->nama);
        $this->assertSame(350000, (int) $kartu->material()->sum('harga'));
        $this->assertDatabaseHas('material', ['kartu_type' => 'perbaikan', 'kartu_id' => $kartu->id]);
        $this->assertDatabaseHas('pemeriksaan', ['kartu_type' => 'perbaikan', 'tingkat' => 1]);
    }

    public function test_kelompok_rotasi_untuk_setiap_bulan(): void
    {
        $this->seed(KelompokRotasiSeeder::class);

        $harapan = [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 1, 6 => 2, 7 => 3, 8 => 4, 9 => 1, 10 => 2, 11 => 3, 12 => 4];

        foreach ($harapan as $bulan => $nomor) {
            $this->assertSame($nomor, KelompokRotasi::untukBulan($bulan)->nomor, "bulan {$bulan}");
        }

        $this->assertSame([2, 6, 10], KelompokRotasi::where('nomor', 2)->first()->bulanPerawatan());
    }
}
