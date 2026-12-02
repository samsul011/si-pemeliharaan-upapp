<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Material extends Model
{
    protected $table = 'material';

    protected $fillable = ['nama', 'kode', 'harga'];

    public function kartu(): MorphTo
    {
        return $this->morphTo();
    }
}
