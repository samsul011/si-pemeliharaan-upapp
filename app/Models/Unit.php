<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $table = 'unit';

    protected $fillable = ['nama', 'jenis'];

    public function gedung(): HasMany
    {
        return $this->hasMany(Gedung::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class);
    }
}
