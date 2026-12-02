<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Foto dokumentasi kegiatan pada kartu hasil (disimpan di disk lokal, bukan folder publik).
 *   jenis "sebelum"          : foto kondisi sebelum perbaikan (kartu perbaikan), urut sesuai `urutan`
 *   jenis "sesudah"          : foto kondisi sesudah perbaikan (kartu perbaikan)
 *   jenis "cleaning_indoor"  : foto Cleaning Indoor kartu perawatan AC
 *   jenis "cleaning_outdoor" : foto Cleaning Outdoor kartu perawatan AC
 *   jenis "kartu_riwayat"    : satu foto kartu riwayat yang ditempel di unit
 */
class FotoKegiatan extends Model
{
    protected $table = 'foto_kegiatan';

    protected $fillable = ['jenis', 'urutan', 'path'];

    public const KARTU_RIWAYAT = 'kartu_riwayat';

    public const CLEANING_INDOOR = 'cleaning_indoor';

    public const CLEANING_OUTDOOR = 'cleaning_outdoor';

    /** Jenis foto kartu perawatan AC dan namanya, sesuai urutan cetak. */
    public const CLEANING = [self::CLEANING_INDOOR => 'Cleaning Indoor', self::CLEANING_OUTDOOR => 'Cleaning Outdoor'];

    public const SEBELUM = 'sebelum';

    public const SESUDAH = 'sesudah';

    /** Jenis foto kartu perbaikan dan nama bawaannya, sesuai urutan cetak. */
    public const PERBAIKAN = [self::SEBELUM => 'Sebelum Perbaikan', self::SESUDAH => 'Sesudah Perbaikan'];

    /** Batas jumlah foto per jenis (sebelum / sesudah) pada kartu perbaikan. */
    public const MAKS_PERBAIKAN = 5;

    /** Jumlah foto per jenis cleaning (indoor / outdoor) pada kartu perawatan: tepat satu. */
    public const MAKS_CLEANING = 1;

    public function kartu(): MorphTo
    {
        return $this->morphTo();
    }
}
