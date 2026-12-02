<?php

namespace App\Models;

use App\Enums\KeputusanPemeriksaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Pemeriksaan extends Model
{
    protected $table = 'pemeriksaan';

    protected $fillable = ['putaran', 'tingkat', 'user_id', 'nama', 'jabatan', 'keputusan', 'catatan'];

    protected function casts(): array
    {
        return ['keputusan' => KeputusanPemeriksaan::class];
    }

    public function kartu(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
