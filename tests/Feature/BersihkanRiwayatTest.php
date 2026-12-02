<?php

namespace Tests\Feature;

use App\Console\Commands\BersihkanRiwayat;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Seeders\DataUjiSeeder;
use Tests\TestCase;

class BersihkanRiwayatTest extends TestCase
{
    use RefreshDatabase;

    public function test_riwayat_terhapus_data_master_dan_akun_tetap(): void
    {
        Storage::fake();
        $this->seed();
        $this->seed(DataUjiSeeder::class);
        $laporan = LaporanKerusakan::create([
            'nomor' => LaporanKerusakan::nomorBerikutnya(), 'tanggal' => now()->toDateString(), 'aset_id' => Aset::first()->id,
            'pelapor_id' => User::where('username', 'kajur.ti')->value('id'), 'tingkat_kerusakan' => \App\Enums\TingkatKerusakan::Ringan,
            'jenis_kerusakan' => 'Tidak dingin', 'status' => \App\Enums\StatusLaporan::Dilaporkan,
        ]);
        $laporan->riwayatStatus()->create(['status' => \App\Enums\StatusLaporan::Dilaporkan, 'user_id' => $laporan->pelapor_id, 'catatan' => 'x']);
        Storage::put('perbaikan/a.jpg', 'x');
        Storage::put('laporan/b.jpg', 'x');

        $this->assertGreaterThan(0, LaporanKerusakan::count());
        $tetap = [User::count(), Gedung::count(), Aset::count(), Vendor::count(), DB::table('ruang')->count()];

        $this->artisan('upa:bersihkan-riwayat')
            ->expectsConfirmation('Hapus semua riwayat di atas? Tindakan ini tidak dapat dibatalkan.', 'no');
        $this->assertGreaterThan(0, LaporanKerusakan::count());

        $this->artisan('upa:bersihkan-riwayat', ['--force' => true])->assertSuccessful();

        foreach (BersihkanRiwayat::TABEL as $t) {
            $this->assertSame(0, DB::table($t)->count(), $t);
        }
        $this->assertSame($tetap, [User::count(), Gedung::count(), Aset::count(), Vendor::count(), DB::table('ruang')->count()]);
        Storage::assertMissing('perbaikan/a.jpg');
        Storage::assertMissing('laporan/b.jpg');
        $this->assertStringEndsWith('-0001', LaporanKerusakan::nomorBerikutnya());

        $this->actingAs(User::where('username', 'admin.upa')->first())->get('/')->assertOk();
        $this->actingAs(User::where('username', 'admin.upa')->first())->get('/rekap')->assertOk();
    }
}
