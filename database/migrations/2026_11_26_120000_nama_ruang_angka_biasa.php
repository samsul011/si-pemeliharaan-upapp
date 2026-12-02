<?php

use App\Support\NamaRuang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nama kelas/ruang yang memakai angka Romawi ("R. Kelas II") diubah menjadi angka biasa ("R. Kelas 2").
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ruang')->orderBy('id')->each(function ($ruang) {
            $baru = NamaRuang::angka($ruang->nama);
            if ($baru !== $ruang->nama) {
                DB::table('ruang')->where('id', $ruang->id)->update(['nama' => $baru]);
            }
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan: nama lama tidak dicatat.
    }
};
