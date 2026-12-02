<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_dapat_mengganti_kata_sandi_sendiri(): void
    {
        $user = User::factory()->peran(Peran::Vendor)->create(['password' => 'lama12345']);

        $this->actingAs($user)->get('/akun')->assertOk()->assertSee($user->username)->assertSee('Ganti kata sandi')->assertSee('Edit data akun');
        $this->actingAs($user)->get('/akun?tab=sandi')->assertOk()->assertSee('Kata sandi lama');

        $this->actingAs($user)->put('/akun/kata-sandi', [
            'kata_sandi_lama' => 'lama12345',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertRedirect('/akun?tab=sandi')->assertSessionHas('pesan');

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_pengguna_dapat_mengubah_data_akun_sendiri(): void
    {
        foreach ([Peran::Wadir, Peran::AdminUpa, Peran::Vendor] as $i => $peran) {
            $user = User::factory()->peran($peran)->create(['password' => 'lama12345']);
            $peranAwal = $user->peran;

            $this->actingAs($user)->get('/akun?tab=ubah')->assertOk()
                ->assertSee('name="username"', false)->assertSee('value="'.$user->username.'"', false);

            $this->actingAs($user)->put('/akun/data', [
                'name' => 'Nama Baru '.$i, 'username' => 'nama.baru'.$i, 'email' => "baru{$i}@polnes.ac.id", 'jabatan' => 'Staf',
                'peran' => 'admin_upa', 'unit_id' => 999, 'vendor_id' => 999,
            ])->assertRedirect('/akun')->assertSessionHas('pesan', 'Data akun berhasil diperbarui.');

            $user->refresh();
            $this->assertSame(['Nama Baru '.$i, 'nama.baru'.$i, "baru{$i}@polnes.ac.id", 'Staf'], [$user->name, $user->username, $user->email, $user->jabatan]);
            $this->assertSame($peranAwal, $user->peran);

            // Masuk dengan nama pengguna baru.
            $this->post('/keluar');
            $this->post('/masuk', ['username' => 'nama.baru'.$i, 'password' => 'lama12345'])->assertRedirect('/');
            $this->post('/keluar');
        }
    }

    public function test_edit_data_akun_divalidasi(): void
    {
        $lain = User::factory()->peran(Peran::Vendor)->create(['username' => 'sudah.ada', 'email' => 'ada@polnes.ac.id']);
        $user = User::factory()->peran(Peran::AdminUpa)->create();

        $this->actingAs($user)->from('/akun?tab=ubah')->put('/akun/data', [
            'name' => '', 'username' => 'Sudah Ada', 'email' => 'bukan-email',
        ])->assertRedirect('/akun?tab=ubah')->assertSessionHasErrors(['name', 'username', 'email']);

        $this->actingAs($user)->from('/akun?tab=ubah')->put('/akun/data', [
            'name' => 'X', 'username' => 'sudah.ada', 'email' => 'ada@polnes.ac.id',
        ])->assertSessionHasErrors(['username', 'email']);

        $jurusan = User::factory()->peran(Peran::Pelapor)->create();
        $this->actingAs($jurusan)->put('/akun/data', ['name' => 'X', 'username' => 'x'])->assertForbidden();
    }

    public function test_kata_sandi_lama_salah_atau_baru_terlalu_pendek_ditolak(): void
    {
        $user = User::factory()->peran(Peran::AdminUpa)->create(['password' => 'lama12345']);

        $this->actingAs($user)->from('/akun')->put('/akun/kata-sandi', [
            'kata_sandi_lama' => 'salah',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertRedirect('/akun')->assertSessionHasErrors([
            'kata_sandi_lama' => 'Kata sandi lama salah.',
            'password',
        ]);

        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }

    public function test_akun_jurusan_tidak_memiliki_menu_akun_saya(): void
    {
        $jurusan = User::factory()->peran(Peran::Pelapor)->create(['password' => 'lama12345']);

        $this->actingAs($jurusan)->get('/')->assertOk()->assertDontSee('Akun saya')->assertDontSee(route('akun.edit'));
        $this->actingAs($jurusan)->get('/akun')->assertForbidden();
        $this->actingAs($jurusan)->put('/akun/kata-sandi', [
            'kata_sandi_lama' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertForbidden();
        $this->assertTrue(Hash::check('lama12345', $jurusan->fresh()->password));

        foreach ([Peran::Wadir, Peran::AdminUpa, Peran::Vendor] as $peran) {
            $this->actingAs(User::factory()->peran($peran)->create())->get('/')->assertSee('Akun saya');
        }
    }

    public function test_instalasi_membuat_akun_awal_dengan_kata_sandi_awal(): void
    {
        config(['upa.kata_sandi_awal' => 'awal12345']);
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin.upa')->firstOrFail();
        $this->assertSame(Peran::AdminUpa, $admin->peran);
        $this->assertTrue(Hash::check('awal12345', $admin->password));
        $this->assertSame(0, \App\Models\UsulanKelompok::count());
    }

    public function test_halaman_tidak_ditemukan_berbahasa_indonesia(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }
}
