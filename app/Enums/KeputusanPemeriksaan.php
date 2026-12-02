<?php

namespace App\Enums;

enum KeputusanPemeriksaan: string
{
    case Setuju = 'setuju';
    case Dikembalikan = 'dikembalikan';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
