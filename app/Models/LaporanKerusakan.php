<?php

namespace App\Models;

use App\Enums\StatusLaporan;
use App\Enums\TingkatKerusakan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LaporanKerusakan extends Model
{
    protected $table = 'laporan_kerusakan';

    protected $fillable = [
        'nomor', 'tanggal', 'aset_id', 'pelapor_id', 'unit_id', 'tingkat_kerusakan', 'jenis_kerusakan',
        'foto', 'status', 'disetujui_oleh', 'disetujui_at', 'vendor_id', 'ditugaskan_at',
        'jadwal_mulai', 'jadwal_selesai', 'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tingkat_kerusakan' => TingkatKerusakan::class,
            'status' => StatusLaporan::class,
            'disetujui_at' => 'datetime',
            'ditugaskan_at' => 'datetime',
            'jadwal_mulai' => 'datetime',
            'jadwal_selesai' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->oldest();
    }

    public function kartuPerbaikan(): HasOne
    {
        return $this->hasOne(KartuPerbaikan::class);
    }

    /** Batasi daftar laporan sesuai peran pengguna yang melihat. */
    public function scopeTerlihatOleh($query, User $user)
    {
        return match ($user->peran) {
            \App\Enums\Peran::Pelapor => $query->where('pelapor_id', $user->id),
            \App\Enums\Peran::Vendor => $query->where('vendor_id', $user->vendor_id ?? 0),
            default => $query,
        };
    }

    /**
     * Laporan yang menjadi urusan akun jurusan/unit: dibuat akun itu, berasal dari jurusannya,
     * atau unitnya berada di gedung milik jurusan tersebut. Dipakai halaman Gedung Jurusan.
     */
    public function scopeMilikJurusan($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->where('pelapor_id', $user->id);
            if ($user->unit_id) {
                $q->orWhere('unit_id', $user->unit_id)
                    ->orWhereHas('aset.ruang.gedung', fn ($g) => $g->where('unit_id', $user->unit_id));
            }
        });
    }

    public function bolehDilihatOleh(User $user): bool
    {
        return match ($user->peran) {
            // Akun jurusan: laporannya sendiri, laporan jurusannya, dan laporan di gedung milik jurusannya.
            \App\Enums\Peran::Pelapor => $this->pelapor_id === $user->id || ($user->unit_id !== null
                && ($this->unit_id === $user->unit_id || $this->aset?->ruang?->gedung?->unit_id === $user->unit_id)),
            \App\Enums\Peran::Vendor => $user->vendor_id !== null && $this->vendor_id === $user->vendor_id,
            default => true,
        };
    }

    /** Waktu tercapainya setiap tahap status, diambil dari riwayat. */
    public function waktuTahap(): array
    {
        $waktu = [];
        foreach ($this->riwayatStatus as $r) {
            $waktu[$r->status->value] = $r->created_at;
        }

        return $waktu;
    }

    /** Nomor laporan berikutnya, mis. LK-2026-0001. */
    public static function nomorBerikutnya(?int $tahun = null): string
    {
        return \App\Support\Nomor::berikutnya(static::class, 'LK', $tahun);
    }
}
