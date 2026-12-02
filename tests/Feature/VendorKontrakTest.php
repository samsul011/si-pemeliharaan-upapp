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
use App\Services\PerawatanService;
use Carbon\CarbonImmutable;
use Database\Seeders\KelompokRotasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Vendor berganti setiap bulan: akun vendor hanya dapat dipakai selama masa kontrak vendornya.
 */
class VendorKontrakTest extends TestCase
{
    use RefreshDatabase;

    private Vendor $lama;
    private Vendor $baru;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tanggal('2026-11-20 09:00');

        $this->lama = Vendor::create(['nama' => 'CV Sejuk', 'jenis_layanan' => JenisLayananVendor::Keduanya,
            'kontrak_mulai' => '2026-11-01', 'kontrak_selesai' => '2026-11-30']);
        $this->baru = Vendor::create(['nama' => 'CV Dingin', 'jenis_layanan' => JenisLayananVendor::Keduanya,
            'kontrak_mulai' => '2026-12-01', 'kontrak_selesai' => '2026-12-31']);
        User::factory()->peran(Peran::Vendor)->create(['username' => 'cv.sejuk', 'password' => 'rahasia123', 'vendor_id' => $this->lama->id]);
        User::factory()->peran(Peran::Vendor)->create(['username' => 'cv.dingin', 'password' => 'rahasia123', 'vendor_id' => $this->baru->id]);
        $this->admin = User::factory()->peran(Peran::AdminUpa)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function tanggal(string $waktu): void
    {
        Carbon::setTestNow($waktu);
        CarbonImmutable::setTestNow($waktu);
    }

    private function masuk(string $username)
    {
        return $this->post('/masuk', ['username' => $username, 'password' => 'rahasia123']);
    }

