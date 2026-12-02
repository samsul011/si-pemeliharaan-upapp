<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokRotasi extends Model
{
    protected $table = 'kelompok_rotasi';

    protected $fillable = ['nomor', 'nama', 'bulan_mulai'];

    public function gedung(): HasMany
    {
        return $this->hasMany(Gedung::class);
    }

    public function jadwalPerawatan(): HasMany
    {
        return $this->hasMany(JadwalPerawatan::class);
    }

    /** Bulan-bulan perawatan kelompok ini dalam setahun (selang 4 bulan). */
    public function bulanPerawatan(): array
    {
        return [$this->bulan_mulai, $this->bulan_mulai + 4, $this->bulan_mulai + 8];
    }

    /** Kelompok yang dirawat pada bulan tertentu (1-12). */
    public static function untukBulan(int $bulan): ?self
    {
        return static::where('bulan_mulai', (($bulan - 1) % 4) + 1)->first();
    }
}
