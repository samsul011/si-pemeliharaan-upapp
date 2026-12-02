<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\Seeders\DataUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_masuk_tampil(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Nama pengguna')->assertSee('Kata sandi');
    }

    public function test_setiap_akun_dapat_masuk_dan_melihat_beranda(): void
    {
        config(['upa.kata_sandi_awal' => 'password']);
        $this->seed([DatabaseSeeder::class, DataUjiSeeder::class]);

        foreach (User::all() as $user) {
            $this->post('/masuk', ['username' => $user->username, 'password' => 'password'])
                ->assertRedirect('/');

            $this->get('/')
                ->assertOk()
                ->assertSee($user->name)
                ->assertDontSee('<p class="truncate text-sm text-white/70">', false);

            $this->post('/keluar')->assertRedirect('/masuk');
            $this->assertGuest();
        }
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $user = User::factory()->create(['username' => 'kajur']);

        $this->from('/masuk')
            ->post('/masuk', ['username' => 'kajur', 'password' => 'salah'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['username' => 'Nama pengguna atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_masuk(): void
    {
        User::factory()->create(['username' => 'lama', 'aktif' => false]);

        $this->post('/masuk', ['username' => 'lama', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_dikunci_setelah_lima_kali_gagal(): void
    {
        RateLimiter::clear('kajur|127.0.0.1');
        User::factory()->create(['username' => 'kajur']);

        foreach (range(1, 5) as $_) {
            $this->post('/masuk', ['username' => 'kajur', 'password' => 'salah']);
        }

        $this->post('/masuk', ['username' => 'kajur', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('username'));
    }

    public function test_pengguna_yang_sudah_masuk_tidak_bisa_membuka_halaman_masuk(): void
    {
        $user = User::factory()->peran(Peran::AdminUpa)->create();

        $this->actingAs($user)->get('/masuk')->assertRedirect('/');
    }
}
