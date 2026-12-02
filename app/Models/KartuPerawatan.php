<?php

namespace App\Models;

use App\Enums\StatusKartu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class KartuPerawatan extends Model
{
    protected $table = 'kartu_perawatan';

    protected $fillable = [
        'nomor', 'jadwal_perawatan_id', 'aset_id', 'vendor_id', 'tanggal', 'uraian_pekerjaan', 'kegiatan',
        'nama_teknisi', 'total_biaya', 'status', 'catatan_kembali', 'diisi_oleh', 'putaran',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'status' => StatusKartu::class,
        ];
    }

    public function jadwalPerawatan(): BelongsTo
    {
        return $this->belongsTo(JadwalPerawatan::class);
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** Admin UPA yang mengisi uraian, material, dan biaya. */
    public function pengisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diisi_oleh');
    }

    public function material(): MorphMany
    {
        return $this->morphMany(Material::class, 'kartu');
    }

    /** Semua foto dokumentasi (pekerjaan dan kartu riwayat), urut. */
    public function foto(): MorphMany
    {
        return $this->morphMany(FotoKegiatan::class, 'kartu')->orderBy('urutan')->orderBy('id');
    }

    public function pemeriksaan(): MorphMany
    {
        return $this->morphMany(Pemeriksaan::class, 'kartu');
    }

    /**
     * Siapa yang boleh melihat (dan mencetak) kartu ini:
     * vendor pemilik kartu, pejabat jurusan pemilik gedung, petugas UPA, dan Wakil Direktur
     * (lewat menu Rekap; hanya melihat, tidak memaraf).
     */
    public function bolehDilihatOleh(User $user): bool
    {
        $unitGedung = $this->aset->ruang->gedung->unit_id;

        return match ($user->peran) {
            \App\Enums\Peran::Vendor => $user->vendor_id === $this->vendor_id,
            \App\Enums\Peran::Pelapor => $unitGedung === null || $unitGedung === $user->unit_id,
            default => true,
        };
    }

    /** Nomor laporan perawatan berikutnya, mis. LP-2026-0001. */
    public static function nomorBerikutnya(?int $tahun = null): string
    {
        return \App\Support\Nomor::berikutnya(static::class, 'LP', $tahun);
    }
}
