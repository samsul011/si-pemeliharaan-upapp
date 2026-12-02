<?php

namespace Tests\Feature;

use App\Enums\JenisLayananVendor;
use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerbaikanTest extends TestCase
{
    use RefreshDatabase;

    private User $pelapor;
    private User $wadir;
    private User $admin;
    private User $vendorUser;
    private Vendor $vendor;
    private Gedung $gedung;
    private Aset $aset;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $unit = Unit::create(['nama' => 'Teknologi Informasi', 'jenis' => 'jurusan']);
        $this->gedung = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)']);
        $ruang = $this->gedung->ruang()->create(['nama' => 'R. Kelas I']);
        $this->aset = Aset::create(['kode_aset' => 'AC-TIL-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 2 PK', 'ruang_id' => $ruang->id]);
        $this->vendor = Vendor::create(['nama' => 'CV Sejuk', 'jenis_layanan' => JenisLayananVendor::Perbaikan]);

        $this->pelapor = User::factory()->peran(Peran::Pelapor)->create(['unit_id' => $unit->id, 'jabatan' => 'Ketua Jurusan']);
        $this->wadir = User::factory()->peran(Peran::Wadir)->create();
        $this->admin = User::factory()->peran(Peran::AdminUpa)->create();
        $this->vendorUser = User::factory()->peran(Peran::Vendor)->create(['vendor_id' => $this->vendor->id]);
    }

    /** Laporan dibuat pelapor dan disetujui Wadir. */
    private function laporanDisetujui(): LaporanKerusakan
    {
        $this->actingAs($this->pelapor)->post('/laporan', [
            'gedung_id' => $this->gedung->id, 'pilihan_aset' => $this->aset->id,
            'tingkat_kerusakan' => 'berat', 'jenis_kerusakan' => 'AC mati total',
        ]);
        $laporan = LaporanKerusakan::latest('id')->firstOrFail();
        $this->actingAs($this->wadir)->post("/laporan/{$laporan->id}/setujui");

        return $laporan->fresh();
    }

    private function tugaskan(LaporanKerusakan $laporan)
    {
        return $this->actingAs($this->admin)->post("/laporan/{$laporan->id}/tugaskan", [
            'vendor_id' => $this->vendor->id, 'tanggal' => now()->addDay()->format('Y-m-d'), 'jam' => '08:00',
        ]);
    }

    /** @return list<UploadedFile> */
    private function fotoPalsu(int $jumlah, string $nama = 'foto'): array
    {
        return array_map(fn ($i) => UploadedFile::fake()->image("{$nama}-{$i}.jpg", 1200, 900), range(1, $jumlah));
    }

    /** Vendor mengisi kartu lengkap: foto sebelum/sesudah, uraian, tanggal, dan material. */
    private function kirimKartu(LaporanKerusakan $laporan, array $isian = [])
    {
        return $this->actingAs($this->vendorUser)->post("/laporan/{$laporan->id}/kartu", array_merge([
            'nama_teknisi' => 'Budi',
            'uraian_pekerjaan' => 'Mengganti kapasitor dan mengisi freon',
            'tanggal_pengerjaan' => now()->format('Y-m-d'),
            'material' => [
                ['nama' => 'Kapasitor 35 uF', 'kode' => '', 'harga' => 150000],
                ['nama' => 'Freon R32', 'kode' => 'FR-01', 'harga' => 350000],
                ['nama' => '', 'kode' => '', 'harga' => ''],
            ],
            'sebelum' => $this->fotoPalsu(1, 'sebelum'),
            'sesudah' => $this->fotoPalsu(1, 'sesudah'),
        ], $isian));
    }

    public function test_alur_lengkap_dari_penugasan_sampai_selesai(): void
    {
        $laporan = $this->laporanDisetujui();

        $this->actingAs($this->admin)->get('/antrean')->assertOk()->assertSee($laporan->nomor)->assertSee('Usulan tanggal');
        $this->tugaskan($laporan)->assertRedirect('/antrean');
        $laporan->refresh();
        $this->assertSame(StatusLaporan::Dikerjakan, $laporan->status);
        $this->assertSame($this->vendor->id, $laporan->vendor_id);
        $this->assertSame('08:00', $laporan->jadwal_mulai->format('H:i'));
        $this->assertSame('10:00', $laporan->jadwal_selesai->format('H:i'));

        $this->actingAs($this->vendorUser)->get('/pekerjaan')->assertOk()->assertSee('AC Split 2 PK')->assertSee('Isi kartu hasil');
        $this->actingAs($this->vendorUser)->get("/laporan/{$laporan->id}/kartu")->assertOk()
            ->assertSee('capture="environment"', false)->assertSee('uraian_pekerjaan', false)->assertSee('material[0][nama]', false);

        // Vendor mengisi kartu lengkap: laporan langsung Selesai dan masuk Rekap.
        $this->kirimKartu($laporan, ['kegiatan_sebelum' => 'Bongkar AC', 'kegiatan_sesudah' => 'Pasang AC'])
            ->assertSessionHasNoErrors()->assertRedirect('/pekerjaan');
        $laporan->refresh();
        $kartu = $laporan->kartuPerbaikan;
        $this->assertSame(StatusLaporan::Selesai, $laporan->status);
        $this->assertNotNull($laporan->selesai_at);
        $this->assertSame(StatusKartu::Selesai, $kartu->status);
        $this->assertSame($this->vendorUser->id, $kartu->diisi_oleh);
        $this->assertSame(1, (int) $kartu->putaran);
        $this->assertSame(500000, (int) $kartu->total_biaya);
        $this->assertCount(2, $kartu->material);
        $this->assertSame(['sebelum', 'sesudah'], $kartu->foto->pluck('jenis')->all());
        $this->assertSame('Bongkar AC', $kartu->namaKegiatan('sebelum'));
        Storage::disk('local')->assertExists($kartu->foto->first()->path);
        $this->actingAs($this->vendorUser)->get("/laporan/{$laporan->id}/kartu")->assertForbidden();

        // Tidak ada tahap paraf maupun isian admin.
        $this->actingAs($this->pelapor)->get('/pemeriksaan')->assertNotFound();
        $this->actingAs($this->admin)->get("/laporan/{$laporan->id}/isi-kartu")->assertNotFound();
        $this->assertSame(
            ['dilaporkan', 'disetujui', 'dikerjakan', 'selesai'],
            $laporan->riwayatStatus()->pluck('status')->map->value->all()
        );

        $this->actingAs($this->pelapor)->get("/laporan/{$laporan->id}")->assertOk()
            ->assertSee('Kartu Laporan Hasil Perbaikan')->assertSee('Rp 500.000')->assertSee('Pasang AC')
            ->assertSee(route('perbaikan.foto', [$laporan, $kartu->foto->last()]));
        $this->actingAs($this->pelapor)->get(route('perbaikan.foto', [$laporan, $kartu->foto->first()]))->assertOk();
    }

    public function test_beranda_vendor_menampilkan_perbaikan_ac_tanpa_ringkasan_laporan(): void
    {
        $laporan = $this->laporanDisetujui();
        $this->tugaskan($laporan);

        $this->actingAs($this->vendorUser)->get('/')->assertOk()
            ->assertSee('Perbaikan AC')->assertSee('1 pekerjaan · 1 sedang berjalan · 0 selesai')
            ->assertDontSee('Laporan kerusakan')->assertDontSee(route('laporan.index', ['status' => 'dilaporkan']));

        $this->kirimKartu($laporan)->assertRedirect();
        $this->actingAs($this->vendorUser)->get('/')->assertSee('1 pekerjaan · 0 sedang berjalan · 1 selesai');

        // Akun lain tetap melihat ringkasan laporan dan tidak melihat kartu Perbaikan AC vendor.
        $this->actingAs($this->admin)->get('/')->assertSee('Laporan kerusakan')->assertDontSee('Buka pekerjaan');
    }

    public function test_hak_akses_vendor_dan_petugas(): void
    {
        $laporan = $this->laporanDisetujui();

        // Vendor belum ditugaskan tidak dapat mengirim kartu.
        $this->actingAs($this->vendorUser)->get("/laporan/{$laporan->id}/kartu")->assertForbidden();
        // Selain admin tidak dapat menugaskan.
        $this->actingAs($this->wadir)->post("/laporan/{$laporan->id}/tugaskan", [])->assertForbidden();

        $this->tugaskan($laporan);

        $vendorLain = Vendor::create(['nama' => 'CV Lain', 'jenis_layanan' => JenisLayananVendor::Perbaikan]);
        $userLain = User::factory()->peran(Peran::Vendor)->create(['vendor_id' => $vendorLain->id]);
        $this->actingAs($userLain)->get("/laporan/{$laporan->id}/kartu")->assertForbidden();
        $this->actingAs($userLain)->get("/laporan/{$laporan->id}")->assertForbidden();
        $this->actingAs($this->vendorUser)->get("/laporan/{$laporan->id}")->assertOk();
        $this->actingAs($userLain)->post("/laporan/{$laporan->id}/kartu", ['nama_teknisi' => 'X', 'sesudah' => $this->fotoPalsu(1)])->assertForbidden();
        // Admin UPA dan Wadir tidak mengisi kartu.
        $this->actingAs($this->admin)->get("/laporan/{$laporan->id}/kartu")->assertForbidden();
        $this->actingAs($this->wadir)->get("/laporan/{$laporan->id}/kartu")->assertForbidden();

        $this->kirimKartu($laporan)->assertSessionHasNoErrors();

        // Foto kartu hanya untuk yang boleh melihat laporannya.
        $foto = $laporan->fresh()->kartuPerbaikan->foto->first();
        $this->actingAs($userLain)->get(route('perbaikan.foto', [$laporan, $foto]))->assertForbidden();
        $this->actingAs($this->vendorUser)->get(route('perbaikan.foto', [$laporan, $foto]))->assertOk();

        // Kartu yang sudah dikirim tidak dapat dikirim lagi.
        $this->kirimKartu($laporan)->assertForbidden();
        $this->assertSame(1, (int) $laporan->fresh()->kartuPerbaikan->putaran);
    }

    public function test_vendor_perawatan_saja_tidak_bisa_dipilih_untuk_perbaikan(): void
    {
        $laporan = $this->laporanDisetujui();
        $perawatan = Vendor::create(['nama' => 'Vendor B', 'jenis_layanan' => JenisLayananVendor::Perawatan]);

        $this->actingAs($this->admin)->post("/laporan/{$laporan->id}/tugaskan", [
            'vendor_id' => $perawatan->id, 'tanggal' => now()->addDay()->format('Y-m-d'), 'jam' => '08:00',
        ])->assertSessionHasErrors('vendor_id', null, 'tugaskan'.$laporan->id);
    }

    public function test_foto_sebelum_dan_sesudah_wajib_dan_paling_banyak_lima(): void
    {
        $laporan = $this->laporanDisetujui();
        $this->tugaskan($laporan);

        $this->kirimKartu($laporan, ['sebelum' => [], 'sesudah' => []])->assertSessionHasErrors(['sebelum', 'sesudah']);
        $this->kirimKartu($laporan, ['sesudah' => []])->assertSessionHasErrors('sesudah')->assertSessionDoesntHaveErrors('sebelum');
        $this->kirimKartu($laporan, ['sebelum' => $this->fotoPalsu(6)])->assertSessionHasErrors('sebelum');
        $this->assertNull($laporan->fresh()->kartuPerbaikan);
        $this->assertSame(StatusLaporan::Dikerjakan, $laporan->fresh()->status);

        $this->kirimKartu($laporan, ['sebelum' => $this->fotoPalsu(5)])->assertSessionHasNoErrors();
        $this->assertSame([1, 2, 3, 4, 5], $laporan->fresh()->kartuPerbaikan->foto()->where('jenis', 'sebelum')->pluck('urutan')->all());
    }

    public function test_isian_vendor_wajib_uraian_dan_tanggal(): void
    {
        $laporan = $this->laporanDisetujui();
        $this->tugaskan($laporan);

        $this->kirimKartu($laporan, ['uraian_pekerjaan' => '', 'tanggal_pengerjaan' => now()->addDay()->format('Y-m-d')])
            ->assertSessionHasErrors(['uraian_pekerjaan', 'tanggal_pengerjaan']);
        $this->assertSame(StatusLaporan::Dikerjakan, $laporan->fresh()->status);

        // Nama kegiatan bisa diubah vendor; kosong berarti nama bawaan.
        $this->kirimKartu($laporan, ['kegiatan_sebelum' => 'Bongkar AC', 'kegiatan_sesudah' => ''])->assertSessionHasNoErrors();
        $kartu = $laporan->fresh()->kartuPerbaikan;
        $this->assertSame('Bongkar AC', $kartu->namaKegiatan('sebelum'));
        $this->assertSame('Sesudah Perbaikan', $kartu->namaKegiatan('sesudah'));
    }

    public function test_vendor_hanya_melihat_dan_mencetak_kartu_perbaikan_miliknya(): void
    {
        $laporan = $this->laporanDisetujui();
        $this->tugaskan($laporan);
        $this->kirimKartu($laporan)->assertSessionHasNoErrors();

        $vendorLain = Vendor::create(['nama' => 'CV Lain', 'jenis_layanan' => JenisLayananVendor::Perbaikan]);
        $userLain = User::factory()->peran(Peran::Vendor)->create(['vendor_id' => $vendorLain->id]);

        // Menu vendor memuat dua menu kartu.
        $this->actingAs($this->vendorUser)->get('/')->assertSee('Kartu Perawatan AC')->assertSee('Kartu Perbaikan')
            ->assertSee(route('rekap.kartu', 'perbaikan'));

        $this->actingAs($this->vendorUser)->get(route('rekap.kartu', 'perbaikan'))->assertOk()->assertSee($laporan->nomor)
            ->assertDontSee('href="'.route('rekap.index').'"', false);
        $this->actingAs($userLain)->get(route('rekap.kartu', 'perbaikan'))->assertOk()->assertDontSee($laporan->nomor);

        $this->actingAs($this->vendorUser)->get(route('cetak.laporan', $laporan))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($userLain)->get(route('cetak.laporan', $laporan))->assertForbidden();

        $this->actingAs($this->vendorUser)->get(route('rekap.kartu.cetak-perbaikan', ['kartu' => [$laporan->id]]))->assertOk();
        $this->actingAs($userLain)->get(route('rekap.kartu.cetak-perbaikan', ['kartu' => [$laporan->id]]))->assertSessionHasErrors('kartu');

        // Ringkasan Rekap tetap tertutup bagi vendor.
        $this->actingAs($this->vendorUser)->get(route('rekap.index'))->assertForbidden();
    }

    public function test_vendor_dapat_menambah_foto_kartu_riwayat(): void
    {
        $laporan = $this->laporanDisetujui();
        $this->tugaskan($laporan);

        $this->actingAs($this->vendorUser)->get("/laporan/{$laporan->id}/kartu")->assertOk()
            ->assertSee('Foto kartu riwayat')->assertSee('name="kartu_riwayat"', false);

        $this->kirimKartu($laporan, ['kartu_riwayat' => UploadedFile::fake()->image('kartu.jpg', 1200, 900)])->assertSessionHasNoErrors();
        $kartu = $laporan->fresh()->kartuPerbaikan;
        $riwayat = $kartu->foto->firstWhere('jenis', 'kartu_riwayat');
        $this->assertNotNull($riwayat);
        Storage::disk('local')->assertExists($riwayat->path);

        // Tampil di detail laporan dan di lembar foto cetakan, di baris tersendiri berlabel KARTU RIWAYAT.
        $this->actingAs($this->pelapor)->get("/laporan/{$laporan->id}")->assertOk()
            ->assertSee('Kartu riwayat')->assertSee(route('perbaikan.foto', [$laporan, $riwayat]));
        $grup = \App\Http\Controllers\CetakController::grupFotoPerbaikan($kartu->load('foto'));
        $this->assertSame(['SEBELUM PERBAIKAN', 'SESUDAH PERBAIKAN', 'KARTU RIWAYAT'], array_column($grup, 'label'));
        $this->actingAs($this->pelapor)->get(route('cetak.laporan', $laporan))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
