<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\StatusLaporan;
use App\Enums\TingkatKerusakan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\Ruang;
use App\Models\User;
use App\Services\AntreanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AntreanTest extends TestCase
{
    use RefreshDatabase;

    private Ruang $ruang;
    private User $pelapor;

    protected function setUp(): void
    {
        parent::setUp();
        // Senin, 2 November 2026 pukul 07.00
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-02 07:00'));
        \Illuminate\Support\Carbon::setTestNow(CarbonImmutable::parse('2026-11-02 07:00'));

        $gedung = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)']);
        $this->ruang = $gedung->ruang()->create(['nama' => 'R. Kelas I']);
        $this->pelapor = User::factory()->create();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        \Illuminate\Support\Carbon::setTestNow();
        parent::tearDown();
    }

    private function laporan(string $masuk, ?Ruang $ruang = null): LaporanKerusakan
    {
        $ruang ??= $this->ruang;
        $aset = Aset::create(['kode_aset' => 'AC-TIL-'.uniqid(), 'kategori' => KategoriAset::Ac, 'nama' => 'AC', 'ruang_id' => $ruang->id]);
        $l = LaporanKerusakan::create([
            'nomor' => 'LK-'.uniqid(), 'tanggal' => '2026-11-01', 'aset_id' => $aset->id, 'pelapor_id' => $this->pelapor->id,
            'tingkat_kerusakan' => TingkatKerusakan::Berat, 'jenis_kerusakan' => 'x', 'status' => StatusLaporan::Disetujui,
        ]);
        $l->created_at = $masuk;
        $l->save();

        return $l;
    }

    public function test_antrean_urut_sesuai_waktu_masuk(): void
    {
        $kedua = $this->laporan('2026-10-30 09:00');
        $ketiga = $this->laporan('2026-11-01 09:00');
        $pertama = $this->laporan('2026-10-28 09:00');

        $antrean = app(AntreanService::class)->susun();

        $this->assertSame([$pertama->id, $kedua->id, $ketiga->id], $antrean->pluck('laporan.id')->all());
        $this->assertSame([1, 2, 3], $antrean->pluck('posisi')->all());
    }

    public function test_slot_menghindari_pekerjaan_sebelumnya_di_ruang_yang_sama(): void
    {
        $this->laporan('2026-10-28 09:00');
        $this->laporan('2026-10-29 09:00');

        $antrean = app(AntreanService::class)->susun();

        // Laporan pertama: Senin 08.00-10.00 (awal jam kerja vendor).
        $this->assertSame('2026-11-02 08:00', $antrean[0]['slot']['mulai']->format('Y-m-d H:i'));
        $this->assertSame('2026-11-02 10:00', $antrean[0]['slot']['selesai']->format('Y-m-d H:i'));
        // Laporan kedua di ruang yang sama: menunggu pekerjaan pertama selesai, Senin 10.00.
        $this->assertSame('2026-11-02 10:00', $antrean[1]['slot']['mulai']->format('Y-m-d H:i'));
    }

    public function test_halaman_antrean_memakai_tab(): void
    {
        $admin = User::factory()->create(['peran' => \App\Enums\Peran::AdminUpa]);
        $laporan = $this->laporan('2026-10-28 09:00');

        $this->actingAs($admin)->get('/antrean')->assertOk()
            ->assertSee('Menunggu penugasan')->assertSee($laporan->nomor)->assertSee('Usulan tanggal');
        $this->actingAs($admin)->get('/antrean?tab=berjalan')->assertOk()
            ->assertSee('Belum ada pekerjaan yang berjalan.')->assertDontSee($laporan->nomor);
    }

    public function test_slot_melewati_akhir_pekan(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-06 11:00')); // Jumat, sudah lewat batas slot

        $this->laporan('2026-11-06 08:00');
        $antrean = app(AntreanService::class)->susun();

        $this->assertSame('2026-11-09 08:00', $antrean[0]['slot']['mulai']->format('Y-m-d H:i')); // Senin berikutnya
    }

    public function test_ruang_berbeda_dapat_dikerjakan_pada_slot_yang_sama(): void
    {
        $ruangLain = $this->ruang->gedung->ruang()->create(['nama' => 'R. Kelas II']);
        $this->laporan('2026-10-28 09:00');
        $this->laporan('2026-10-29 09:00', $ruangLain);

        $antrean = app(AntreanService::class)->susun();

        $this->assertSame('2026-11-02 08:00', $antrean[0]['slot']['mulai']->format('Y-m-d H:i'));
        $this->assertSame('2026-11-02 08:00', $antrean[1]['slot']['mulai']->format('Y-m-d H:i'));
    }

    public function test_tanggal_penugasan_yang_lewat_ditolak_dengan_pesan_di_formulirnya(): void
    {
        $admin = User::factory()->create(['peran' => \App\Enums\Peran::AdminUpa]);
        $vendor = \App\Models\Vendor::create(['nama' => 'CV Perbaikan', 'jenis_layanan' => 'perbaikan']);
        $laporan = $this->laporan('2026-10-28 09:00');

        $this->actingAs($admin)->from('/antrean')
            ->post("/laporan/{$laporan->id}/tugaskan", ['vendor_id' => $vendor->id, 'tanggal' => '2026-11-01', 'jam' => '08:00'])
            ->assertRedirect('/antrean')
            ->assertSessionHasErrors(['tanggal' => 'Tanggal tidak boleh sebelum hari ini.'], null, 'tugaskan'.$laporan->id);

        $this->assertSame(StatusLaporan::Disetujui, $laporan->fresh()->status);

        // Pesan tampil di bawah formulir laporan tersebut setelah diarahkan kembali ke antrean.
        $this->from('/antrean')->followingRedirects()
            ->post("/laporan/{$laporan->id}/tugaskan", ['vendor_id' => $vendor->id, 'tanggal' => '2026-11-01', 'jam' => '08:00'])
            ->assertSee('Tanggal tidak boleh sebelum hari ini.');
    }

    public function test_penugasan_tanpa_jam_mulai(): void
    {
        $laporan = $this->laporan('2026-11-01 09:00');
        $vendor = \App\Models\Vendor::create(['nama' => 'CV Sejuk', 'jenis_layanan' => \App\Enums\JenisLayananVendor::Perbaikan]);
        $admin = User::factory()->peran(\App\Enums\Peran::AdminUpa)->create();

        $this->actingAs($admin)->get('/antrean')->assertOk()
            ->assertDontSee('Jam mulai')->assertDontSee('id="jam-'.$laporan->id.'"', false)->assertSee('Usulan tanggal');

        $this->actingAs($admin)->post("/laporan/{$laporan->id}/tugaskan", ['vendor_id' => $vendor->id, 'tanggal' => '2026-11-03'])
            ->assertRedirect('/antrean')->assertSessionHasNoErrors();
        $this->assertSame('2026-11-03 '.config('upa.jam_kerja_mulai'), $laporan->fresh()->jadwal_mulai->format('Y-m-d H:i'));
    }
}
