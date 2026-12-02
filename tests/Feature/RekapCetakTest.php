<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use App\Http\Controllers\CetakController;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\JadwalPerawatan;
use App\Models\KartuPerawatan;
use App\Models\LaporanKerusakan;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PerawatanService;
use App\Services\RekapService;
use Database\Seeders\DatabaseSeeder;
use Tests\Seeders\DataUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/** Tahap 7: riwayat aset, rekap kegiatan & biaya, dan cetak formulir PDF. */
class RekapCetakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-10 09:00'); // November: kelompok 3
        Storage::fake('local');
        $this->seed([DatabaseSeeder::class, DataUjiSeeder::class]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function akun(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    /** Akun teknisi vendor lain (Vendor B) untuk menguji pembatasan akses antarvendor. */
    private function vendorLain(): User
    {
        return User::factory()->peran(\App\Enums\Peran::Vendor)->create(['vendor_id' => Vendor::where('nama', 'Vendor B')->value('id')]);
    }

    private function asetTi(): Aset
    {
        return Aset::where('kode_aset', 'AC-TIL-001')->firstOrFail();
    }

    private function jadwal(): JadwalPerawatan
    {
        return app(PerawatanService::class)->periodeBerjalan();
    }

    /** Satu perbaikan sampai selesai, biaya Rp 500.000. */
    private function perbaikanSelesai(): LaporanKerusakan
    {
        $aset = $this->asetTi();
        $this->actingAs($this->akun('kajur.ti'))->post('/laporan', [
            'gedung_id' => $aset->ruang->gedung_id, 'pilihan_aset' => $aset->id,
            'tingkat_kerusakan' => 'sedang', 'jenis_kerusakan' => 'AC tidak dingin',
        ]);
        $laporan = LaporanKerusakan::latest('id')->firstOrFail();
        $this->actingAs($this->akun('wadir2'))->post("/laporan/{$laporan->id}/setujui");
        $this->actingAs($this->akun('admin.upa'))->post("/laporan/{$laporan->id}/tugaskan", [
            'vendor_id' => Vendor::where('nama', 'Vendor A')->value('id'),
            'tanggal' => '2026-11-10', 'jam' => '10:00',
        ]);
        // Vendor mengisi kartu lengkap (foto sebelum dan sesudah, uraian, material): laporan langsung Selesai.
        $this->actingAs($this->akun('vendor.a'))->post("/laporan/{$laporan->id}/kartu", [
            'nama_teknisi' => 'Budi', 'kegiatan_sebelum' => 'Bongkar AC', 'kegiatan_sesudah' => 'Pasang AC',
            'uraian_pekerjaan' => 'Mengganti kapasitor', 'tanggal_pengerjaan' => '2026-11-10',
            'material' => [['nama' => 'Kapasitor 35 uF', 'kode' => 'KP-35', 'harga' => 500000]],
            'sebelum' => [UploadedFile::fake()->image('sebelum.jpg', 1200, 900)],
            'sesudah' => [UploadedFile::fake()->image('sesudah-1.jpg', 1200, 900), UploadedFile::fake()->image('sesudah-2.jpg', 900, 1200)],
        ])->assertSessionHasNoErrors();

        $laporan->refresh();
        $this->assertSame(StatusLaporan::Selesai, $laporan->status);

        return $laporan;
    }

    /** Satu kartu perawatan sampai selesai, biaya Rp 150.000 (gedung TI Lama dibagikan ke Vendor A). */
    private function perawatanSelesai(): KartuPerawatan
    {
        $aset = $this->asetTi();
        $gedung = $aset->ruang->gedung;
        $gedung->update(['kelompok_rotasi_id' => $this->jadwal()->kelompok_rotasi_id]);
        app(PerawatanService::class)->simpanPembagian($this->jadwal(), [$gedung->id => Vendor::where('nama', 'Vendor A')->value('id')]);

        // Vendor mengisi kartu: foto, uraian, dan material.
        $this->actingAs($this->akun('vendor.a'))->post("/perawatan-vendor/unit/{$aset->id}", [
            'nama_teknisi' => 'Andi',
            'uraian_pekerjaan' => 'Cuci indoor dan outdoor',
            'material' => [['nama' => 'Freon R32', 'kode' => '', 'harga' => 150000]],
            'cleaning_indoor' => [UploadedFile::fake()->image('indoor.jpg', 1200, 900)],
            'cleaning_outdoor' => [UploadedFile::fake()->image('outdoor.jpg', 1200, 900)],
        ])->assertSessionHasNoErrors();
        $kartu = KartuPerawatan::firstOrFail();
        $this->assertSame(StatusKartu::Selesai, $kartu->fresh()->status);

        return $kartu->fresh();
    }

    public function test_riwayat_aset_menampilkan_perbaikan_dan_perawatan_beserta_biaya(): void
    {
        $laporan = $this->perbaikanSelesai();
        $kartu = $this->perawatanSelesai();

        $this->actingAs($this->akun('admin.upa'))->get('/aset/'.$this->asetTi()->id)->assertOk()
            ->assertSee($laporan->nomor)
            ->assertSee($kartu->nomor)
            ->assertSee('Rp 650.000');
    }

    public function test_rekap_menghitung_kegiatan_dan_biaya(): void
    {
        $this->perbaikanSelesai();
        $this->perawatanSelesai();

        $r = app(RekapService::class)->susun(2026, 11);
        $this->assertSame(1, $r['perbaikan']['masuk']);
        $this->assertSame(1, $r['perbaikan']['selesai']);
        $this->assertSame(500000, $r['perbaikan']['biaya']);
        $this->assertSame('Vendor A', $r['perbaikan']['per_vendor'][0]['nama']);
        $this->assertSame('Teknologi Informasi', $r['perbaikan']['per_unit'][0]['nama']);
        $this->assertSame(1, $r['perawatan']['selesai']);
        $this->assertSame(150000, $r['perawatan']['biaya']);
        $this->assertSame(650000, $r['total_biaya']);

        // Setahun: 12 bulan, target perawatan = 3 putaran x jumlah AC semua kelompok.
        $tahun = app(RekapService::class)->susun(2026);
        $this->assertCount(12, $tahun['perawatan']['per_bulan']);
        $this->assertSame(3 * Aset::where('kategori', 'ac')->where('aktif', true)->count(), $tahun['perawatan']['target']);
        $this->assertSame(650000, $tahun['total_biaya']);

        // Bulan lain kosong.
        $this->assertSame(0, app(RekapService::class)->susun(2026, 10)['total_biaya']);

        $this->actingAs($this->akun('admin.upa'))->get('/rekap')->assertOk()
            ->assertSee('November 2026')->assertSee('Rp 650.000')
            ->assertSee('Histori laporan')->assertDontSee('Status laporan yang masuk')
            ->assertDontSee('Disetujui')->assertDontSee('Dikerjakan');
        $this->actingAs($this->akun('admin.upa'))->get('/rekap?tahun=2026&bulan=0')->assertOk()->assertSee('Tahun 2026');
    }

    public function test_rekap_dapat_dicetak_dan_diunduh_excel(): void
    {
        $this->perbaikanSelesai();
        $this->perawatanSelesai();

        $pdf = $this->actingAs($this->akun('admin.upa'))->get('/rekap/pdf?tahun=2026&bulan=11');
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->actingAs($this->akun('admin.upa'))->get('/rekap/excel?tahun=2026&bulan=11');
        $excel->assertOk()->assertDownload('Rekap-november-2026.xlsx');

        $reader = new Reader();
        $reader->open($excel->baseResponse->getFile()->getPathname());
        $lembar = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $baris = [];
            foreach ($sheet->getRowIterator() as $row) {
                $baris[] = $row->toArray();
            }
            $lembar[$sheet->getName()] = $baris;
        }
        $reader->close();

        $this->assertSame(['Ringkasan', 'Perbaikan', 'Perawatan'], array_keys($lembar));
        $this->assertCount(2, $lembar['Perbaikan']); // judul + 1 laporan
        $this->assertSame(500000, (int) $lembar['Perbaikan'][1][12]);
        $this->assertSame('Kode alat', $lembar['Perbaikan'][0][2]);
        $this->assertCount(2, $lembar['Perawatan']);
        $this->assertSame('LP-2026-0001', $lembar['Perawatan'][1][0]);
    }

    public function test_rekap_untuk_wadir_dan_admin_upa(): void
    {
        foreach (['kajur.ti', 'vendor.a'] as $u) {
            $this->actingAs($this->akun($u))->get('/rekap')->assertForbidden();
            $this->actingAs($this->akun($u))->get('/')->assertDontSee('href="'.route('rekap.index').'"', false);
        }
        foreach (['wadir2', 'admin.upa'] as $u) {
            $this->actingAs($this->akun($u))->get('/')->assertSee(route('rekap.index'));
            $this->actingAs($this->akun($u))->get('/rekap')->assertOk();
            $this->actingAs($this->akun($u))->get('/rekap/pdf?tahun=2026&bulan=11')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
    }

    public function test_arsip_kartu_perawatan_saring_gedung_lalu_kelas(): void
    {
        $kartu = $this->perawatanSelesai();
        $aset = $kartu->aset;
        $gedung = $aset->ruang->gedung;
        $admin = $this->akun('admin.upa');

        // Tab di menu Rekap.
        $this->actingAs($admin)->get('/rekap')->assertOk()
            ->assertSee(route('rekap.kartu', 'perawatan'))->assertSee(route('rekap.kartu', 'perbaikan'));

        // Semua kartu selesai tampil; daftar gedung memuat semua gedung, kelas baru dapat dipilih setelah gedung dipilih.
        $this->actingAs($admin)->get('/rekap/kartu/perawatan')->assertOk()
            ->assertSee($kartu->nomor)->assertSee('Pilih gedung dulu')
            ->assertSee('<option value="'.$gedung->id.'" >'.$gedung->nama.' (1)</option>', false)
            ->assertSee('Gedung Kemaritiman (0)</option>', false);

        // Periode tanpa kartu tetap menampilkan semua gedung untuk dipilih.
        $this->actingAs($admin)->get('/rekap/kartu/perawatan?tahun=2026&bulan=10')->assertOk()
            ->assertSee('Belum ada kartu perawatan yang selesai')
            ->assertSee('>'.$gedung->nama.' (0)</option>', false);

        // Gedung dapat diketik: nama lengkap, kode, atau sebagian nama.
        foreach ([$gedung->nama, mb_strtolower($gedung->kode), 'ti (lama'] as $ketik) {
            $this->actingAs($admin)->get('/rekap/kartu/perawatan?gedung='.urlencode($ketik))->assertOk()
                ->assertSee('value="'.$gedung->id.'" selected', false)->assertSee('Semua kelas di gedung ini')
                ->assertSee($aset->ruang->nama.($aset->ruang->lantai ? ' · '.$aset->ruang->lantai : '').' (1)')
                ->assertSee('Tampilkan semua gedung')->assertSee($kartu->nomor);
        }
        // Kata yang sama didahulukan: "ti" memilih gedung TI, bukan gedung lain yang namanya memuat "ti".
        $this->actingAs($admin)->get('/rekap/kartu/perawatan?gedung=ti')->assertOk()
            ->assertSee('value="'.\App\Models\Gedung::where('nama', 'Gedung TI (Baru)')->value('id').'" selected', false);
        $this->actingAs($admin)->get('/rekap/kartu/perawatan?gedung=kemar')->assertOk()
            ->assertSee('value="'.\App\Models\Gedung::where('nama', 'Gedung Kemaritiman')->value('id').'" selected', false);
        $this->actingAs($admin)->get('/rekap/kartu/perawatan?gedung=Gedung+Tidak+Ada')->assertOk()
            ->assertSee('Gedung "Gedung Tidak Ada" tidak ditemukan.', false)->assertSee('Pilih gedung dulu');

        $this->actingAs($admin)->get("/rekap/kartu/perawatan?gedung_id={$gedung->id}&ruang_id={$aset->ruang_id}")->assertOk()
            ->assertSee($kartu->nomor)->assertSee('name="kartu[]" value="'.$kartu->id.'"', false);

        // Kelas lain di gedung yang sama (ikut tampil di pilihan dengan jumlah 0) tidak memuat kartu ini.
        $kelasLain = \App\Models\Ruang::where('gedung_id', $gedung->id)->where('id', '!=', $aset->ruang_id)->firstOrFail();
        $this->actingAs($admin)->get("/rekap/kartu/perawatan?gedung={$gedung->kode}&ruang_id={$kelasLain->id}")->assertOk()
            ->assertSee($kelasLain->nama)->assertDontSee($kartu->nomor)->assertSee('Belum ada kartu perawatan yang selesai');
        $this->actingAs($admin)->get('/rekap/kartu/perawatan?tahun=2025')->assertOk()
            ->assertDontSee($kartu->nomor)->assertSee('Belum ada kartu perawatan yang selesai');
        $this->actingAs($admin)->get('/rekap/kartu/perawatan?tahun=2026&bulan=11')->assertSee($kartu->nomor);

        // Kartu yang belum selesai tidak masuk arsip.
        $kartu->update(['status' => StatusKartu::MenungguIsian]);
        $this->actingAs($admin)->get('/rekap/kartu/perawatan')->assertDontSee($kartu->nomor);
        $kartu->update(['status' => StatusKartu::Selesai]);

        // Cetak kartu terpilih.
        $this->actingAs($admin)->get("/rekap/kartu/perawatan/cetak?kartu[]={$kartu->id}")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($admin)->from('/rekap/kartu/perawatan')->get('/rekap/kartu/perawatan/cetak')
            ->assertRedirect('/rekap/kartu/perawatan')->assertSessionHasErrors('kartu');
        $banyak = http_build_query(['kartu' => range(1, CetakController::MAKS_CETAK_ARSIP + 1)]);
        $this->actingAs($admin)->from('/rekap/kartu/perawatan')->get('/rekap/kartu/perawatan/cetak?'.$banyak)
            ->assertSessionHasErrors(['kartu' => 'Paling banyak '.CetakController::MAKS_CETAK_ARSIP.' kartu sekali cetak.']);

        // Wakil Direktur juga (sama seperti Rekap); Wakil Direktur dapat membuka dan mencetak kartunya, tanpa paraf.
        foreach (['admin.upa', 'wadir2'] as $u) {
            $this->actingAs($this->akun($u))->get('/rekap/kartu/perawatan')->assertOk()->assertSee($kartu->nomor);
            $this->actingAs($this->akun($u))->get("/rekap/kartu/perawatan/cetak?kartu[]={$kartu->id}")->assertOk();
        }
        $this->actingAs($this->akun('wadir2'))->get("/perawatan/kartu/{$kartu->id}")->assertOk()->assertDontSee('Simpan paraf');
        $this->actingAs($this->akun('wadir2'))->get("/perawatan/kartu/{$kartu->id}/cetak")->assertOk();
        foreach (['kajur.ti'] as $u) {
            $this->actingAs($this->akun($u))->get('/rekap/kartu/perawatan')->assertForbidden();
            $this->actingAs($this->akun($u))->get("/rekap/kartu/perawatan/cetak?kartu[]={$kartu->id}")->assertForbidden();
        }
    }

    public function test_arsip_kartu_perbaikan_dan_cetak_beberapa_laporan(): void
    {
        $laporan = $this->perbaikanSelesai();
        $gedung = $laporan->aset->ruang->gedung;
        $admin = $this->akun('admin.upa');

        $this->actingAs($admin)->get('/rekap/kartu/perbaikan')->assertOk()
            ->assertSee($laporan->nomor)->assertSee('AC tidak dingin')->assertSee('Rp 500.000');
        $this->actingAs($admin)->get("/rekap/kartu/perbaikan?gedung_id={$gedung->id}&ruang_id={$laporan->aset->ruang_id}")
            ->assertSee($laporan->nomor);
        $this->actingAs($admin)->get('/rekap/kartu/perbaikan?tahun=2026&bulan=10')->assertDontSee($laporan->nomor);
        $this->actingAs($admin)->get('/rekap/kartu/perawatan')->assertDontSee($laporan->nomor);

        // Cetak: formulir dan lembar foto setiap laporan (2 halaman per laporan).
        $pdf = $this->actingAs($admin)->get("/rekap/kartu/perbaikan/cetak?kartu[]={$laporan->id}")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertSame(2, preg_match_all('#/Type\s*/Page\b(?!s)#', $pdf));

        // Kumpulan beberapa laporan: setiap laporan mulai di halaman baru.
        $laporan->load(['aset.ruang.gedung.unit', 'unit', 'pelapor', 'penyetuju', 'vendor', 'kartuPerbaikan.material', 'kartuPerbaikan.foto']);
        $item = ['laporan' => $laporan, 'kartu' => $laporan->kartuPerbaikan, 'grupFoto' => []];
        $html = view('cetak.laporan-kumpulan', ['daftar' => [$item, $item], 'judul' => 'Arsip'])->render();
        $this->assertSame(2, substr_count($html, 'LAPORAN KERUSAKAN</td>'));
        $this->assertSame(1, substr_count($html, '<div class="halaman-baru">'));
    }

    public function test_cetak_formulir_laporan_kerusakan_dan_kartu_perbaikan(): void
    {
        $laporan = $this->perbaikanSelesai();

        foreach (['kajur.ti', 'admin.upa'] as $u) {
            $res = $this->actingAs($this->akun($u))->get("/laporan/{$laporan->id}/cetak");
            $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
        $this->actingAs($this->akun('admin.upa'))->get("/laporan/{$laporan->id}")->assertSee('Cetak formulir (PDF)');

        // Pelapor jurusan lain tidak boleh mencetak; vendor hanya mencetak pekerjaannya sendiri.
        $lain = User::factory()->peran(Peran::Pelapor)->create(['unit_id' => Unit::create(['nama' => 'Akuntansi', 'jenis' => 'jurusan'])->id]);
        $this->actingAs($lain)->get("/laporan/{$laporan->id}/cetak")->assertForbidden();
        $this->actingAs($this->akun('vendor.a'))->get("/laporan/{$laporan->id}/cetak")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->akun('vendor.a'))->get("/laporan/{$laporan->id}")->assertOk()->assertSee('Cetak formulir (PDF)');
        $this->actingAs($this->vendorLain())->get("/laporan/{$laporan->id}/cetak")->assertForbidden();
    }

    public function test_isi_formulir_sesuai_data(): void
    {
        $laporan = $this->perbaikanSelesai()->load(['aset.ruang.gedung', 'unit', 'pelapor', 'penyetuju', 'vendor', 'kartuPerbaikan.material']);
        $kartu = $laporan->kartuPerbaikan;

        $html = view('cetak.laporan', compact('laporan', 'kartu'))->render();
        $this->assertStringContainsString($laporan->nomor, $html);
        $this->assertStringContainsString('AC-TIL-001', $html);
        $this->assertStringContainsString('FM-Polnes-11-02-03/R3', $html);
        $this->assertStringContainsString('KP-35', $html);
        $this->assertStringNotContainsString('Kapasitor 35 uF', $html); // kolom No. Inventaris hanya berisi kode
        $this->assertStringContainsString('Rp 500.000', $html);
        // Kolom pemeriksa dikosongkan untuk tanda tangan di kertas.
        $this->assertStringContainsString('Teknisi UPA. PP', $html);
        $this->assertStringContainsString('Ka. UPA. PP', $html);
        $this->assertStringNotContainsString('Disetujui</span>', $html);
    }

    public function test_cetak_laporan_memuat_lembar_foto_perbaikan(): void
    {
        $laporan = $this->perbaikanSelesai();

        // Halaman 1 formulir, halaman 2 lembar foto dokumentasi.
        $pdf = $this->actingAs($this->akun('admin.upa'))->get("/laporan/{$laporan->id}/cetak")->assertOk()->getContent();
        $this->assertSame(2, preg_match_all('#/Type\s*/Page\b(?!s)#', $pdf));

        $laporan->load(['aset.ruang.gedung.unit', 'unit', 'pelapor', 'penyetuju', 'vendor', 'kartuPerbaikan.material', 'kartuPerbaikan.foto']);
        $kartu = $laporan->kartuPerbaikan;
        $grupFoto = \App\Http\Controllers\CetakController::grupFotoPerbaikan($kartu);

        $this->assertSame(['BONGKAR AC', 'PASANG AC'], array_column($grupFoto, 'label'));
        $this->assertSame([1, 2], array_map(fn ($g) => count($g['foto']), $grupFoto));

        $html = view('cetak.laporan', compact('laporan', 'kartu', 'grupFoto'))->render();
        $this->assertStringContainsString('KEGIATAN PERBAIKAN AC TAHUN 2026', $html);
        $this->assertStringContainsString('UNIT KERJA PENGGUNA AC : '.mb_strtoupper($laporan->unit->nama), $html);
        $this->assertStringContainsString('LOKASI : '.mb_strtoupper($laporan->aset->ruang->nama), $html);
        $this->assertStringContainsString('BONGKAR AC', $html);
        $this->assertStringContainsString('PASANG AC', $html);
    }

    public function test_cetak_kartu_perawatan_satuan_dan_per_kelas(): void
    {
        $kartu = $this->perawatanSelesai();
        $jadwal = $this->jadwal();
        $gedung = $this->asetTi()->ruang->gedung;

        foreach (['kajur.ti', 'admin.upa'] as $u) {
            $this->actingAs($this->akun($u))->get("/perawatan/kartu/{$kartu->id}/cetak")
                ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }

        // Vendor mencetak kartunya sendiri, vendor lain tidak.
        $vendor = $this->akun('vendor.a');
        $this->actingAs($vendor)->get("/perawatan/kartu/{$kartu->id}/cetak")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($vendor)->get("/perawatan/kartu/{$kartu->id}")->assertOk()->assertSee('Cetak (PDF)');
        $this->actingAs($this->vendorLain())->get("/perawatan/kartu/{$kartu->id}/cetak")->assertForbidden();

        // Cetak per kelas: pilih ruang, lalu unit AC yang dicentang.
        $ruang = $kartu->aset->ruang;
        foreach (['admin.upa'] as $u) {
            $this->actingAs($this->akun($u))->get("/perawatan/{$jadwal->id}/gedung/{$gedung->id}/pilih-cetak")
                ->assertOk()->assertSee($ruang->nama)->assertDontSee($kartu->aset->kode_aset);
            $this->actingAs($this->akun($u))->get("/perawatan/{$jadwal->id}/gedung/{$gedung->id}/pilih-cetak?ruang={$ruang->id}")
                ->assertOk()->assertSee($kartu->aset->kode_aset)->assertSee('name="kartu[]" value="'.$kartu->id.'"', false);
            $this->actingAs($this->akun($u))->get("/perawatan/{$jadwal->id}/gedung/{$gedung->id}/cetak?ruang={$ruang->id}&kartu[]={$kartu->id}")
                ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }

        // Tanpa unit yang dipilih tidak mencetak satu gedung sekaligus.
        $this->actingAs($this->akun('admin.upa'))->get("/perawatan/{$jadwal->id}/gedung/{$gedung->id}/cetak?ruang={$ruang->id}")
            ->assertRedirect("/perawatan/{$jadwal->id}/gedung/{$gedung->id}/pilih-cetak?ruang={$ruang->id}")
            ->assertSessionHasErrors('kartu');

        // Vendor tidak dapat membuka halaman cetak; kartu gedung lain tidak ikut tercetak.
        $this->actingAs($vendor)->get("/perawatan/{$jadwal->id}/gedung/{$gedung->id}/pilih-cetak")->assertForbidden();
        $this->actingAs($vendor)->get("/perawatan/{$jadwal->id}/gedung/{$gedung->id}/cetak?kartu[]={$kartu->id}")->assertForbidden();
        $lain = Gedung::where('kode', '!=', $gedung->kode)->firstOrFail();
        $this->actingAs($this->akun('admin.upa'))->get("/perawatan/{$jadwal->id}/gedung/{$lain->id}/pilih-cetak")
            ->assertOk()->assertSee('Belum ada kartu perawatan');
        $this->actingAs($this->akun('admin.upa'))->get("/perawatan/{$jadwal->id}/gedung/{$lain->id}/cetak?kartu[]={$kartu->id}")
            ->assertSessionHasErrors('kartu');
    }
}
