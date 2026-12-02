<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Enums\StatusLaporan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private Gedung $gedung;
    private Aset $aset;
    private User $pelapor;
    private User $wadir;

    protected function setUp(): void
    {
        parent::setUp();

        $unit = Unit::create(['nama' => 'Teknologi Informasi', 'jenis' => 'jurusan']);
        $this->gedung = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)']);
        $ruang = $this->gedung->ruang()->create(['nama' => 'R. Kelas I', 'lantai' => 'Lantai 1']);
        $this->aset = Aset::create(['kode_aset' => 'AC-TIL-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split 2 PK', 'ruang_id' => $ruang->id]);
        $this->pelapor = User::factory()->peran(Peran::Pelapor)->create(['unit_id' => $unit->id]);
        $this->wadir = User::factory()->peran(Peran::Wadir)->create();
    }

    private function kirim(User $user, array $isian = [])
    {
        return $this->actingAs($user)->post('/laporan', array_merge([
            'gedung_id' => $this->gedung->id,
            'pilihan_aset' => $this->aset->id,
            'tingkat_kerusakan' => 'sedang',
            'jenis_kerusakan' => 'AC tidak dingin',
        ], $isian));
    }

    public function test_pelapor_membuat_laporan_berstatus_dilaporkan(): void
    {
        $this->actingAs($this->pelapor)->get('/laporan/buat?gedung_id='.$this->gedung->id)
            ->assertOk()->assertSee('AC-TIL-001')->assertSee('R. Kelas 1');

        $this->kirim($this->pelapor)->assertRedirect();

        $laporan = LaporanKerusakan::firstOrFail();
        $this->assertSame('LK-'.now()->year.'-0001', $laporan->nomor);
        $this->assertSame(StatusLaporan::Dilaporkan, $laporan->status);
        $this->assertSame($this->pelapor->unit_id, $laporan->unit_id);
        $this->assertCount(1, $laporan->riwayatStatus);

        $this->actingAs($this->pelapor)->get('/laporan/'.$laporan->id)
            ->assertOk()->assertSee($laporan->nomor)->assertSee('AC tidak dingin');
    }

    public function test_isian_wajib_divalidasi(): void
    {
        $this->actingAs($this->pelapor)
            ->post('/laporan', ['gedung_id' => $this->gedung->id])
            ->assertSessionHasErrors(['pilihan_aset', 'tingkat_kerusakan', 'jenis_kerusakan']);

        $this->assertSame(0, LaporanKerusakan::count());
    }

    public function test_alat_belum_terdaftar_dicatat_dengan_kode_baru(): void
    {
        $this->kirim($this->pelapor, [
            'pilihan_aset' => 'baru',
            'baru_nama' => 'Mesin Bubut',
            'baru_ruang' => 'Bengkel 1',
            'baru_lantai' => 'Lantai 1',
        ])->assertRedirect();

        $aset = Aset::where('nama', 'Mesin Bubut')->firstOrFail();
        $this->assertSame('AC-TIL-002', $aset->kode_aset);
        $this->assertSame($aset->id, LaporanKerusakan::firstOrFail()->aset_id);
    }

    public function test_aset_dari_gedung_lain_ditolak(): void
    {
        $lain = Gedung::create(['kode' => 'TIB', 'nama' => 'Gedung TI (Baru)']);

        $this->kirim($this->pelapor, ['gedung_id' => $lain->id])->assertSessionHasErrors('pilihan_aset');
        $this->assertSame(0, LaporanKerusakan::count());
    }

    public function test_foto_disimpan_dan_hanya_dapat_dilihat_yang_berhak(): void
    {
        Storage::fake('local');

        $this->kirim($this->pelapor, ['foto' => UploadedFile::fake()->image('ac.jpg')]);
        $laporan = LaporanKerusakan::firstOrFail();
        Storage::disk('local')->assertExists($laporan->foto);

        $this->actingAs($this->pelapor)->get("/laporan/{$laporan->id}/foto")->assertOk();
        $lain = User::factory()->peran(Peran::Pelapor)->create();
        $this->actingAs($lain)->get("/laporan/{$laporan->id}/foto")->assertNotFound();
    }

    public function test_wadir_menyetujui_laporan(): void
    {
        $this->kirim($this->pelapor);
        $laporan = LaporanKerusakan::firstOrFail();

        $this->actingAs($this->wadir)->get('/persetujuan')->assertOk()->assertSee($laporan->nomor);
        $this->actingAs($this->wadir)->post("/laporan/{$laporan->id}/setujui")->assertRedirect();

        $laporan->refresh();
        $this->assertSame(StatusLaporan::Disetujui, $laporan->status);
        $this->assertSame($this->wadir->id, $laporan->disetujui_oleh);
        $this->assertNotNull($laporan->disetujui_at);
        $this->assertCount(2, $laporan->riwayatStatus);

        // Persetujuan kedua tidak mengubah apa pun.
        $this->actingAs($this->wadir)->post("/laporan/{$laporan->id}/setujui");
        $this->assertCount(2, $laporan->fresh()->riwayatStatus);

        $this->actingAs($this->wadir)->get('/persetujuan')
            ->assertDontSee(route('laporan.setujui', $laporan))
            ->assertSee('Tidak ada laporan yang menunggu persetujuan.');
    }

    public function test_pelapor_tidak_dapat_menyetujui(): void
    {
        $this->kirim($this->pelapor);
        $laporan = LaporanKerusakan::firstOrFail();

        $this->actingAs($this->pelapor)->post("/laporan/{$laporan->id}/setujui")->assertForbidden();
        $this->assertSame(StatusLaporan::Dilaporkan, $laporan->fresh()->status);
    }

    public function test_pelapor_hanya_melihat_laporannya_sendiri(): void
    {
        $this->kirim($this->pelapor);
        $laporan = LaporanKerusakan::firstOrFail();
        $lain = User::factory()->peran(Peran::Pelapor)->create();

        $this->actingAs($lain)->get('/laporan')->assertOk()->assertDontSee(route('laporan.show', $laporan));
        $this->actingAs($lain)->get("/laporan/{$laporan->id}")->assertForbidden();

        foreach ([Peran::Wadir, Peran::AdminUpa] as $peran) {
            $user = User::factory()->peran($peran)->create();
            $this->actingAs($user)->get('/laporan')->assertOk()->assertSee(route('laporan.show', $laporan));
        }
    }

    public function test_hanya_pelapor_dan_wadir_yang_dapat_membuat_laporan(): void
    {
        foreach ([Peran::AdminUpa, Peran::Vendor] as $peran) {
            $user = User::factory()->peran($peran)->create();
            $this->actingAs($user)->get('/laporan/buat')->assertForbidden();
        }

        $this->actingAs($this->wadir)->get('/laporan/buat')->assertOk()->assertSee('Buat Laporan Kerusakan');
        $this->actingAs($this->wadir)->get('/')->assertOk()->assertSee('Buat laporan kerusakan')->assertDontSee('permintaan khusus');
    }

    public function test_laporan_wadir_langsung_disetujui_tetapi_tidak_didahulukan(): void
    {
        $this->kirim($this->pelapor);
        $laporanJurusan = LaporanKerusakan::firstOrFail();
        $this->actingAs($this->wadir)->post("/laporan/{$laporanJurusan->id}/setujui");

        $this->kirim($this->wadir)->assertRedirect();
        $laporanWadir = LaporanKerusakan::latest('id')->firstOrFail();

        $this->assertSame(StatusLaporan::Disetujui, $laporanWadir->status);
        $this->assertSame($this->wadir->id, $laporanWadir->disetujui_oleh);
        $this->assertNull($laporanWadir->unit_id);
        $this->assertCount(2, $laporanWadir->riwayatStatus);
        $this->actingAs($this->wadir)->get('/akun'); // lewati pesan sukses (flash) dari pengiriman laporan
        $this->actingAs($this->wadir)->get('/persetujuan')->assertDontSee($laporanWadir->nomor);

        $antrean = app(\App\Services\AntreanService::class)->susun();
        $this->assertSame([$laporanJurusan->id, $laporanWadir->id], $antrean->pluck('laporan.id')->all());
    }

    public function test_pencarian_dan_filter_status(): void
    {
        $this->kirim($this->pelapor);
        $laporan = LaporanKerusakan::firstOrFail();
        $admin = User::factory()->peran(Peran::AdminUpa)->create();

        $url = route('laporan.show', $laporan);
        $this->actingAs($admin)->get('/laporan?q=AC-TIL')->assertSee($url);
        $this->actingAs($admin)->get('/laporan?q=tidak-ada')->assertDontSee($url);
        $this->actingAs($admin)->get('/laporan?status=selesai')->assertDontSee($url);
        $this->actingAs($admin)->get('/laporan?status=dilaporkan')->assertSee($url);
    }
}
