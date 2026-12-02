<?php

namespace App\Models;

use App\Support\NamaRuang;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruang extends Model
{
    protected $table = 'ruang';

    protected $fillable = ['gedung_id', 'nama', 'lantai'];

    /** Nama ruang selalu memakai angka biasa ("Kelas 2"), bukan angka Romawi. */
    protected function nama(): Attribute
    {
        return Attribute::make(set: fn (string $nilai) => NamaRuang::angka(trim($nilai)));
    }

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(Gedung::class);
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class);
    }
}
