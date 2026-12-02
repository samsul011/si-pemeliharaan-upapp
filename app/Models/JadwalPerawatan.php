<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPerawatan extends Model
{
    protected $table = 'jadwal_perawatan';

    protected $fillable = ['tahun', 'bulan', 'kelompok_rotasi_id', 'catatan'];

    public function kelompokRotasi(): BelongsTo
    {
        return $this->belongsTo(KelompokRotasi::class);
    }

    public function pembagianVendor(): HasMany
    {
        return $this->hasMany(PembagianVendor::class);
    }

    public function kartuPerawatan(): HasMany
    {
        return $this->hasMany(KartuPerawatan::class);
    }

    /** Nama periode, mis. "November 2026". */
    public function getNamaAttribute(): string
    {
        return \Carbon\Carbon::create($this->tahun, $this->bulan)->translatedFormat('F Y');
    }
}
