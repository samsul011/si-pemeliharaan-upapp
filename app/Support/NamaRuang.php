<?php

namespace App\Support;

/**
 * Nama kelas/ruang selalu memakai angka biasa: "Kelas 2", bukan "Kelas II".
 * Angka Romawi I sampai IX yang berdiri sendiri diubah menjadi angka.
 * "X" hanya diubah bila didahului kata (mis. "Kelas X"), supaya "R. X" yang bisa berupa huruf kode tidak berubah.
 */
class NamaRuang
{
    private const ROMAWI = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9];

    public static function angka(string $nama): string
    {
        $nama = preg_replace_callback(
            '/(?<![\p{L}\p{N}])(VIII|VII|VI|IV|IX|III|II|V|I)(?![\p{L}\p{N}])/u',
            fn (array $m) => (string) self::ROMAWI[$m[1]],
            $nama,
        );

        return preg_replace('/(?<=\p{L}{3}) X(?![\p{L}\p{N}])/u', ' 10', $nama);
    }

    /**
     * Penyaring pencarian nama ruang: "kelas2", "kelas 2", dan "kelas II" semuanya menemukan "R. Kelas 2".
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query  pencarian pada tabel ruang
     */
    public static function cari($query, string $kata)
    {
        $kata = str_replace(' ', '', mb_strtolower(self::angka(trim($kata))));

        return $query->whereRaw("replace(lower(nama), ' ', '') like ?", ['%'.$kata.'%']);
    }
}
