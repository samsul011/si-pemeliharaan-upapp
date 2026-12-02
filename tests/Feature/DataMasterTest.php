<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\KelompokRotasi;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->peran(Peran::AdminUpa)->create();
    }

    public function test_seeder_memuat_49_gedung_dan_802_ac_sesuai_jadwal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(49, Gedung::count());
        $this->assertSame(802, Aset::where('kategori', KategoriAset::Ac)->count());

        $perKelompok = KelompokRotasi::orderBy('nomor')->get()
            ->mapWithKeys(fn ($k) => [$k->nomor => Aset::whereHas('ruang.gedung', fn ($g) => $g->where('kelompok_rotasi_id', $k->id))->count()]);
        $this->assertSame([1 => 202, 2 => 190, 3 => 208, 4 => 202], $perKelompok->all());

        $this->assertSame(16, Gedung::where('kode', 'TIK')->firstOrFail()->aset()->count());
        $this->assertTrue(Aset::where('kode_aset', 'AC-TIK-003')->exists());
    }

    public function test_halaman_data_aset_dan_master_tampil(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/aset', '/aset?kategori=ac&q=TIK', '/master/gedung', '/master/vendor', '/master/pengguna',
            '/aset/tambah', '/master/gedung/tambah', '/master/vendor/tambah', '/master/pengguna/tambah'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }

        $this->actingAs($this->admin)->get('/master')->assertRedirect('/aset');
        $this->actingAs($this->admin)->get('/master/unit')->assertNotFound();
        $this->actingAs($this->admin)->get('/master/gedung')->assertDontSee('Jurusan / Unit');

        $aset = Aset::where('kode_aset', 'AC-TIK-003')->firstOrFail();
        $this->actingAs($this->admin)->get("/aset/{$aset->id}")->assertOk()->assertSee('AC-TIK-003');
        $this->actingAs($this->admin)->get("/aset/{$aset->id}/ubah")->assertOk();
    }

    public function test_hak_akses_data_aset_dan_master(): void
    {
        $wadir = User::factory()->peran(Peran::Wadir)->create();
        $this->actingAs($wadir)->get('/aset')->assertForbidden();
        $this->actingAs($wadir)->get('/master')->assertForbidden();

        $pelapor = User::factory()->peran(Peran::Pelapor)->create();
        $this->actingAs($pelapor)->get('/aset')->assertForbidden();
    }

    public function test_admin_menambah_aset_dengan_kode_otomatis(): void
    {
        $gedung = Gedung::create(['kode' => 'LMS', 'nama' => 'Gedung Lab Mesin']);

        $this->actingAs($this->admin)->get('/aset/tambah')->assertOk()->assertDontSee('Peralatan Penunjang')->assertDontSee('name="kategori"', false);

        $this->actingAs($this->admin)->post('/aset', [
            'nama' => 'Mesin Bubut', 'gedung_id' => $gedung->id,
            'ruang' => 'Bengkel 1', 'lantai' => 'Lantai 1', 'aktif' => 1,
        ])->assertRedirect();

        $aset = Aset::firstOrFail();
        $this->assertSame(\App\Enums\KategoriAset::Ac, $aset->kategori);
        $this->assertSame('AC-LMS-001', $aset->kode_aset);
        $this->assertSame('Bengkel 1', $aset->ruang->nama);

        $this->actingAs($this->admin)->put("/aset/{$aset->id}", [
            'nama' => 'Mesin Bubut CNC', 'gedung_id' => $gedung->id, 'ruang' => 'Bengkel 2', 'aktif' => 0,
        ])->assertRedirect();

        $aset->refresh();
        $this->assertSame('AC-LMS-001', $aset->kode_aset);
        $this->assertSame('Mesin Bubut CNC', $aset->nama);
        $this->assertSame('Bengkel 2', $aset->ruang->nama);
        $this->assertFalse($aset->aktif);
    }

    public function test_kode_gedung_tidak_berubah_saat_diubah(): void
    {
        $gedung = Gedung::create(['kode' => 'ABC', 'nama' => 'Lama']);

        $this->actingAs($this->admin)->put("/master/gedung/{$gedung->id}", [
            'kode' => 'XYZ', 'nama' => 'Baru', 'is_lab' => 1,
        ])->assertRedirect();

        $gedung->refresh();
        $this->assertSame('ABC', $gedung->kode);
        $this->assertSame('Baru', $gedung->nama);
        $this->assertTrue($gedung->is_lab);
    }

    public function test_admin_membuat_akun_pelapor_dan_vendor(): void
    {
        $unit = Unit::create(['nama' => 'Teknik Sipil', 'jenis' => 'jurusan']);
        $vendor = Vendor::create(['nama' => 'CV Sejuk', 'jenis_layanan' => 'perbaikan']);

        $this->actingAs($this->admin)->post('/master/pengguna', [
            'name' => 'Ketua Jurusan Sipil', 'username' => 'kajur.sipil', 'peran' => 'pelapor',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'aktif' => 1,
        ])->assertSessionHasErrors('unit');

        $this->actingAs($this->admin)->post('/master/pengguna', [
            'name' => 'Ketua Jurusan Sipil', 'username' => 'kajur.sipil', 'peran' => 'pelapor', 'unit' => '  teknik  sipil ',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'aktif' => 1,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post('/master/pengguna', [
            'name' => 'Teknisi CV Sejuk', 'username' => 'cv.sejuk', 'peran' => 'vendor', 'vendor_id' => $vendor->id,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'aktif' => 1,
        ])->assertRedirect();

        // Nama jurusan yang sudah ada dipakai ulang (tanpa membedakan huruf besar-kecil), tidak dibuat ganda.
        $this->assertSame($unit->id, User::where('username', 'kajur.sipil')->value('unit_id'));
        $this->assertSame(1, Unit::count());

        auth()->logout();
        $this->post('/masuk', ['username' => 'kajur.sipil', 'password' => 'rahasia123'])->assertRedirect('/');
    }

    public function test_jurusan_baru_dibuat_dari_form_pengguna(): void
    {
        $this->actingAs($this->admin)->get('/master/pengguna/tambah')->assertOk()->assertSee('daftar-unit', false);

        $this->actingAs($this->admin)->post('/master/pengguna', [
            'name' => 'Ketua Jurusan Mesin', 'username' => 'kajur.mesin', 'peran' => 'pelapor', 'unit' => 'Teknik Mesin',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'aktif' => 1,
        ])->assertRedirect();

        $unit = Unit::where('nama', 'Teknik Mesin')->firstOrFail();
        $this->assertSame($unit->id, User::where('username', 'kajur.mesin')->value('unit_id'));

        // Jurusan baru langsung dapat dipilih sebagai pemilik gedung.
        $this->actingAs($this->admin)->get('/master/gedung/tambah')->assertSee('Teknik Mesin');
        $this->actingAs($this->admin)->get('/master/pengguna')->assertSee('Teknik Mesin');
    }

    public function test_admin_melihat_kata_sandi_di_daftar_pengguna(): void
    {
        $this->actingAs($this->admin)->post('/master/pengguna', [
            'name' => 'Ketua Jurusan Mesin', 'username' => 'kajur.mesin', 'peran' => 'pelapor', 'unit' => 'Teknik Mesin',
            'password' => 'mesin2026', 'password_confirmation' => 'mesin2026', 'aktif' => 1,
        ])->assertRedirect();

        $baru = User::where('username', 'kajur.mesin')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('mesin2026', $baru->password));
        $this->assertNotSame('mesin2026', $baru->getRawOriginal('kata_sandi_terlihat')); // tersimpan terenkripsi
        $this->actingAs($this->admin)->get('/master/pengguna')->assertOk()->assertSee('Kata sandi')->assertSee('mesin2026');

        // Akun jurusan tidak mengganti kata sandi sendiri; Admin UPA yang menggantinya: kolom ikut berubah.
        $this->actingAs($baru)->put('/akun/kata-sandi', [
            'kata_sandi_lama' => 'mesin2026', 'password' => 'mesinBaru99', 'password_confirmation' => 'mesinBaru99',
        ])->assertForbidden();
        $this->actingAs($this->admin)->put("/master/pengguna/{$baru->id}", [
            'name' => 'Ketua Jurusan Mesin', 'username' => 'kajur.mesin', 'peran' => 'pelapor', 'unit' => 'Teknik Mesin',
            'password' => 'mesinBaru99', 'password_confirmation' => 'mesinBaru99', 'aktif' => 1,
        ])->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('mesinBaru99', $baru->fresh()->password));
        $this->actingAs($this->admin)->get('/master/pengguna')->assertSee('mesinBaru99')->assertDontSee('mesin2026');

        // Halaman hanya untuk Admin UPA.
        $this->actingAs($baru)->get('/master/pengguna')->assertForbidden();
    }

    public function test_admin_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $this->actingAs($this->admin)->put("/master/pengguna/{$this->admin->id}", [
            'name' => $this->admin->name, 'username' => $this->admin->username, 'peran' => 'pelapor', 'aktif' => 0,
        ])->assertRedirect();

        $this->admin->refresh();
        $this->assertTrue($this->admin->aktif);
        $this->assertSame(Peran::AdminUpa, $this->admin->peran);
    }

    public function test_vendor_ditambah_bersama_akunnya(): void
    {
        $isian = ['nama' => 'CV Dingin', 'jenis_layanan' => 'keduanya', 'aktif' => 1,
            'kontrak_mulai' => '2026-12-01', 'kontrak_selesai' => '2026-12-31'];

        // Tanpa akun dan tanggal kontrak terbalik: ditolak.
        $this->actingAs($this->admin)->post('/master/vendor', [...$isian, 'kontrak_selesai' => '2026-11-30'])
            ->assertSessionHasErrors(['kontrak_selesai', 'username', 'password']);
        $this->assertSame(0, Vendor::count());

        $this->actingAs($this->admin)->post('/master/vendor', [...$isian,
            'username' => 'cv.dingin', 'password' => 'dingin2026', 'password_confirmation' => 'dingin2026',
        ])->assertRedirect('/master/vendor');

        $vendor = Vendor::where('nama', 'CV Dingin')->firstOrFail();
        $this->assertFalse($vendor->khusus_lab);
        $this->assertSame('2026-12-31', $vendor->kontrak_selesai->format('Y-m-d'));
        $akun = User::where('username', 'cv.dingin')->firstOrFail();
        $this->assertSame($vendor->id, $akun->vendor_id);
        $this->assertSame(Peran::Vendor, $akun->peran);

        // Halaman ubah vendor menampilkan akunnya dan tautan menambah akun lain.
        $this->actingAs($this->admin)->get("/master/vendor/{$vendor->id}/ubah")->assertOk()->assertSee('cv.dingin')
            ->assertSee(route('master.pengguna.create', ['vendor_id' => $vendor->id]), false);
        $this->actingAs($this->admin)->get('/master/pengguna/tambah?vendor_id='.$vendor->id)->assertOk()
            ->assertSee('value="'.$vendor->id.'" selected', false);
    }

    public function test_vendor_dapat_ditandai_khusus_lab(): void
    {
        $kontrak = ['kontrak_mulai' => '2026-11-01', 'kontrak_selesai' => '2026-11-30'];
        $this->actingAs($this->admin)->post('/master/vendor', [
            'nama' => 'CV Lab Sejuk', 'jenis_layanan' => 'perawatan', 'khusus_lab' => 1, 'aktif' => 1, ...$kontrak,
            'username' => 'cv.labsejuk', 'password' => 'labsejuk26', 'password_confirmation' => 'labsejuk26',
        ])->assertRedirect();
        $vendor = Vendor::where('nama', 'CV Lab Sejuk')->firstOrFail();
        $this->assertTrue($vendor->khusus_lab);

        $this->actingAs($this->admin)->get('/master/vendor')->assertSee('Khusus gedung lab/bengkel');

        $this->actingAs($this->admin)->put("/master/vendor/{$vendor->id}", [
            'nama' => 'CV Lab Sejuk', 'jenis_layanan' => 'perawatan', 'khusus_lab' => 0, 'aktif' => 1, ...$kontrak,
        ])->assertRedirect();
        $this->assertFalse($vendor->fresh()->khusus_lab);
    }
}
