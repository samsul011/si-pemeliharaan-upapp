<?php

namespace App\Enums;

/**
 * Isian "Tingkat Kerusakan" pada formulir Laporan Kerusakan.
 * Hanya dicatat; tidak dipakai untuk mengurutkan antrean perbaikan.
 */
enum TingkatKerusakan: string
{
    case Ringan = 'ringan';
    case Sedang = 'sedang';
    case Berat = 'berat';

    public function label(): string
    {
        return 'Rusak '.ucfirst($this->value);
    }

    /** Warna lencana: biru untuk ringan, kuning untuk sedang, merah untuk berat. */
    public function warna(): string
    {
        return match ($this) {
            self::Ringan => 'bg-blue-100 text-blue-900 ring-blue-300',
            self::Sedang => 'bg-yellow-100 text-yellow-900 ring-yellow-400',
            self::Berat => 'bg-red-100 text-red-900 ring-red-300',
        };
    }

    /** Warna tab penyaring saat tab ini dipilih. */
    public function warnaTab(): string
    {
        return match ($this) {
            self::Ringan => 'bg-blue-600 text-white',
            self::Sedang => 'bg-yellow-400 text-yellow-950',
            self::Berat => 'bg-red-600 text-white',
        };
    }
}
