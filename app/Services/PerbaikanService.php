<?php

namespace App\Services;

use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use App\Models\FotoKegiatan;
use App\Models\KartuPerbaikan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Gambar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Alur perbaikan setelah laporan disetujui Wakil Direktur:
 *   1. Teknisi/Admin UPA menugaskan vendor (laporan Dikerjakan);
 *   2. vendor mengisi Kartu Laporan Hasil Perbaikan (foto sebelum/sesudah, uraian, tanggal, material, biaya)
 *      lalu mengirimnya; kartu dan laporan langsung Selesai dan masuk Rekap.
 */
class PerbaikanService
{
    public function __construct(private LaporanService $laporan)
    {
    }

    /** Admin UPA menugaskan vendor beserta jadwal pengerjaannya. */
    public function tugaskan(LaporanKerusakan $laporan, Vendor $vendor, CarbonImmutable $mulai, User $admin): void
    {
        abort_unless($laporan->status === StatusLaporan::Disetujui, 422, 'Laporan ini tidak sedang menunggu penugasan.');

        DB::transaction(function () use ($laporan, $vendor, $mulai, $admin) {
            $selesai = $mulai->addMinutes(config('upa.durasi_slot_menit'));

            $laporan->update([
                'vendor_id' => $vendor->id,
                'ditugaskan_at' => now(),
                'jadwal_mulai' => $mulai,
                'jadwal_selesai' => $selesai,
                'status' => StatusLaporan::Dikerjakan,
            ]);

            $this->laporan->catat($laporan, StatusLaporan::Dikerjakan, $admin,
                "Ditugaskan ke {$vendor->nama}, jadwal ".$mulai->translatedFormat('l, j F Y H.i').'–'.$selesai->format('H.i').'.');
        });
    }

    /**
     * Vendor mengisi dan mengirim Kartu Laporan Hasil Perbaikan: foto sebelum/sesudah, uraian, tanggal, material, dan
     * biaya. Kartu dan laporan langsung Selesai, lalu datanya masuk Rekap.
     *
     * $isian = ['uraian_pekerjaan' => string, 'tanggal_pengerjaan' => string, 'kegiatan_sebelum' => ?string, 'kegiatan_sesudah' => ?string]
     * $material = list<array{nama: string, kode: ?string, harga: int}>
     * $foto = [
     *   'sebelum' => UploadedFile[]  foto baru (ditambahkan setelah foto lama jenis yang sama)
     *   'sesudah' => UploadedFile[]
     *   'kartu_riwayat' => ?UploadedFile  foto kartu riwayat (opsional, mengganti yang lama)
     *   'hapus'   => int[]           id foto lama yang dihapus
     * ]
     */
    public function kirimKartu(LaporanKerusakan $laporan, User $vendor, string $namaTeknisi, array $isian, array $material, array $foto): KartuPerbaikan
    {
        abort_unless($laporan->status === StatusLaporan::Dikerjakan, 422, 'Kartu hanya dapat dikirim saat laporan berstatus Dikerjakan.');
        abort_unless($vendor->vendor_id && $vendor->vendor_id === $laporan->vendor_id, 403, 'Pekerjaan ini tidak ditugaskan ke vendor Anda.');

        // Foto diolah dan disimpan dulu (di luar transaksi); bila transaksi gagal, file baru dihapus lagi.
        $baru = [];
        foreach (array_keys(FotoKegiatan::PERBAIKAN) as $jenis) {
            $baru[$jenis] = collect($foto[$jenis] ?? [])->filter()->map(fn ($file) => Gambar::simpan($file, 'perbaikan'))->values()->all();
        }
        $riwayat = ($foto['kartu_riwayat'] ?? null) ? Gambar::simpan($foto['kartu_riwayat'], 'perbaikan') : null;
        $hapus = array_map('intval', $foto['hapus'] ?? []);

        try {
            [$kartu, $fotoLama] = DB::transaction(fn () => $this->simpanKartu($laporan, $vendor, $namaTeknisi, $isian, $material, $baru, $riwayat, $hapus));
        } catch (\Throwable $e) {
            collect($baru)->flatten()->push($riwayat)->filter()->each(fn ($path) => Gambar::hapus($path));
            throw $e;
        }

        // File foto yang dihapus baru dibuang setelah data tersimpan.
        foreach ($fotoLama as $path) {
            Gambar::hapus($path);
        }

        return $kartu;
    }

