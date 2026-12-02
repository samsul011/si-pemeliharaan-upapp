<?php

namespace App\Enums;

/**
 * Status Kartu Laporan Hasil Perawatan dan Kartu Laporan Hasil Perbaikan:
 *   selesai        -> vendor sudah mengisi dan mengirim kartu; masuk Rekap
 *   menunggu_isian, dikembalikan -> status lama (alur sebelumnya), hanya tersisa pada data lama; vendor masih boleh mengirim kartunya
 */
enum StatusKartu: string
{
    case MenungguIsian = 'menunggu_isian';
    case Dikembalikan = 'dikembalikan';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::MenungguIsian => 'Menunggu kartu',
            default => ucfirst($this->value),
        };
    }

    /** Vendor masih boleh mengubah foto kartu. */
    public function bolehUbahFoto(): bool
    {
        return $this === self::MenungguIsian || $this === self::Dikembalikan;
    }
}
