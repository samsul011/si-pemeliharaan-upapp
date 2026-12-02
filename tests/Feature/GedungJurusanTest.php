<?php

namespace Tests\Feature;

use App\Enums\JenisLayananVendor;
use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman Gedung untuk akun jurusan: progres perbaikan di gedung milik jurusan. */
class GedungJurusanTest extends TestCase
{
    use RefreshDatabase;

    private User $ti;
    private User $sipil;
    private User $wadir;
    private User $admin;
    private Gedung $gedungTi;
    private Gedung $gedungSipil;
    private Aset $ac1;
    private Aset $ac2;
    private Aset $acSipil;
    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $unitTi = Unit::create(['nama' => 'Teknologi Informasi', 'jenis' => 'jurusan']);
        $unitSipil = Unit::create(['nama' => 'Teknik Sipil', 'jenis' => 'jurusan']);
        $this->gedungTi = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)', 'unit_id' => $unitTi->id]);
        $this->gedungSipil = Gedung::create(['kode' => 'SPL', 'nama' => 'Gedung Sipil', 'unit_id' => $unitSipil->id]);
        $kelas = $this->gedungTi->ruang()->create(['nama' => 'R. Kelas I', 'lantai' => 'Lantai 1']);
        $lab = $this->gedungTi->ruang()->create(['nama' => 'Lab Komputer']);
        $this->ac1 = Aset::create(['kode_aset' => 'AC-TIL-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 2 PK', 'ruang_id' => $kelas->id]);
        $this->ac2 = Aset::create(['kode_aset' => 'AC-TIL-002', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 1 PK', 'ruang_id' => $lab->id]);
        Aset::create(['kode_aset' => 'AC-TIL-003', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Cassette', 'ruang_id' => $lab->id]);
        $this->acSipil = Aset::create(['kode_aset' => 'AC-SPL-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Sipil',
            'ruang_id' => $this->gedungSipil->ruang()->create(['nama' => 'R. Dosen'])->id]);
        $this->vendor = Vendor::create(['nama' => 'CV Sejuk', 'jenis_layanan' => JenisLayananVendor::Perbaikan]);

        $this->ti = User::factory()->peran(Peran::Pelapor)->create(['unit_id' => $unitTi->id, 'name' => 'Jurusan TI']);
        $this->sipil = User::factory()->peran(Peran::Pelapor)->create(['unit_id' => $unitSipil->id, 'name' => 'Jurusan Sipil']);
        $this->wadir = User::factory()->peran(Peran::Wadir)->create();
        $this->admin = User::factory()->peran(Peran::AdminUpa)->create();
    }

    private function lapor(User $user, Aset $aset, string $kerusakan): LaporanKerusakan
    {
        $this->actingAs($user)->post('/laporan', [
            'gedung_id' => $aset->ruang->gedung_id, 'pilihan_aset' => $aset->id,
            'tingkat_kerusakan' => 'sedang', 'jenis_kerusakan' => $kerusakan,
        ])->assertSessionHasNoErrors();
        $this->get('/'); // lewati pesan sukses (flash) berisi nomor laporan

        return LaporanKerusakan::latest('id')->firstOrFail();
    }

    public function test_jurusan_melihat_progres_perbaikan_di_gedungnya(): void
    {
        $milikTi = $this->lapor($this->ti, $this->ac1, 'AC tidak dingin');
        $dariWadir = $this->lapor($this->wadir, $this->ac2, 'AC bocor air');
        $milikSipil = $this->lapor($this->sipil, $this->acSipil, 'AC berisik');

        $this->actingAs($this->ti)->get('/')->assertSee(route('gedung-jurusan'));
        $this->actingAs($this->ti)->get('/gedung-jurusan')->assertOk()
            ->assertSee('Gedung TI (Lama)')->assertDontSee('Gedung Sipil')
            ->assertSee($milikTi->nomor)->assertSee($dariWadir->nomor)->assertDontSee($milikSipil->nomor)
            ->assertSee('Menunggu persetujuan Wakil Direktur II.')
            ->assertSee('R. Kelas 1 · Lantai 1')->assertSee('AC-TIL-003')->assertSee('Normal');

        // Laporan dari pihak lain di gedung milik jurusan juga dapat dibuka; laporan jurusan lain tidak.
        $this->actingAs($this->ti)->get("/laporan/{$dariWadir->id}")->assertOk();
        $this->actingAs($this->ti)->get("/laporan/{$milikSipil->id}")->assertForbidden();
        $this->actingAs($this->sipil)->get("/laporan/{$milikTi->id}")->assertForbidden();

        // Progres mengikuti status: disetujui, lalu dikerjakan vendor sesuai jadwal.
        $this->actingAs($this->wadir)->post("/laporan/{$milikTi->id}/setujui");
        $this->actingAs($this->ti)->get('/gedung-jurusan')->assertSee('Disetujui, menunggu UPA menugaskan vendor.');
        $this->actingAs($this->admin)->post("/laporan/{$milikTi->id}/tugaskan", [
            'vendor_id' => $this->vendor->id, 'tanggal' => now()->addDay()->format('Y-m-d'), 'jam' => '08:00',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->ti)->get('/gedung-jurusan')->assertSee('Dikerjakan CV Sejuk, jadwal');
    }

    public function test_jurusan_tidak_dapat_membuka_gedung_jurusan_lain(): void
    {
        $milikSipil = $this->lapor($this->sipil, $this->acSipil, 'AC berisik');

        $this->actingAs($this->ti)->get('/gedung-jurusan?gedung_id='.$this->gedungSipil->id)->assertOk()
            ->assertSee('Gedung TI (Lama)')->assertDontSee('Gedung Sipil')->assertDontSee($milikSipil->nomor);
    }

    public function test_jurusan_tanpa_gedung_dan_peran_lain(): void
    {
        $tanpaGedung = User::factory()->peran(Peran::Pelapor)->create([
            'unit_id' => Unit::create(['nama' => 'Akuntansi', 'jenis' => 'jurusan'])->id,
        ]);
        $this->actingAs($tanpaGedung)->get('/gedung-jurusan')->assertOk()->assertSee('Belum ada gedung untuk jurusan ini');

        // Menu Gedung hanya untuk akun jurusan/unit.
        $this->actingAs($this->ti)->get('/')->assertSee('Gedung');
        foreach ([$this->wadir, $this->admin] as $user) {
            $this->actingAs($user)->get('/gedung-jurusan')->assertForbidden();
        }
    }
}
