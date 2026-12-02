<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\StatusKartu;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\JadwalPerawatan;
use App\Models\KartuPerawatan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PerawatanService;
use Database\Seeders\DatabaseSeeder;
use Tests\Seeders\DataUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerawatanTest extends TestCase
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

    private function jadwal(): JadwalPerawatan
    {
        return app(PerawatanService::class)->periodeBerjalan();
    }

    /** Membagikan gedung TI (Lama) ke Vendor A untuk bulan berjalan dan mengembalikan satu unit AC-nya. */
    private function bagikanGedungTi(): Aset
    {
        // Gedung TI (Lama) termasuk kelompok 2; untuk uji, gedung dipindah ke kelompok bulan ini.
        $gedung = Gedung::where('kode', 'TIL')->firstOrFail();
        $gedung->update(['kelompok_rotasi_id' => $this->jadwal()->kelompok_rotasi_id]);
        $vendorA = Vendor::where('nama', 'Vendor A')->firstOrFail();
        app(PerawatanService::class)->simpanPembagian($this->jadwal(), [$gedung->id => $vendorA->id]);

        return Aset::where('kode_aset', 'AC-TIL-001')->firstOrFail();
    }

    /** Vendor mengisi dan mengirim kartu satu unit: foto Cleaning Indoor/Outdoor, uraian, dan material. */
    private function kirim(Aset $aset, array $isian = [])
    {
        return $this->actingAs($this->akun('vendor.a'))->post("/perawatan-vendor/unit/{$aset->id}", array_merge([
            'nama_teknisi' => 'Andi',
            'uraian_pekerjaan' => 'Cuci indoor dan outdoor',
            'material' => [['nama' => 'Freon R32 (tambah)', 'kode' => '', 'harga' => 150000]],
            'cleaning_indoor' => [UploadedFile::fake()->image('indoor.jpg', 1200, 900)],
            'cleaning_outdoor' => [UploadedFile::fake()->image('outdoor.jpg', 1200, 900)],
        ], $isian));
    }

    public function test_periode_dibuat_otomatis_sesuai_kelompok_rotasi(): void
    {
        $this->actingAs($this->akun('admin.upa'))->get('/perawatan')->assertOk()
            ->assertSee('November 2026')->assertSee('Kelompok 3')->assertSee('208');

        $jadwal = JadwalPerawatan::firstOrFail();
        $this->assertSame(3, $jadwal->kelompokRotasi->nomor);

        $this->actingAs($this->akun('admin.upa'))->get('/perawatan?tahun=2026&bulan=1')->assertOk()->assertSee('Kelompok 1')->assertSee('202');
    }

    public function test_bagi_otomatis_memisahkan_gedung_lab_dan_menyeimbangkan_beban(): void
    {
        $jadwal = $this->jadwal();
        $this->actingAs($this->akun('admin.upa'))->post("/perawatan/{$jadwal->id}/bagi-otomatis")->assertRedirect();

        $layanan = app(PerawatanService::class);
        $rincian = $layanan->rincianGedung($jadwal);
        $this->assertTrue($rincian->every(fn ($r) => $r['vendor'] !== null));

        foreach ($rincian as $r) {
            $this->assertSame($r['gedung']->is_lab, $r['vendor']->khusus_lab, $r['gedung']->nama);
        }

        $umum = $layanan->rincianVendor($rincian)->where('vendor.khusus_lab', false)->pluck('jumlah_ac');
        $this->assertCount(3, $umum);
        $this->assertSame(184, $umum->sum()); // 208 unit dikurangi 24 unit gedung lab (UPA TIK 16 + Bengkel Elektro 8)
    }

    public function test_vendor_mengisi_kartu_dan_langsung_selesai(): void
    {
        $aset = $this->bagikanGedungTi();
        $gedung = $aset->ruang->gedung;

        $this->actingAs($this->akun('vendor.a'))->get('/perawatan-vendor')->assertOk()->assertSee($gedung->nama);
        $this->actingAs($this->akun('vendor.a'))->get("/perawatan-vendor?gedung_id={$gedung->id}")->assertOk()
            ->assertSee('AC-TIL-001')->assertSee('Isi kartu');
        $this->actingAs($this->akun('vendor.a'))->get("/perawatan-vendor/unit/{$aset->id}")->assertOk()
            ->assertSee('Cleaning Indoor')->assertSee('Cleaning Outdoor')->assertSee('capture="environment"', false)
            ->assertSee('Uraian pekerjaan')->assertSee('material[0][nama]', false);

        // Uraian wajib diisi.
        $this->kirim($aset, ['uraian_pekerjaan' => ''])->assertSessionHasErrors('uraian_pekerjaan');
        $this->assertSame(0, KartuPerawatan::count());

        $this->kirim($aset)->assertRedirect()->assertSessionHas('pesan');
        $kartu = KartuPerawatan::firstOrFail();
        $this->assertSame('LP-2026-0001', $kartu->nomor);
        $this->assertSame(StatusKartu::Selesai, $kartu->status);
        $this->assertSame('2026-11-10', $kartu->tanggal->format('Y-m-d'));
        $this->assertSame(150000, (int) $kartu->total_biaya);
        $this->assertSame(1, (int) $kartu->putaran);
        $this->assertSame($this->akun('vendor.a')->id, $kartu->diisi_oleh);
        $this->assertSame('Cuci indoor dan outdoor', $kartu->uraian_pekerjaan);

        // Setelah dikirim, foto tidak dapat diubah lagi.
        $this->actingAs($this->akun('vendor.a'))->get("/perawatan-vendor/unit/{$aset->id}")->assertForbidden();
        $this->kirim($aset)->assertSessionHasErrors('cleaning_indoor');
        $this->assertSame(1, (int) $kartu->fresh()->putaran);

        // Tidak ada langkah isi admin maupun paraf.
        $this->actingAs($this->akun('admin.upa'))->get('/perawatan/isian')->assertNotFound();
        $this->actingAs($this->akun('kajur.ti'))->get('/pemeriksaan')->assertNotFound();

        $this->actingAs($this->akun('admin.upa'))->get("/perawatan/kartu/{$kartu->id}")->assertOk()->assertSee('LP-2026-0001');

        $rincian = app(PerawatanService::class)->rincianGedung($this->jadwal())->firstWhere('gedung.id', $gedung->id);
        $this->assertSame(1, $rincian['selesai']);
    }

    public function test_vendor_hanya_melihat_dan_mencetak_kartu_perawatan_miliknya(): void
    {
        $aset = $this->bagikanGedungTi();
        $this->kirim($aset)->assertSessionHasNoErrors();
        $kartu = KartuPerawatan::firstOrFail();

        $this->actingAs($this->akun('vendor.a'))->get('/')->assertSee('Kartu Perawatan AC')->assertSee(route('rekap.kartu', 'perawatan'));
        $this->actingAs($this->akun('vendor.a'))->get(route('rekap.kartu', 'perawatan'))->assertOk()->assertSee($kartu->nomor);
        $this->actingAs($this->vendorLain())->get(route('rekap.kartu', 'perawatan'))->assertOk()->assertDontSee($kartu->nomor);

        $this->actingAs($this->akun('vendor.a'))->get("/perawatan/kartu/{$kartu->id}/cetak")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->vendorLain())->get("/perawatan/kartu/{$kartu->id}/cetak")->assertForbidden();

        $this->actingAs($this->akun('vendor.a'))->get(route('rekap.kartu.cetak-perawatan', ['kartu' => [$kartu->id]]))->assertOk();
        $this->actingAs($this->vendorLain())->get(route('rekap.kartu.cetak-perawatan', ['kartu' => [$kartu->id]]))->assertSessionHasErrors('kartu');
    }

    public function test_vendor_tidak_dapat_mengisi_unit_gedung_lain(): void
    {
        $this->bagikanGedungTi();
        $lain = Aset::where('kode_aset', 'AC-MAR-001')->firstOrFail();

        $this->actingAs($this->akun('vendor.a'))->get("/perawatan-vendor/unit/{$lain->id}")->assertForbidden();
        $this->kirim($lain)->assertForbidden();

        // Vendor lain juga tidak dapat mengisi unit gedung TI.
        $aset = Aset::where('kode_aset', 'AC-TIL-001')->firstOrFail();
        $this->actingAs($this->vendorLain())->get("/perawatan-vendor/unit/{$aset->id}")->assertForbidden();
        $this->assertSame(0, KartuPerawatan::count());
    }

    public function test_pembagian_manual_dan_halaman_usulan(): void
    {
        $jadwal = $this->jadwal();
        $gedung = Gedung::where('kode', 'MAR')->firstOrFail();
        $vendorB = Vendor::where('nama', 'Vendor B')->firstOrFail();

        $this->actingAs($this->akun('admin.upa'))->post("/perawatan/{$jadwal->id}/pembagian", ['vendor' => [$gedung->id => $vendorB->id]])->assertRedirect();
        $this->assertDatabaseHas('pembagian_vendor', ['jadwal_perawatan_id' => $jadwal->id, 'gedung_id' => $gedung->id, 'vendor_id' => $vendorB->id]);

        $this->actingAs($this->akun('admin.upa'))->get('/perawatan/usulan')->assertOk()->assertSee('Saat ini')->assertDontSee('Sumber usulan:');
        $this->actingAs($this->akun('admin.upa'))->post('/perawatan/usulan', [
            'sumber' => 'Hasil SM M. Zulkiah', 'usulan' => [$gedung->id => \App\Models\KelompokRotasi::where('nomor', 4)->value('id')],
        ])->assertRedirect();
        $this->assertSame(4, $gedung->fresh()->usulanKelompok->kelompokRotasi->nomor);

        // Hanya Admin UPA yang mengelola perawatan AC.
        $this->actingAs($this->akun('wadir2'))->get('/perawatan')->assertForbidden();
        $this->actingAs($this->akun('wadir2'))->post("/perawatan/{$jadwal->id}/bagi-otomatis")->assertForbidden();
        $this->actingAs($this->akun('kajur.ti'))->get('/perawatan')->assertForbidden();
    }

    public function test_beranda_menampilkan_progres_perawatan(): void
    {
        $this->bagikanGedungTi();
        $this->actingAs($this->akun('admin.upa'))->get('/')->assertOk()->assertSee('Perawatan AC November 2026');
        $this->actingAs($this->akun('vendor.a'))->get('/')->assertOk()->assertSee('Kartu selesai');
    }

    private function fotoPalsu(int $jumlah): array
    {
        return array_map(fn ($i) => UploadedFile::fake()->image("foto-{$i}.jpg", 1200, 900), range(1, $jumlah));
    }

    public function test_foto_indoor_dan_outdoor_wajib_dan_disimpan_diperkecil(): void
    {
        $aset = $this->bagikanGedungTi();

        $this->kirim($aset, ['cleaning_outdoor' => []])->assertSessionHasErrors(['cleaning_outdoor' => 'Ambil minimal satu foto Cleaning Outdoor.']);
        $this->kirim($aset, ['cleaning_indoor' => []])->assertSessionHasErrors(['cleaning_indoor' => 'Ambil minimal satu foto Cleaning Indoor.']);
        $this->assertSame(0, KartuPerawatan::count());

        $this->kirim($aset, [
            'cleaning_indoor' => [UploadedFile::fake()->image('besar.jpg', 3200, 2400)],
            'cleaning_outdoor' => $this->fotoPalsu(1),
            'kartu_riwayat' => UploadedFile::fake()->image('kartu.png', 800, 1000),
        ])->assertSessionHasNoErrors();

        $kartu = KartuPerawatan::with('foto')->firstOrFail();
        $this->assertSame([1], $kartu->foto->where('jenis', 'cleaning_indoor')->pluck('urutan')->values()->all());
        $this->assertSame([1], $kartu->foto->where('jenis', 'cleaning_outdoor')->pluck('urutan')->values()->all());
        $this->assertSame(1, $kartu->foto->where('jenis', 'kartu_riwayat')->count());

        $indoor = $kartu->foto->firstWhere('jenis', 'cleaning_indoor');
        Storage::disk('local')->assertExists($indoor->path);
        [$lebar, $tinggi] = getimagesizefromstring(Storage::disk('local')->get($indoor->path));
        $this->assertSame([1600, 1200], [$lebar, $tinggi]);
    }

    public function test_foto_indoor_dan_outdoor_masing_masing_satu(): void
    {
        $aset = $this->bagikanGedungTi();

        $this->kirim($aset, ['cleaning_indoor' => $this->fotoPalsu(2)])
            ->assertSessionHasErrors(['cleaning_indoor' => 'Foto Cleaning Indoor hanya boleh 1 foto. Hapus foto lama untuk menggantinya.']);
        $this->kirim($aset, ['cleaning_outdoor' => $this->fotoPalsu(2)])->assertSessionHasErrors('cleaning_outdoor');
        $this->assertSame(0, KartuPerawatan::count());

        $this->kirim($aset)->assertSessionHasNoErrors();
        $this->assertSame(2, KartuPerawatan::firstOrFail()->foto()->count());

        // Sudah ada foto indoor: menambah foto lagi tanpa menghapus yang lama ditolak.
        $this->kirim($aset, ['cleaning_indoor' => $this->fotoPalsu(1), 'cleaning_outdoor' => []])
            ->assertSessionHasErrors(['cleaning_indoor' => 'Foto Cleaning Indoor hanya boleh 1 foto. Hapus foto lama untuk menggantinya.']);
    }

    public function test_vendor_dapat_menghapus_dan_mengganti_foto(): void
    {
        $aset = $this->bagikanGedungTi();
        $this->kirim($aset);
        $kartu = KartuPerawatan::firstOrFail();
        // Kartu dari alur lama (belum dikirim penuh) masih dapat diubah vendor.
        $kartu->update(['status' => StatusKartu::MenungguIsian]);
        $indoor = $kartu->foto()->where('jenis', 'cleaning_indoor')->firstOrFail();
        $outdoor = $kartu->foto()->where('jenis', 'cleaning_outdoor')->firstOrFail();

        // Form ubah foto menampilkan pilihan hapus untuk setiap foto.
        $this->actingAs($this->akun('vendor.a'))->get("/perawatan-vendor/unit/{$aset->id}")->assertOk()
            ->assertSee('name="hapus_foto[]" value="'.$indoor->id.'"', false)->assertSee('data-foto-lama', false)
            ->assertSee('wajib 1 foto');

        // Foto dihapus tanpa pengganti: ditolak, foto lama tetap ada.
        $this->kirim($aset, ['cleaning_indoor' => [], 'cleaning_outdoor' => [], 'hapus_foto' => [$indoor->id]])
            ->assertSessionHasErrors('cleaning_indoor');
        Storage::disk('local')->assertExists($indoor->path);

        // Hapus foto indoor lalu ambil yang baru: foto lama dibuang dari penyimpanan.
        $this->kirim($aset, ['cleaning_indoor' => $this->fotoPalsu(1), 'cleaning_outdoor' => [], 'hapus_foto' => [$indoor->id]])
            ->assertSessionHasNoErrors();
        $baru = $kartu->foto()->where('jenis', 'cleaning_indoor')->get();
        $this->assertCount(1, $baru);
        $this->assertNotSame($indoor->id, $baru->first()->id);
        $this->assertSame(1, $baru->first()->urutan);
        Storage::disk('local')->assertMissing($indoor->path);
        Storage::disk('local')->assertExists($outdoor->path);

        // Kirim ulang tanpa perubahan foto: foto tetap.
        $this->kirim($aset, ['cleaning_indoor' => [], 'cleaning_outdoor' => []])->assertSessionHasNoErrors();
        $this->assertSame(2, $kartu->foto()->count());
    }

    public function test_foto_hanya_dapat_dibuka_yang_berhak(): void
    {
        $aset = $this->bagikanGedungTi();
        $this->kirim($aset);
        $kartu = KartuPerawatan::with('foto')->firstOrFail();
        $foto = $kartu->foto->first();
        $url = "/perawatan/kartu/{$kartu->id}/foto/{$foto->id}";

        foreach (['vendor.a', 'kajur.ti', 'admin.upa'] as $u) {
            $this->actingAs($this->akun($u))->get($url)->assertOk();
        }
        $this->actingAs($this->vendorLain())->get($url)->assertForbidden();

        $this->actingAs($this->akun('vendor.a'))->get("/perawatan/kartu/{$kartu->id}")->assertOk()
            ->assertSee('Foto dokumentasi')->assertSee($url, false)->assertSee('Cleaning Indoor 1')->assertSee('Cleaning Outdoor 1');
    }

    public function test_cetak_kartu_berisi_foto_dan_lampiran(): void
    {
        $aset = $this->bagikanGedungTi();
        $this->kirim($aset, ['kartu_riwayat' => UploadedFile::fake()->image('kartu.jpg', 1000, 700)])->assertSessionHasNoErrors();
        $kartu = KartuPerawatan::with(['foto', 'aset.ruang.gedung.unit', 'jadwalPerawatan', 'vendor', 'material'])->firstOrFail();

        $res = $this->actingAs($this->akun('admin.upa'))->get("/perawatan/kartu/{$kartu->id}/cetak");
        $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
        foreach ($kartu->foto as $f) {
            Storage::disk('local')->assertExists(preg_replace('/\.\w+$/', '', $f->path).'-cetak.jpg');
        }

        // Halaman kartu: 2 foto indoor + 1 foto outdoor + kartu riwayat; sisanya (3 indoor, 2 outdoor) di lampiran.
        $f = fn ($label, $n) => ['src' => 'data:image/jpeg;base64,', 'rasio' => 4 / 3, 'label' => $label, 'nomor' => $n];
        $urut = \App\Http\Controllers\CetakController::urutFotoCetak([
            array_map(fn ($n) => $f('CLEANING INDOOR', $n), range(1, 5)),
            array_map(fn ($n) => $f('CLEANING OUTDOOR', $n), range(1, 3)),
        ], 3);
        $this->assertSame(['CLEANING INDOOR 1', 'CLEANING INDOOR 2', 'CLEANING OUTDOOR 1', 'CLEANING INDOOR 3', 'CLEANING INDOOR 4',
            'CLEANING INDOOR 5', 'CLEANING OUTDOOR 2', 'CLEANING OUTDOOR 3'], array_map(fn ($x) => $x['label'].' '.$x['nomor'], $urut));

        $html = view('cetak.kartu-perawatan', [
            'daftar' => collect([$kartu]), 'judul' => 'uji',
            'foto' => [$kartu->id => ['pekerjaan' => $urut, 'riwayat' => $f('Kartu Riwayat', 1)]],
        ])->render();
        // Lembar foto tanpa kop surat dan judul; kartu riwayat di baris tersendiri yang lebih besar.
        $this->assertStringNotContainsString('KEGIATAN PERAWATAN AC TAHUN', $html);
        $this->assertStringNotContainsString('UNIT KERJA PENGGUNA AC', $html);
        $this->assertStringNotContainsString('KEMENTERIAN PENDIDIKAN', $html);
        $this->assertMatchesRegularExpression('/colspan="3"[^>]*>\s*<div[^>]*>\s*<img[^>]*>\s*<\/div>\s*<div[^>]*>KARTU RIWAYAT</', $html);
        $this->assertMatchesRegularExpression('/colspan="2"[^>]*>CLEANING INDOOR</', $html);
        $this->assertMatchesRegularExpression('/colspan="1"[^>]*>CLEANING OUTDOOR</', $html);
        $this->assertStringContainsString('5 foto lainnya dicetak di halaman lampiran', $html);
        $this->assertStringContainsString('LAMPIRAN FOTO DOKUMENTASI', $html);
        $this->assertStringContainsString('CLEANING INDOOR · Foto 3', $html);
        $this->assertStringContainsString('CLEANING OUTDOOR · Foto 3', $html);
        $this->assertStringNotContainsString('CLEANING INDOOR · Foto 1', $html);
    }

    public function test_cetak_membagi_foto_indoor_dan_outdoor_secara_rata(): void
    {
        $urut = fn (int $in, int $out, int $slot) => array_map(fn ($x) => $x[0], \App\Http\Controllers\CetakController::urutFotoCetak(
            [array_fill(0, $in, ['I']), array_fill(0, $out, ['O'])], $slot));

        // Empat foto pertama = halaman kartu, sisanya lampiran.
        $this->assertSame(['I', 'I', 'O', 'O'], $urut(2, 2, 4));
        $this->assertSame(['I', 'I', 'I', 'O', 'I', 'I'], $urut(5, 1, 4)); // outdoor hanya 1: slot sisa untuk indoor
        $this->assertSame(['I', 'O', 'O', 'O', 'O', 'O'], $urut(1, 5, 4));
        $this->assertSame(['I', 'I', 'O', 'I', 'O'], $urut(3, 2, 3));
    }
}
