<?php

namespace Database\Seeders;

use App\Models\KelompokRotasi;
use Illuminate\Database\Seeder;

class KelompokRotasiSeeder extends Seeder
{
    /**
     * Empat kelompok rotasi perawatan AC. Kelompok 1 dirawat Jan/Mei/Sep,
     * kelompok 2 Feb/Jun/Okt, kelompok 3 Mar/Jul/Nov, kelompok 4 Apr/Agu/Des.
     */
    public function run(): void
    {
        foreach (range(1, 4) as $nomor) {
            KelompokRotasi::updateOrCreate(
                ['nomor' => $nomor],
                ['nama' => "Kelompok {$nomor}", 'bulan_mulai' => $nomor],
            );
        }
    }
}
