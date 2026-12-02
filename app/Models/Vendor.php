<?php

namespace App\Models;

use App\Enums\JenisLayananVendor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $table = 'vendor';

    protected $fillable = ['nama', 'jenis_layanan', 'khusus_lab', 'no_hp', 'alamat', 'kontrak_mulai', 'kontrak_selesai', 'aktif'];

    protected function casts(): array
    {
        return [
            'jenis_layanan' => JenisLayananVendor::class,
            'khusus_lab' => 'boolean',
            'kontrak_mulai' => 'date',
            'kontrak_selesai' => 'date',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Vendor aktif yang masa kontraknya mencakup (sebagian) rentang tanggal [awal, akhir].
     * Tanpa argumen: kontrak berlaku hari ini.
     */
    public function scopeBerkontrak($query, CarbonInterface|string|null $awal = null, CarbonInterface|string|null $akhir = null)
    {
        $awal = Carbon::parse($awal ?? today())->toDateString();
        $akhir = Carbon::parse($akhir ?? $awal)->toDateString();

        return $query->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('kontrak_mulai')->orWhereDate('kontrak_mulai', '<=', $akhir))
            ->where(fn ($q) => $q->whereNull('kontrak_selesai')->orWhereDate('kontrak_selesai', '>=', $awal));
    }

    /** Apakah vendor aktif dan kontraknya berlaku pada tanggal tersebut (bawaan: hari ini). */
    public function kontrakBerlaku(CarbonInterface|string|null $tanggal = null): bool
    {
        return $this->alasanTidakBerlaku($tanggal) === null;
    }

    /** Alasan vendor tidak dapat bekerja pada tanggal tersebut, atau null bila kontraknya berlaku. */
    public function alasanTidakBerlaku(CarbonInterface|string|null $tanggal = null): ?string
    {
        $tanggal = Carbon::parse($tanggal ?? today())->startOfDay();

        return match (true) {
            ! $this->aktif => "Vendor {$this->nama} sudah dinonaktifkan.",
            $this->kontrak_mulai && $tanggal->lt($this->kontrak_mulai) => "Kontrak {$this->nama} baru dimulai {$this->kontrak_mulai->translatedFormat('j F Y')}.",
            $this->kontrak_selesai && $tanggal->gt($this->kontrak_selesai) => "Kontrak {$this->nama} sudah berakhir pada {$this->kontrak_selesai->translatedFormat('j F Y')}.",
            default => null,
        };
    }

    /** Status singkat untuk daftar vendor: Berlaku, Belum mulai, Berakhir, atau Nonaktif. */
    public function statusKontrak(): string
    {
        $hariIni = today();

        return match (true) {
            ! $this->aktif => 'Nonaktif',
            $this->kontrak_mulai && $hariIni->lt($this->kontrak_mulai) => 'Belum mulai',
            $this->kontrak_selesai && $hariIni->gt($this->kontrak_selesai) => 'Berakhir',
            default => 'Berlaku',
        };
    }

    /** Masa kontrak untuk ditampilkan, mis. "1 Des 2026 – 31 Des 2026". */
    public function masaKontrak(): string
    {
        if (! $this->kontrak_mulai && ! $this->kontrak_selesai) {
            return 'Tidak dibatasi';
        }

        return ($this->kontrak_mulai?->translatedFormat('j M Y') ?? '…').' – '.($this->kontrak_selesai?->translatedFormat('j M Y') ?? '…');
    }

    /** Vendor yang dapat menerima pekerjaan perawatan AC. */
    public function scopePerawatan($query)
    {
        return $query->where('aktif', true)->whereIn('jenis_layanan', [
            JenisLayananVendor::Perawatan->value, JenisLayananVendor::Keduanya->value,
        ]);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class);
    }

    public function pembagianVendor(): HasMany
    {
        return $this->hasMany(PembagianVendor::class);
    }

    public function kartuPerawatan(): HasMany
    {
        return $this->hasMany(KartuPerawatan::class);
    }
}
