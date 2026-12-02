<?php

namespace App\Enums;

enum KategoriAset: string
{
    case Ac = 'ac';
    case LabBengkel = 'lab_bengkel';
    case Penunjang = 'penunjang';

    public function label(): string
    {
        return match ($this) {
            self::Ac => 'AC',
            self::LabBengkel => 'Peralatan Laboratorium/Bengkel',
            self::Penunjang => 'Peralatan Penunjang',
        };
    }

    /** Awalan kode aset, misalnya AC-TIK-003. */
    public function awalanKode(): string
    {
        return match ($this) {
            self::Ac => 'AC',
            self::LabBengkel => 'LB',
            self::Penunjang => 'PJ',
        };
    }
}
