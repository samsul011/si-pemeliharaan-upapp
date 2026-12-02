<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus seluruh riwayat kegiatan (laporan kerusakan, perbaikan, perawatan AC, foto)
 * agar aplikasi kembali kosong untuk dipakai sungguhan.
 *
 * Yang TETAP: akun pengguna, jurusan/unit, gedung, ruang, aset AC, vendor,
 * kelompok rotasi, dan pembagian gedung per kelompok.
 */
class BersihkanRiwayat extends Command
{
    protected $signature = 'upa:bersihkan-riwayat {--force : Jalankan tanpa pertanyaan konfirmasi}';

    protected $description = 'Hapus semua riwayat laporan, perbaikan, perawatan AC, dan foto; data master dan akun tetap';

    /** Urutan anak lebih dulu agar aman terhadap foreign key. */
    public const TABEL = [
        'foto_kegiatan', 'material', 'pemeriksaan', 'riwayat_status',
        'kartu_perbaikan', 'kartu_perawatan', 'laporan_kerusakan',
        'pembagian_vendor', 'jadwal_perawatan',
    ];

    public const FOLDER_FOTO = ['laporan', 'perbaikan', 'perawatan'];

    public function handle(): int
    {
        $tabel = array_values(array_filter(self::TABEL, fn ($t) => Schema::hasTable($t)));
        $jumlah = collect($tabel)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);

        $this->table(['Tabel', 'Jumlah baris'], $jumlah->map(fn ($n, $t) => [$t, $n])->values()->all());
        $this->line('Foto di folder: '.implode(', ', self::FOLDER_FOTO).'.');
        $this->line('Akun, jurusan/unit, gedung, ruang, aset AC, vendor, dan kelompok rotasi TIDAK dihapus.');

        if (! $this->option('force') && ! $this->confirm('Hapus semua riwayat di atas? Tindakan ini tidak dapat dibatalkan.')) {
            $this->info('Dibatalkan, tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($tabel) {
            foreach ($tabel as $t) {
                DB::table($t)->delete();
            }
        });

        // Nomor urut (id) dimulai lagi dari 1 pada SQLite.
        if (DB::getDriverName() === 'sqlite' && Schema::hasTable('sqlite_sequence')) {
            DB::table('sqlite_sequence')->whereIn('name', $tabel)->delete();
        }

        foreach (self::FOLDER_FOTO as $folder) {
            Storage::deleteDirectory($folder);
        }

        $this->info('Riwayat berhasil dihapus ('.$jumlah->sum().' baris). Laporan berikutnya dimulai lagi dari nomor 0001.');

        return self::SUCCESS;
    }
}
