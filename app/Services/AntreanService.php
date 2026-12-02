<?php

namespace App\Services;

use App\Enums\StatusLaporan;
use App\Models\LaporanKerusakan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Antrean prioritas perbaikan.
 *
 * Metode:
 * 1. Urutan antrean: laporan yang sudah disetujui diurutkan sesuai waktu masuk
 *    (yang lebih dulu, lebih dulu). Tingkat kerusakan tidak dipakai untuk mengurutkan.
 * 2. Penjadwalan slot paling awal (earliest-fit)
 *    Setiap laporan, sesuai urutan antrean, diberi slot paling awal yang:
 *    - berada di hari dan jam kerja vendor (config/upa.php),
 *    - tidak bentrok dengan pekerjaan lain yang sudah dijadwalkan di ruang yang sama.
 *
 * Untuk mengubah aturan urutan, ubah fungsi urutkan().
 * Untuk mengubah aturan slot, ubah fungsi cariSlot().
 */
class AntreanService
{
    /**
     * Antrean laporan yang sudah disetujui dan belum ditugaskan ke vendor,
     * lengkap dengan posisi dan usulan slot.
     *
     * @return Collection<int, array{laporan: LaporanKerusakan, posisi: int, slot: ?array}>
     */
    public function susun(?CarbonImmutable $sekarang = null): Collection
    {
        $sekarang ??= CarbonImmutable::now();

        $laporan = $this->urutkan(
            LaporanKerusakan::query()
                ->with(['aset.ruang.gedung', 'unit', 'pelapor'])
                ->where('status', StatusLaporan::Disetujui)
                ->get()
        );

        // Slot yang sudah terisi oleh pekerjaan yang sedang dikerjakan.
        $terpakai = $this->slotTerpakai();

        return $laporan->values()->map(function (LaporanKerusakan $l, int $i) use (&$terpakai, $sekarang) {
            $slot = $this->cariSlot($l->aset->ruang_id, $sekarang, $terpakai);
            if ($slot) {
                $terpakai[$l->aset->ruang_id][] = $slot; // slot ini dipesan untuk laporan berikutnya
            }

            return ['laporan' => $l, 'posisi' => $i + 1, 'slot' => $slot];
        });
    }

    /** Urutan antrean: sesuai waktu laporan masuk. */
    public function urutkan(Collection $laporan): Collection
    {
        return $laporan->sortBy([
            fn ($a, $b) => $a->created_at <=> $b->created_at,
            fn ($a, $b) => $a->id <=> $b->id,
        ])->values();
    }

    /**
     * Slot paling awal untuk satu ruang (earliest-fit).
     *
     * @param  array<int, array<int, array{mulai: CarbonImmutable, selesai: CarbonImmutable}>>  $terpakai
     * @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null
     */
    public function cariSlot(int $ruangId, CarbonImmutable $mulaiDari, array $terpakai = []): ?array
    {
        $durasi = config('upa.durasi_slot_menit');
        $langkah = max(5, config('upa.langkah_slot_menit'));
        $hariKerja = config('upa.hari_kerja');
        [$jamMulai, $menitMulai] = array_map('intval', explode(':', config('upa.jam_kerja_mulai')));
        [$jamSelesai, $menitSelesai] = array_map('intval', explode(':', config('upa.jam_kerja_selesai')));

        for ($h = 0; $h <= config('upa.batas_cari_hari'); $h++) {
            $tanggal = $mulaiDari->startOfDay()->addDays($h);
            if (! in_array($tanggal->dayOfWeekIso, $hariKerja, true)) {
                continue;
            }

            // Waktu ruang yang sudah terisi pekerjaan lain pada tanggal ini.
            $sibuk = collect($terpakai[$ruangId] ?? [])->filter(fn ($s) => $s['mulai']->isSameDay($tanggal));

            $batasAkhir = $tanggal->setTime($jamSelesai, $menitSelesai);
            for ($mulai = $tanggal->setTime($jamMulai, $menitMulai); $mulai->addMinutes($durasi) <= $batasAkhir; $mulai = $mulai->addMinutes($langkah)) {
                if ($mulai < $mulaiDari) {
                    continue;
                }
                $selesai = $mulai->addMinutes($durasi);
                $bentrok = $sibuk->contains(fn ($s) => $mulai < $s['selesai'] && $selesai > $s['mulai']);
                if (! $bentrok) {
                    return ['mulai' => $mulai, 'selesai' => $selesai];
                }
            }
        }

        return null; // tidak ada slot dalam batas pencarian
    }

    /** Jadwal pekerjaan yang sedang berjalan, dikelompokkan per ruang. */
    private function slotTerpakai(): array
    {
        $terpakai = [];
        LaporanKerusakan::query()
            ->with('aset:id,ruang_id')
            ->whereIn('status', [StatusLaporan::Dikerjakan])
            ->whereNotNull('jadwal_mulai')
            ->get()
            ->each(function (LaporanKerusakan $l) use (&$terpakai) {
                $terpakai[$l->aset->ruang_id][] = [
                    'mulai' => CarbonImmutable::parse($l->jadwal_mulai),
                    'selesai' => CarbonImmutable::parse($l->jadwal_selesai ?? $l->jadwal_mulai),
                ];
            });

        return $terpakai;
    }
}
