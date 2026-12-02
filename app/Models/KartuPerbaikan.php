<?php

namespace App\Models;

use App\Enums\StatusKartu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Kartu Laporan Hasil Perbaikan (FM-Polnes-11-02-03/R3, bagian bawah).
 * Vendor mengirim foto sebelum dan sesudah perbaikan; Admin UPA mengisi uraian, tanggal, material, dan biaya.
 */
class KartuPerbaikan extends Model
{
    protected $table = 'kartu_perbaikan';

    protected $fillable = [
        'laporan_kerusakan_id', 'status', 'catatan_kembali', 'diisi_oleh',
        'uraian_pekerjaan', 'nama_teknisi', 'tanggal_pengerjaan', 'kegiatan_sebelum', 'kegiatan_sesudah',
        'total_biaya', 'putaran', 'dikirim_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusKartu::class,
            'tanggal_pengerjaan' => 'date',
            'dikirim_at' => 'datetime',
        ];
    }

    public function laporanKerusakan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class);
    }

    /** Admin UPA yang terakhir mengisi kartu. */
    public function pengisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diisi_oleh');
    }

    public function material(): MorphMany
    {
        return $this->morphMany(Material::class, 'kartu');
    }

    public function pemeriksaan(): MorphMany
    {
        return $this->morphMany(Pemeriksaan::class, 'kartu');
    }

    /** Foto sebelum dan sesudah perbaikan. */
    public function foto(): MorphMany
    {
        return $this->morphMany(FotoKegiatan::class, 'kartu')->orderBy('urutan')->orderBy('id');
    }

    /** Nama kegiatan di bawah kelompok foto, mis. "Bongkar AC"; bawaan "Sebelum Perbaikan" / "Sesudah Perbaikan". */
    public function namaKegiatan(string $jenis): string
    {
        $isian = $jenis === FotoKegiatan::SEBELUM ? $this->kegiatan_sebelum : $this->kegiatan_sesudah;

        return $isian ?: FotoKegiatan::PERBAIKAN[$jenis];
    }

    /** Uraian, tanggal, material, dan biaya sudah diisi Admin UPA setidaknya sekali. */
    public function sudahDiisi(): bool
    {
        return $this->putaran > 0;
    }
}
