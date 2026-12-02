<?php

namespace App\Services;

use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use App\Models\Gedung;
use App\Models\JadwalPerawatan;
use App\Models\KartuPerawatan;
use App\Models\KelompokRotasi;
use App\Models\LaporanKerusakan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Rekap kegiatan dan biaya UPA untuk satu tahun penuh atau satu bulan.
 *
 * Aturan hitung (silakan ubah bila UPA memakai aturan lain):
 *   - Laporan masuk     : laporan kerusakan yang tanggal laporannya di dalam periode.
 *   - Perbaikan selesai : laporan yang selesai (kartu dikirim vendor) di dalam periode.
 *   - Biaya perbaikan   : total biaya kartu perbaikan dari laporan yang selesai di dalam periode.
 *   - Lama penyelesaian : dari laporan dibuat sampai selesai, dirata-rata dalam hari.
 *   - Perawatan         : kartu perawatan pada jadwal bulan-bulan di dalam periode.
 *   - Biaya perawatan   : total biaya kartu perawatan yang sudah selesai diisi.
 *   - Target perawatan  : jumlah AC aktif saat ini pada gedung kelompok rotasi bulan itu.
 */
class RekapService
{
    public function __construct(private PerawatanService $perawatan)
    {
    }

    public function susun(int $tahun, ?int $bulan = null): array
    {
        $perbaikan = $this->perbaikan($tahun, $bulan);
        $perawatan = $this->perawatan($tahun, $bulan);

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'periode' => $this->namaPeriode($tahun, $bulan),
            'perbaikan' => $perbaikan,
            'perawatan' => $perawatan,
            'total_biaya' => $perbaikan['biaya'] + $perawatan['biaya'],
        ];
    }

    /** Mis. "November 2026" atau "Tahun 2026". */
    public function namaPeriode(int $tahun, ?int $bulan): string
    {
        return $bulan ? CarbonImmutable::create($tahun, $bulan)->translatedFormat('F Y') : "Tahun {$tahun}";
    }

    /** Tanggal awal dan akhir periode. */
    public function rentang(int $tahun, ?int $bulan): array
    {
        $awal = CarbonImmutable::create($tahun, $bulan ?? 1, 1)->startOfDay();

        return [$awal, $bulan ? $awal->endOfMonth() : $awal->endOfYear()];
    }

    private function perbaikan(int $tahun, ?int $bulan): array
    {
        [$awal, $akhir] = $this->rentang($tahun, $bulan);

        $masuk = LaporanKerusakan::with('unit')
            ->whereDate('tanggal', '>=', $awal->toDateString())
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->get();

        $selesai = LaporanKerusakan::with(['unit', 'vendor', 'kartuPerbaikan'])
            ->where('status', StatusLaporan::Selesai)
            ->whereBetween('selesai_at', [$awal, $akhir])
            ->get();

        $biaya = fn (Collection $daftar) => (int) $daftar->sum(fn (LaporanKerusakan $l) => $l->kartuPerbaikan?->total_biaya ?? 0);
        $lamaHari = $selesai->map(fn (LaporanKerusakan $l) => $l->created_at->diffInMinutes($l->selesai_at) / 1440);

        $perVendor = $selesai->groupBy('vendor_id')
            ->map(fn (Collection $daftar) => [
                'nama' => $daftar->first()->vendor?->nama ?? '—',
                'selesai' => $daftar->count(),
                'biaya' => $biaya($daftar),
            ])
            ->sortBy('nama')
            ->values();

        $perUnit = $masuk->pluck('unit_id')->merge($selesai->pluck('unit_id'))->unique()
            ->map(function ($unitId) use ($masuk, $selesai, $biaya) {
                $m = $masuk->where('unit_id', $unitId);
                $s = $selesai->where('unit_id', $unitId);

                return [
                    'nama' => ($m->first() ?? $s->first())->unit?->nama ?? 'Wakil Direktur',
                    'masuk' => $m->count(),
                    'selesai' => $s->count(),
                    'biaya' => $biaya($s),
                ];
            })
            ->sortBy('nama')
            ->values();

        return [
            'masuk' => $masuk->count(),
            'selesai' => $selesai->count(),
            'biaya' => $biaya($selesai),
            'rata_hari' => $lamaHari->isEmpty() ? null : round($lamaHari->avg(), 1),
            'rata_teks' => match (true) {
                $lamaHari->isEmpty() => 'Belum ada yang selesai',
                $lamaHari->avg() < 1 => 'Rata-rata kurang dari 1 hari',
                default => 'Rata-rata '.number_format($lamaHari->avg(), 1, ',', '.').' hari',
            },
            'per_vendor' => $perVendor,
            'per_unit' => $perUnit,
        ];
    }

    private function perawatan(int $tahun, ?int $bulan): array
    {
        $daftarBulan = $bulan ? [$bulan] : range(1, 12);

        // Kelompok rotasi beserta targetnya (jumlah AC aktif pada gedung kelompok tersebut).
        $kelompok = KelompokRotasi::all()->keyBy('bulan_mulai');
        $target = $kelompok->mapWithKeys(fn (KelompokRotasi $k) => [
            $k->id => array_sum($this->perawatan->jumlahAcPerGedung(Gedung::where('kelompok_rotasi_id', $k->id)->pluck('id'))),
        ]);

        $jadwal = JadwalPerawatan::where('tahun', $tahun)->whereIn('bulan', $daftarBulan)->get()->keyBy('bulan');
        $kartu = KartuPerawatan::with('vendor')->whereIn('jadwal_perawatan_id', $jadwal->pluck('id'))->get();
        $selesai = $kartu->where('status', StatusKartu::Selesai);

        $perBulan = collect($daftarBulan)->map(function (int $b) use ($tahun, $kelompok, $target, $jadwal, $kartu) {
            $k = $kelompok->get((($b - 1) % 4) + 1);
            $kartuBulan = $jadwal->has($b) ? $kartu->where('jadwal_perawatan_id', $jadwal[$b]->id) : collect();
            $selesaiBulan = $kartuBulan->where('status', StatusKartu::Selesai);

            return [
                'bulan' => $b,
                'nama' => CarbonImmutable::create($tahun, $b)->translatedFormat('F'),
                'kelompok' => $k?->nama ?? '—',
                'target' => $k ? (int) $target[$k->id] : 0,
                'dikirim' => $kartuBulan->count(),
                'selesai' => $selesaiBulan->count(),
                'biaya' => (int) $selesaiBulan->sum('total_biaya'),
            ];
        });

        $perVendor = $kartu->groupBy('vendor_id')
            ->map(function (Collection $daftar) {
                $s = $daftar->where('status', StatusKartu::Selesai);

                return [
                    'nama' => $daftar->first()->vendor?->nama ?? '—',
                    'dikirim' => $daftar->count(),
                    'selesai' => $s->count(),
                    'biaya' => (int) $s->sum('total_biaya'),
                ];
            })
            ->sortBy('nama')
            ->values();

        return [
            'target' => $perBulan->sum('target'),
            'dikirim' => $kartu->count(),
            'selesai' => $selesai->count(),
            'biaya' => (int) $selesai->sum('total_biaya'),
            'per_bulan' => $perBulan,
            'per_vendor' => $perVendor,
        ];
    }

    /** Daftar laporan kerusakan yang masuk atau selesai di dalam periode (untuk unduhan Excel). */
    public function daftarPerbaikan(int $tahun, ?int $bulan): Collection
    {
        [$awal, $akhir] = $this->rentang($tahun, $bulan);

        return LaporanKerusakan::with(['aset.ruang.gedung', 'unit', 'vendor', 'kartuPerbaikan'])
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereDate('tanggal', '>=', $awal->toDateString())->whereDate('tanggal', '<=', $akhir->toDateString()))
                ->orWhereBetween('selesai_at', [$awal, $akhir]))
            ->orderBy('tanggal')
            ->orderBy('nomor')
            ->get();
    }

    /** Daftar kartu perawatan pada jadwal di dalam periode (untuk unduhan Excel). */
    public function daftarPerawatan(int $tahun, ?int $bulan): Collection
    {
        return KartuPerawatan::with(['aset.ruang.gedung.unit', 'vendor', 'jadwalPerawatan.kelompokRotasi'])
            ->whereHas('jadwalPerawatan', fn ($q) => $q->where('tahun', $tahun)->when($bulan, fn ($q) => $q->where('bulan', $bulan)))
            ->orderBy('nomor')
            ->get();
    }
}
