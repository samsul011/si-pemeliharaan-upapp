<?php

namespace Database\Seeders;

use App\Enums\KategoriAset;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\KelompokRotasi;
use App\Models\Ruang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi 49 gedung, ruang, dan 802 unit AC dari berkas
 * DATA AC POLNES TAHUN 2026 dan JADWAL PERAWATAN TAHUN 2026.
 *
 * Data sudah diseragamkan ke database/data/data-ac-2026.json
 * (penulisan merek, kapasitas, jenis, lantai, dan pemetaan ke gedung).
 * Karena data mitra belum memuat nomor inventaris, kode aset dibuat
 * oleh sistem, misalnya AC-TIK-003.
 */
class DataAcSeeder extends Seeder
{
    public function run(): void
    {
        if (Aset::where('kategori', KategoriAset::Ac)->exists()) {
            $this->command?->warn('Data AC sudah ada, seeder dilewati.');

            return;
        }

        $data = json_decode(file_get_contents(database_path('data/data-ac-2026.json')), true);
        $kelompok = KelompokRotasi::pluck('id', 'nomor');

        DB::transaction(function () use ($data, $kelompok) {
            foreach ($data['gedung'] as $g) {
                $gedung = Gedung::updateOrCreate(['kode' => $g['kode']], [
                    'nama' => $g['nama'],
                    'kelompok_rotasi_id' => $kelompok[$g['kelompok']] ?? null,
                    'is_lab' => $g['is_lab'],
                ]);

                $ruang = [];
                foreach ($g['ac'] as $i => $ac) {
                    $kunci = $ac['ruang'].'|'.$ac['lantai'];
                    $ruang[$kunci] ??= Ruang::firstOrCreate([
                        'gedung_id' => $gedung->id,
                        'nama' => $ac['ruang'],
                        'lantai' => $ac['lantai'],
                    ]);

                    Aset::create([
                        'kode_aset' => sprintf('AC-%s-%03d', $gedung->kode, $i + 1),
                        'kategori' => KategoriAset::Ac,
                        'nama' => trim("AC {$ac['jenis']} {$ac['kapasitas']}"),
                        'ruang_id' => $ruang[$kunci]->id,
                        'jenis' => $ac['jenis'],
                        'kapasitas' => $ac['kapasitas'],
                        'merek' => $ac['merek'],
                        'keterangan' => $ac['keterangan'],
                        'aktif' => true,
                    ]);
                }
            }
        });

        $this->command?->info('Data AC dimuat: '.Gedung::count().' gedung, '.Aset::count().' unit.');
    }
}
