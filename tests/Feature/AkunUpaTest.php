<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Database\Seeders\AkunAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunUpaTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_awal_memuat_admin_teknisi_dan_ka_upa_berperan_admin_upa(): void
    {
        $this->seed(AkunAwalSeeder::class);

        foreach (['admin.upa' => 'Admin UPA.PP', 'emil.yanto' => 'Teknisi UPA.PP', 'suwarto' => 'Ka. UPA.PP'] as $username => $jabatan) {
            $akun = User::where('username', $username)->firstOrFail();
            $this->assertSame(Peran::AdminUpa, $akun->peran);
            $this->assertSame($jabatan, $akun->jabatan);
            $this->assertTrue($akun->aktif);
        }

        // Seeder dapat dijalankan ulang tanpa menggandakan akun.
        $this->seed(AkunAwalSeeder::class);
        $this->assertSame(3, User::where('peran', Peran::AdminUpa)->count());
    }

    public function test_teknisi_dan_ka_upa_memakai_menu_dan_alur_admin_upa(): void
    {
        $this->seed(AkunAwalSeeder::class);

        foreach (['emil.yanto', 'suwarto'] as $username) {
            $this->actingAs(User::where('username', $username)->firstOrFail())
                ->get('/antrean')->assertOk()->assertSee('Antrean Perbaikan');
        }
    }
}
