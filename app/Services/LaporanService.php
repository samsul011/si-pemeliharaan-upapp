<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusLaporan;
use App\Enums\TingkatKerusakan;
use App\Models\Aset;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Alur Laporan Kerusakan: pembuatan, pengesahan Wakil Direktur, dan pencatatan riwayat status.
 */
class LaporanService
{
    /**
     * Membuat laporan kerusakan baru. Laporan pelapor menunggu persetujuan Wakil Direktur;
     * laporan yang dibuat Wakil Direktur sendiri langsung disetujui. Urutan antrean tetap sesuai waktu masuk.
     */
    public function buat(User $pelapor, Aset $aset, TingkatKerusakan $tingkat, string $jenisKerusakan,
        ?UploadedFile $foto = null): LaporanKerusakan
    {
        $pathFoto = $foto?->store('laporan');

        // Nomor laporan dibuat berurutan; diulang bila bentrok dengan laporan yang masuk bersamaan.
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return DB::transaction(function () use ($pelapor, $aset, $tingkat, $jenisKerusakan, $pathFoto) {
                    $laporan = LaporanKerusakan::create([
                        'nomor' => LaporanKerusakan::nomorBerikutnya(),
                        'tanggal' => now()->toDateString(),
                        'aset_id' => $aset->id,
                        'pelapor_id' => $pelapor->id,
                        'unit_id' => $pelapor->unit_id,
                        'tingkat_kerusakan' => $tingkat,
                        'jenis_kerusakan' => $jenisKerusakan,
                        'foto' => $pathFoto,
                        'status' => StatusLaporan::Dilaporkan,
                    ]);

                    $this->catat($laporan, StatusLaporan::Dilaporkan, $pelapor);

                    if ($pelapor->peran === Peran::Wadir) {
                        $this->sahkan($laporan, $pelapor);
                    }

                    return $laporan;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan >= 3) {
                    throw $e;
                }
            }
        }
    }

    /** Pengesahan oleh Wakil Direktur. Tidak ada penolakan: setiap laporan disahkan. */
    public function setujui(LaporanKerusakan $laporan, User $wadir): void
    {
        abort_unless($laporan->status === StatusLaporan::Dilaporkan, 422, 'Laporan ini sudah disetujui.');

        DB::transaction(fn () => $this->sahkan($laporan, $wadir));
    }

    private function sahkan(LaporanKerusakan $laporan, User $wadir): void
    {
        $laporan->update([
            'status' => StatusLaporan::Disetujui,
            'disetujui_oleh' => $wadir->id,
            'disetujui_at' => now(),
        ]);
        $this->catat($laporan, StatusLaporan::Disetujui, $wadir);
    }


    public function catat(LaporanKerusakan $laporan, StatusLaporan $status, ?User $user, ?string $catatan = null): void
    {
        $laporan->riwayatStatus()->create([
            'status' => $status,
            'user_id' => $user?->id,
            'catatan' => $catatan,
        ]);
    }
}
