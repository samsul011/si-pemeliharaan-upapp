<?php

namespace App\Support;

/**
 * Pembuat nomor dokumen berurutan per tahun, mis. LK-2026-0001 atau LP-2026-0001.
 */
class Nomor
{
    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model  model yang punya kolom "nomor"
     */
    public static function berikutnya(string $model, string $kode, ?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $awalan = "{$kode}-{$tahun}-";

        $terakhir = $model::where('nomor', 'like', $awalan.'%')
            ->pluck('nomor')
            ->map(fn (string $nomor) => (int) substr($nomor, strlen($awalan)))
            ->max() ?? 0;

        return $awalan.str_pad((string) ($terakhir + 1), 4, '0', STR_PAD_LEFT);
    }
}
