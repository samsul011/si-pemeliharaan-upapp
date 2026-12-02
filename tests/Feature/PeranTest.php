<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PeranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'peran:admin_upa'])
            ->get('/_uji/khusus-upa', fn () => 'boleh');
    }

    public function test_peran_yang_diizinkan_dapat_membuka_halaman(): void
    {
        foreach ([Peran::AdminUpa] as $peran) {
            $user = User::factory()->peran($peran)->create();
            $this->actingAs($user)->get('/_uji/khusus-upa')->assertOk()->assertSee('boleh');
        }
    }

    public function test_peran_lain_ditolak_dengan_403(): void
    {
        foreach ([Peran::Pelapor, Peran::Wadir, Peran::Vendor] as $peran) {
            $user = User::factory()->peran($peran)->create();
            $this->actingAs($user)->get('/_uji/khusus-upa')->assertForbidden()->assertSee('Akses ditolak');
        }
    }

    public function test_setiap_peran_memiliki_menu_dengan_beranda_di_awal(): void
    {
        foreach (Peran::cases() as $peran) {
            $menu = Menu::untuk($peran);
            $this->assertSame('beranda', $menu[0]['route']);
            $this->assertGreaterThan(1, count($menu));
        }
    }

    public function test_tidak_ada_menu_pemeriksaan_untuk_peran_mana_pun(): void
    {
        foreach (Peran::cases() as $peran) {
            $this->assertNotContains('pemeriksaan.index', array_column(Menu::untuk($peran), 'route'));
        }
    }
}
