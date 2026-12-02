<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanKelompok extends Model
{
    protected $table = 'usulan_kelompok';

    protected $fillable = ['gedung_id', 'kelompok_rotasi_id', 'sumber', 'catatan'];

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(Gedung::class);
    }

    public function kelompokRotasi(): BelongsTo
    {
        return $this->belongsTo(KelompokRotasi::class);
    }
}
