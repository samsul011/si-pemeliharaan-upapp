<?php

namespace App\Enums;

enum StatusLaporan: string
{
    case Dilaporkan = 'dilaporkan';
    case Disetujui = 'disetujui';
    case Dikerjakan = 'dikerjakan';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            default => ucfirst($this->value),
        };
    }

    /** Urutan tahap, dimulai dari 1. */
    public function urutan(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }
}
