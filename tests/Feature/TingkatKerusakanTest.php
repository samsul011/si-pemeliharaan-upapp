<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Enums\StatusLaporan;
use App\Enums\TingkatKerusakan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TingkatKerusakanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $nomor = [];

    protected function setUp(): void
    {
        parent::setUp();
        $ruang = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)'])->ruang()->create(['nama' => 'R. Kelas I']);
        $pelapor = User::factory()->peran(Peran::Pelapor)->create();
        $this->admin = User::factory()->peran(Peran::AdminUpa)->create();

        foreach (TingkatKerusakan::cases() as $t) {
            $aset = Aset::create(['kode_aset' => 'AC-'.$t->value, 'kategori' => KategoriAset::Ac, 'nama' => 'AC', 'ruang_id' => $ruang->id]);
            $l = LaporanKerusakan::create([
                'nomor' => 'LK-'.strtoupper($t->value), 'tanggal' => '2026-11-01', 'aset_id' => $aset->id, 'pelapor_id' => $pelapor->id,
                'tingkat_kerusakan' => $t, 'jenis_kerusakan' => 'x', 'status' => StatusLaporan::Disetujui,
            ]);
            $this->nomor[$t->value] = $l->nomor;
        }
    }

    public function test_warna_lencana_biru_kuning_merah(): void
    {
        $this->assertStringContainsString('bg-blue-100', TingkatKerusakan::Ringan->warna());
        $this->assertStringContainsString('bg-yellow-100', TingkatKerusakan::Sedang->warna());
        $this->assertStringContainsString('bg-red-100', TingkatKerusakan::Berat->warna());
    }

    public function test_tab_tingkat_di_antrean(): void
    {
        $this->actingAs($this->admin)->get('/antrean')->assertOk()
            ->assertSee($this->nomor['ringan'])->assertSee($this->nomor['sedang'])->assertSee($this->nomor['berat'])
            ->assertSee('bg-blue-100', false)->assertSee('bg-yellow-100', false)->assertSee('bg-red-100', false);

        foreach ($this->nomor as $tingkat => $nomor) {
            $lain = collect($this->nomor)->except($tingkat)->values();
            $this->actingAs($this->admin)->get('/antrean?tingkat='.$tingkat)->assertOk()
                ->assertSee($nomor)->assertDontSee($lain[0])->assertDontSee($lain[1]);
        }
    }

    public function test_tab_tingkat_di_semua_laporan(): void
    {
        foreach ($this->nomor as $tingkat => $nomor) {
            $lain = collect($this->nomor)->except($tingkat)->values();
            $this->actingAs($this->admin)->get('/laporan?tingkat='.$tingkat)->assertOk()
                ->assertSee($nomor)->assertDontSee($lain[0])->assertDontSee($lain[1]);
        }
        $this->actingAs($this->admin)->get('/laporan?tingkat=bukan')->assertOk()->assertSee($this->nomor['berat']);
    }
}
