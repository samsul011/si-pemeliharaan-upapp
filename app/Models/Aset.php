<?php

namespace App\Models;

use App\Enums\KategoriAset;
use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Aset extends Model
{
    protected $table = 'aset';

    protected $fillable = [
        'kode_aset', 'kategori', 'nama', 'ruang_id', 'jenis', 'kapasitas', 'merek',
        'no_inventaris', 'keterangan', 'aktif',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriAset::class,
            'aktif' => 'boolean',
        ];
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class);
    }

    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class);
    }

    public function kartuPerawatan(): HasMany
    {
        return $this->hasMany(KartuPerawatan::class);
    }

    /**
     * Riwayat kegiatan unit ini, terbaru di atas:
     *   - Perbaikan: dari laporan kerusakan (biaya dari Kartu Laporan Hasil Perbaikan)
     *   - Perawatan: dari Kartu Laporan Hasil Perawatan
     * Setiap baris: jenis, nomor, tanggal, uraian, vendor, biaya, selesai, status, url.
     */
    public function riwayat(): Collection
    {
        $perbaikan = $this->laporanKerusakan()->with(['vendor', 'kartuPerbaikan'])->get()
            ->map(fn (LaporanKerusakan $l) => [
                'jenis' => 'Perbaikan',
                'nomor' => $l->nomor,
                'tanggal' => $l->tanggal,
                'uraian' => $l->jenis_kerusakan,
                'vendor' => $l->vendor?->nama,
                'biaya' => $l->kartuPerbaikan?->total_biaya,
                'selesai' => $l->status === StatusLaporan::Selesai,
                'status' => $l->status,
                'url' => route('laporan.show', $l),
            ]);

        $perawatan = $this->kartuPerawatan()->with(['vendor', 'jadwalPerawatan'])->get()
            ->map(fn (KartuPerawatan $k) => [
                'jenis' => 'Perawatan',
                'nomor' => $k->nomor,
                'tanggal' => $k->tanggal,
                'uraian' => 'Perawatan periode '.$k->jadwalPerawatan->nama,
                'vendor' => $k->vendor?->nama,
                'biaya' => $k->total_biaya,
                'selesai' => $k->status === StatusKartu::Selesai,
                'status' => $k->status,
                'url' => route('perawatan.kartu', $k),
            ]);

        return $perbaikan->concat($perawatan)
            ->sortByDesc(fn ($r) => $r['tanggal']->format('Y-m-d').$r['nomor'])
            ->values();
    }

    /**
     * Kode aset berikutnya untuk kategori dan gedung tertentu, mis. AC-TIK-003.
     * Dibutuhkan karena data mitra belum memuat nomor inventaris.
     */
    public static function kodeBerikutnya(KategoriAset $kategori, Gedung $gedung): string
    {
        $awalan = $kategori->awalanKode().'-'.$gedung->kode.'-';

        $terakhir = static::where('kode_aset', 'like', $awalan.'%')
            ->pluck('kode_aset')
            ->map(fn (string $kode) => (int) substr($kode, strlen($awalan)))
            ->max() ?? 0;

        return $awalan.str_pad((string) ($terakhir + 1), 3, '0', STR_PAD_LEFT);
    }
}