    /** @return array{0: KartuPerbaikan, 1: list<string>} kartu dan path foto lama yang dibuang */
    private function simpanKartu(LaporanKerusakan $laporan, User $vendor, string $namaTeknisi, array $isian, array $material, array $baru, ?string $riwayatBaru, array $hapus): array
    {
        $laporan = LaporanKerusakan::lockForUpdate()->findOrFail($laporan->id);
        abort_unless($laporan->status === StatusLaporan::Dikerjakan, 422, 'Kartu ini sudah dikirim.');

        $kartu = KartuPerbaikan::where('laporan_kerusakan_id', $laporan->id)->lockForUpdate()->first();
        abort_if($kartu && ! $kartu->status->bolehUbahFoto(), 422, 'Kartu ini sudah dikirim.');

        $kartu ??= new KartuPerbaikan(['laporan_kerusakan_id' => $laporan->id, 'putaran' => 0]);
        $kartu->fill([
            'nama_teknisi' => $namaTeknisi,
            'uraian_pekerjaan' => $isian['uraian_pekerjaan'],
            'tanggal_pengerjaan' => $isian['tanggal_pengerjaan'],
            'kegiatan_sebelum' => trim((string) ($isian['kegiatan_sebelum'] ?? '')) ?: null,
            'kegiatan_sesudah' => trim((string) ($isian['kegiatan_sesudah'] ?? '')) ?: null,
            'total_biaya' => array_sum(array_column($material, 'harga')),
            'status' => StatusKartu::Selesai,
            'catatan_kembali' => null,
            'diisi_oleh' => $vendor->id,
            'putaran' => $kartu->putaran + 1,
            'dikirim_at' => now(),
        ])->save();

        // Foto: hapus yang dipilih, tambah foto baru di akhir jenisnya, lalu rapikan nomor urut 1, 2, 3, ...
        $fotoLama = [];
        foreach ($kartu->foto()->whereIn('id', $hapus)->get() as $f) {
            $fotoLama[] = $f->path;
            $f->delete();
        }
        if ($riwayatBaru) {
            foreach ($kartu->foto()->where('jenis', FotoKegiatan::KARTU_RIWAYAT)->get() as $f) {
                $fotoLama[] = $f->path;
                $f->delete();
            }
            $kartu->foto()->create(['jenis' => FotoKegiatan::KARTU_RIWAYAT, 'urutan' => 1, 'path' => $riwayatBaru]);
        }
        foreach ($baru as $jenis => $daftar) {
            $urutan = (int) $kartu->foto()->where('jenis', $jenis)->max('urutan');
            foreach ($daftar as $path) {
                $kartu->foto()->create(['jenis' => $jenis, 'urutan' => ++$urutan, 'path' => $path]);
            }
            $kartu->foto()->where('jenis', $jenis)->get()->values()
                ->each(fn (FotoKegiatan $f, int $i) => $f->urutan === $i + 1 || $f->update(['urutan' => $i + 1]));
        }

        // Daftar material diganti dengan isian terbaru.
        $kartu->material()->delete();
        foreach ($material as $m) {
            $kartu->material()->create($m);
        }

        $laporan->update(['status' => StatusLaporan::Selesai, 'selesai_at' => now()]);
        $this->laporan->catat($laporan, StatusLaporan::Selesai, $vendor, 'Kartu hasil perbaikan diisi dan dikirim vendor; perbaikan selesai.');

        return [$kartu, $fotoLama];
    }
}
