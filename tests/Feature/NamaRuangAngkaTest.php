<?php

namespace Tests\Feature;

use App\Enums\KategoriAset;
use App\Enums\Peran;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\Ruang;
use App\Models\User;
use App\Support\NamaRuang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NamaRuangAngkaTest extends TestCase
{
    use RefreshDatabase;

    public function test_romawi_menjadi_angka(): void
    {
        foreach ([
            'R. Kelas II' => 'R. Kelas 2', 'R. Kelas I' => 'R. Kelas 1', 'R.Komputer III' => 'R.Komputer 3',
            'R. Kelas VIII A' => 'R. Kelas 8 A', 'R. Kelas V B' => 'R. Kelas 5 B', 'R. Kelas IX' => 'R. Kelas 9',
            'R. Kelas X' => 'R. Kelas 10', 'R. X' => 'R. X', 'R. Kelas E 18' => 'R. Kelas E 18', 'Lab IVA' => 'Lab IVA', 'R. Kelas 3' => 'R. Kelas 3',
        ] as $asal => $hasil) {
            $this->assertSame($hasil, NamaRuang::angka($asal), $asal);
        }
    }

    public function test_ruang_baru_disimpan_dengan_angka_dan_dicari_dengan_kelas2(): void
    {
        $gedung = Gedung::create(['kode' => 'TIL', 'nama' => 'Gedung TI (Lama)']);
        $ruang = Ruang::create(['gedung_id' => $gedung->id, 'nama' => 'R. Kelas II']);
        $this->assertSame('R. Kelas 2', $ruang->fresh()->nama);

        Aset::create(['kode_aset' => 'AC-TIL-001', 'kategori' => KategoriAset::Ac, 'nama' => 'AC Split', 'ruang_id' => $ruang->id]);
        $admin = User::factory()->peran(Peran::AdminUpa)->create();

        foreach (['kelas2', 'kelas 2', 'Kelas II', 'KELAS2'] as $cari) {
            $this->actingAs($admin)->get('/aset?q='.urlencode($cari))->assertOk()->assertSee('AC-TIL-001');
        }
        $this->actingAs($admin)->get('/aset?q=kelas3')->assertOk()->assertDontSee('AC-TIL-001');
    }

    public function test_data_bawaan_tanpa_romawi(): void
    {
        $this->seed();
        $romawi = Ruang::pluck('nama')->filter(fn ($n) => preg_match('/(?<![A-Za-z0-9])(I|II|III|IV|V|VI|VII|VIII|IX)(?![A-Za-z0-9])/', $n));
        $this->assertSame([], $romawi->values()->all());
    }
}
