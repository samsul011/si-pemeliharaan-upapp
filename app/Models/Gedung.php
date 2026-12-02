<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Gedung extends Model
{
    protected $table = 'gedung';

    protected $fillable = ['kode', 'nama', 'unit_id', 'kelompok_rotasi_id', 'is_lab'];

    protected function casts(): array
    {
        return ['is_lab' => 'boolean'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function kelompokRotasi(): BelongsTo
    {
        return $this->belongsTo(KelompokRotasi::class);
    }

    public function ruang(): HasMany
    {
        return $this->hasMany(Ruang::class);
    }

    public function aset(): HasManyThrough
    {
        return $this->hasManyThrough(Aset::class, Ruang::class);
    }

    public function usulanKelompok(): HasOne
    {
        return $this->hasOne(UsulanKelompok::class);
    }
}
