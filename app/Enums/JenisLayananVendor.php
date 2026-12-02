<?php

namespace App\Enums;

enum JenisLayananVendor: string
{
    case Perawatan = 'perawatan';
    case Perbaikan = 'perbaikan';
    case Keduanya = 'keduanya';

    public function label(): string
    {
        return match ($this) {
            self::Perawatan => 'Perawatan AC',
            self::Perbaikan => 'Perbaikan',
            self::Keduanya => 'Perawatan dan Perbaikan',
        };
    }
}
