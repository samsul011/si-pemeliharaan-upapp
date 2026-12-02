<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembagianVendor extends Model
{
    protected $table = 'pembagian_vendor';

    protected $fillable = ['jadwal_perawatan_id', 'gedung_id', 'vendor_id'];

    public function jadwalPerawatan(): BelongsTo
    {
        return $this->belongsTo(JadwalPerawatan::class);
    }

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(Gedung::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
