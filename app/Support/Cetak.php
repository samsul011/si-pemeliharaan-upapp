<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Pembuat PDF (dompdf) untuk semua cetakan: kertas A4 tegak, dibuka di tab browser. */
class Cetak
{
    public static function pdf(string $view, array $data, string $namaFile): Response
    {
        return Pdf::loadView($view, $data)
            ->setPaper('a4')
            // Hanya huruf yang dipakai yang disimpan di PDF, agar ukuran file kecil.
            ->setOption(['isFontSubsettingEnabled' => true])
            ->stream(Str::slug($namaFile).'.pdf');
    }
}
