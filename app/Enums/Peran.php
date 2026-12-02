<?php

namespace App\Enums;

enum Peran: string
{
    case Pelapor = 'pelapor';
    case Wadir = 'wadir';
    case AdminUpa = 'admin_upa';
    case Vendor = 'vendor';

    public function label(): string
    {
        return match ($this) {
            self::Pelapor => 'Pelapor (Jurusan/Unit)',
            self::Wadir => 'Wakil Direktur',
            self::AdminUpa => 'Admin UPA',
            self::Vendor => 'Vendor',
        };
    }
}