    public function test_hanya_vendor_yang_sedang_berkontrak_dapat_masuk(): void
    {
        // November: vendor lama masuk, vendor baru belum.
        $this->masuk('cv.sejuk')->assertRedirect('/');
        $this->post('/keluar');
        $this->masuk('cv.dingin')->assertSessionHasErrors(['username' => 'Kontrak CV Dingin baru dimulai 1 Desember 2026. Hubungi Admin UPA.']);
        $this->assertGuest();

        // Desember: kebalikannya.
        $this->tanggal('2026-12-01 08:00');
        $this->masuk('cv.sejuk')->assertSessionHasErrors(['username' => 'Kontrak CV Sejuk sudah berakhir pada 30 November 2026. Hubungi Admin UPA.']);
        $this->assertGuest();
        $this->masuk('cv.dingin')->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_hari_terakhir_kontrak_masih_dapat_masuk(): void
    {
        $this->tanggal('2026-11-30 23:59');
        $this->masuk('cv.sejuk')->assertRedirect('/');
    }

    public function test_vendor_yang_sedang_masuk_dikeluarkan_saat_kontrak_berakhir(): void
    {
        $akun = User::where('username', 'cv.sejuk')->firstOrFail();
        $this->actingAs($akun)->get('/pekerjaan')->assertOk();

        $this->tanggal('2026-12-01 00:05');
        $this->actingAs($akun)->get('/pekerjaan')->assertRedirect('/masuk')
            ->assertSessionHasErrors(['username' => 'Kontrak CV Sejuk sudah berakhir pada 30 November 2026. Hubungi Admin UPA.']);
        $this->assertGuest();
    }

    public function test_kontrak_diperpanjang_akun_dapat_dipakai_lagi(): void
    {
        $this->tanggal('2026-12-05 08:00');
        $this->masuk('cv.sejuk')->assertSessionHasErrors('username');

        $this->actingAs($this->admin)->put("/master/vendor/{$this->lama->id}", [
            'nama' => 'CV Sejuk', 'jenis_layanan' => 'keduanya', 'aktif' => 1,
            'kontrak_mulai' => '2026-11-01', 'kontrak_selesai' => '2026-12-31',
        ])->assertRedirect();
        auth()->logout();

        $this->masuk('cv.sejuk')->assertRedirect('/');
    }

    public function test_vendor_dan_akun_nonaktif_ikut_terkunci(): void
    {
        $this->lama->update(['aktif' => false]);
        $this->masuk('cv.sejuk')->assertSessionHasErrors(['username' => 'Vendor CV Sejuk sudah dinonaktifkan. Hubungi Admin UPA.']);

        // Akun yang dinonaktifkan admin saat sedang dipakai langsung dikeluarkan.
        $kajur = User::factory()->peran(Peran::Pelapor)->create();
        $this->actingAs($kajur)->get('/')->assertOk();
        $kajur->update(['aktif' => false]);
        $this->actingAs($kajur->fresh())->get('/')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_status_kontrak_tampil_di_daftar_vendor_dan_pengguna(): void
    {
        $this->tanggal('2026-12-02 08:00');

        $this->actingAs($this->admin)->get('/master/vendor')->assertOk()
            ->assertSeeInOrder(['CV Dingin', '1 Des 2026 – 31 Des 2026', 'Berlaku'])
            ->assertSeeInOrder(['CV Sejuk', '1 Nov 2026 – 30 Nov 2026', 'Berakhir', 'Akun tidak dapat masuk']);

        $this->actingAs($this->admin)->get('/master/pengguna')->assertOk()
            ->assertSeeInOrder(['cv.sejuk', 'Terkunci', 'Kontrak berakhir']);
    }

    public function test_penugasan_perbaikan_hanya_ke_vendor_berkontrak(): void
    {
        $ruang = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)'])->ruang()->create(['nama' => 'R. Kelas I']);
        $aset = Aset::create(['kode_aset' => 'AC-TIL-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 2 PK', 'ruang_id' => $ruang->id]);
        $laporan = LaporanKerusakan::create([
            'nomor' => 'LK-2026-0001', 'tanggal' => '2026-11-20', 'aset_id' => $aset->id, 'pelapor_id' => User::factory()->create()->id,
            'tingkat_kerusakan' => TingkatKerusakan::Berat, 'jenis_kerusakan' => 'AC mati', 'status' => StatusLaporan::Disetujui,
        ]);

        // Pilihan vendor di antrean: hanya yang kontraknya berlaku hari ini.
        $this->actingAs($this->admin)->get('/antrean')->assertOk()
            ->assertSee('<option value="'.$this->lama->id.'">CV Sejuk</option>', false)
            ->assertDontSee('<option value="'.$this->baru->id.'">CV Dingin</option>', false);

        // Jadwal di luar kontrak vendor ditolak.
        $this->actingAs($this->admin)->post("/laporan/{$laporan->id}/tugaskan", [
            'vendor_id' => $this->lama->id, 'tanggal' => '2026-12-02', 'jam' => '08:00',
        ])->assertSessionHasErrors(['vendor_id' => 'Kontrak CV Sejuk sudah berakhir pada 30 November 2026.'], null, 'tugaskan'.$laporan->id);
        $this->assertSame(StatusLaporan::Disetujui, $laporan->fresh()->status);

        $this->actingAs($this->admin)->post("/laporan/{$laporan->id}/tugaskan", [
            'vendor_id' => $this->lama->id, 'tanggal' => '2026-11-23', 'jam' => '08:00',
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->lama->id, $laporan->fresh()->vendor_id);
    }

    public function test_pembagian_perawatan_memakai_vendor_berkontrak_pada_bulan_itu(): void
    {
        $this->seed(KelompokRotasiSeeder::class);
        $perawatan = app(PerawatanService::class);
        $desember = $perawatan->periode(2026, 12);
        $november = $perawatan->periode(2026, 11);

        $this->assertSame(['CV Dingin'], $perawatan->vendorUntuk($desember)->pluck('nama')->all());
        $this->assertSame(['CV Sejuk'], $perawatan->vendorUntuk($november)->pluck('nama')->all());

        $gedung = Gedung::create(['kode' => 'MAR', 'nama' => 'Gedung Mesin', 'kelompok_rotasi_id' => $desember->kelompok_rotasi_id]);
        $this->actingAs($this->admin)->post("/perawatan/{$desember->id}/pembagian", ['vendor' => [$gedung->id => $this->lama->id]])
            ->assertSessionHasErrors('vendor.'.$gedung->id);
        $this->actingAs($this->admin)->post("/perawatan/{$desember->id}/pembagian", ['vendor' => [$gedung->id => $this->baru->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->baru->id, $desember->pembagianVendor()->value('vendor_id'));
    }
}
