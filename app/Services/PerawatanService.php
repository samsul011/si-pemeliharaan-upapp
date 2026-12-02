<?php

namespace App\Services;

use App\Enums\KategoriAset;
use App\Enums\StatusKartu;
use App\Models\Aset;
use App\Models\FotoKegiatan;
use App\Models\Gedung;
use App\Models\JadwalPerawatan;
use App\Models\KartuPerawatan;
use App\Models\KelompokRotasi;
use App\Models\PembagianVendor;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Gambar;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perawatan AC terjadwal.
 * Setiap bulan satu kelompok rotasi dirawat (kelompok 1: Jan/Mei/Sep, dst.).
 * Gedung pada kelompok itu dibagi ke vendor perawatan: tiga vendor untuk gedung umum
 * dan satu vendor khusus gedung laboratorium/bengkel. Untuk setiap unit AC, vendor memotret
 * Cleaning Indoor dan Cleaning Outdoor, lalu Admin UPA mengisi Kartu Laporan Hasil Perawatan
 * (FM-Polnes-11-02-01/R3): uraian pekerjaan, material, dan biaya.
 */
class PerawatanService
{
    /** Periode perawatan untuk bulan tertentu; dibuat otomatis bila belum ada. */
    public function periode(int $tahun, int $bulan): JadwalPerawatan
    {
        $kelompok = KelompokRotasi::untukBulan($bulan);
        abort_unless($kelompok, 422, 'Kelompok rotasi belum diatur.');

        return JadwalPerawatan::firstOrCreate(
            ['tahun' => $tahun, 'bulan' => $bulan],
            ['kelompok_rotasi_id' => $kelompok->id],
        );
    }

    public function periodeBerjalan(): JadwalPerawatan
    {
        return $this->periode((int) now()->format('Y'), (int) now()->format('n'));
    }

    /**
     * Rencana dan realisasi per gedung pada satu periode.
     *
     * @return Collection<int, array{gedung: Gedung, vendor: ?Vendor, jumlah_ac: int, dikerjakan: int, selesai: int}>
     */
    public function rincianGedung(JadwalPerawatan $jadwal): Collection
    {
        $gedung = Gedung::where('kelompok_rotasi_id', $jadwal->kelompok_rotasi_id)->orderBy('nama')->get();
        $pembagian = $jadwal->pembagianVendor()->with('vendor')->get()->keyBy('gedung_id');

        $jumlahAc = $this->jumlahAcPerGedung($gedung->pluck('id'));

        $kartu = KartuPerawatan::query()
            ->where('jadwal_perawatan_id', $jadwal->id)
            ->join('aset', 'aset.id', '=', 'kartu_perawatan.aset_id')
            ->join('ruang', 'ruang.id', '=', 'aset.ruang_id')
            ->selectRaw('ruang.gedung_id, count(*) as dikerjakan, sum(case when kartu_perawatan.status = ? then 1 else 0 end) as selesai', [StatusKartu::Selesai->value])
            ->groupBy('ruang.gedung_id')
            ->get()
            ->keyBy('gedung_id');

        return $gedung->map(fn (Gedung $g) => [
            'gedung' => $g,
            'vendor' => $pembagian->get($g->id)?->vendor,
            'jumlah_ac' => (int) ($jumlahAc[$g->id] ?? 0),
            'dikerjakan' => (int) ($kartu->get($g->id)->dikerjakan ?? 0),
            'selesai' => (int) ($kartu->get($g->id)->selesai ?? 0),
        ]);
    }

    /** Ringkasan per vendor dari rincian gedung. */
    public function rincianVendor(Collection $rincianGedung): Collection
    {
        return $rincianGedung
            ->filter(fn ($r) => $r['vendor'])
            ->groupBy(fn ($r) => $r['vendor']->id)
            ->map(fn (Collection $baris) => [
                'vendor' => $baris->first()['vendor'],
                'gedung' => $baris->count(),
                'jumlah_ac' => $baris->sum('jumlah_ac'),
                'dikerjakan' => $baris->sum('dikerjakan'),
                'selesai' => $baris->sum('selesai'),
            ])
            ->sortBy(fn ($r) => $r['vendor']->nama)
            ->values();
    }

    /** Vendor perawatan yang aktif dan masa kontraknya mencakup bulan periode tersebut. */
    public function vendorUntuk(JadwalPerawatan $jadwal): Collection
    {
        $awal = \Carbon\Carbon::create($jadwal->tahun, $jadwal->bulan, 1);

        return Vendor::perawatan()->berkontrak($awal, $awal->copy()->endOfMonth())->orderBy('nama')->get();
    }

    /** Menyimpan pembagian gedung ke vendor: [gedung_id => vendor_id atau null]. */
    public function simpanPembagian(JadwalPerawatan $jadwal, array $pembagian): void
    {
        DB::transaction(function () use ($jadwal, $pembagian) {
            foreach ($pembagian as $gedungId => $vendorId) {
                if ($vendorId) {
                    PembagianVendor::updateOrCreate(
                        ['jadwal_perawatan_id' => $jadwal->id, 'gedung_id' => $gedungId],
                        ['vendor_id' => $vendorId],
                    );
                } else {
                    PembagianVendor::where('jadwal_perawatan_id', $jadwal->id)->where('gedung_id', $gedungId)->delete();
                }
            }
        });
    }

    /**
     * Bagi rata otomatis: gedung lab ke vendor khusus lab, gedung umum ke vendor lain.
     * Gedung diurutkan dari jumlah AC terbanyak, lalu diberikan ke vendor yang bebannya paling kecil.
     */
    public function bagiOtomatis(JadwalPerawatan $jadwal): void
    {
        $rincian = $this->rincianGedung($jadwal);
        $vendor = $this->vendorUntuk($jadwal);
        $vendorLab = $vendor->where('khusus_lab', true)->values();
        $vendorUmum = $vendor->where('khusus_lab', false)->values();

        abort_if($vendorUmum->isEmpty(), 422, 'Belum ada vendor perawatan yang kontraknya berlaku pada '.$jadwal->nama.'.');

        $beban = $vendor->mapWithKeys(fn ($v) => [$v->id => 0])->all();
        $pembagian = [];

        foreach ($rincian->sortByDesc('jumlah_ac') as $r) {
            $calon = ($r['gedung']->is_lab && $vendorLab->isNotEmpty()) ? $vendorLab : $vendorUmum;
            $pilih = $calon->sortBy(fn ($v) => $beban[$v->id])->first();
            $pembagian[$r['gedung']->id] = $pilih->id;
            $beban[$pilih->id] += $r['jumlah_ac'];
        }

        $this->simpanPembagian($jadwal, $pembagian);
    }

    /** Gedung yang dibagikan ke vendor tertentu pada satu periode. */
    public function gedungVendor(JadwalPerawatan $jadwal, int $vendorId): Collection
    {
        return Gedung::whereIn('id', $jadwal->pembagianVendor()->where('vendor_id', $vendorId)->pluck('gedung_id'))
            ->orderBy('nama')
            ->get();
    }

    /** Apakah unit AC termasuk gedung yang dibagikan ke vendor pada periode ini. */
    public function asetMilikVendor(JadwalPerawatan $jadwal, Aset $aset, int $vendorId): bool
    {
        return $aset->kategori === KategoriAset::Ac
            && $jadwal->pembagianVendor()->where('vendor_id', $vendorId)->where('gedung_id', $aset->ruang->gedung_id)->exists();
    }

    /**
     * Vendor mengisi dan mengirim kartu satu unit AC: foto Cleaning Indoor/Outdoor, uraian pekerjaan, material, dan biaya.
     * Kartu langsung Selesai dan masuk Rekap; setelah itu tidak dapat diubah lagi.
     *
     * @param  list<array{nama: string, kode: ?string, harga: int}>  $material
     *
     * $foto = [
     *   'cleaning_indoor'  => UploadedFile[]   foto baru (ditambahkan setelah foto lama jenis yang sama)
     *   'cleaning_outdoor' => UploadedFile[]
     *   'kartu_riwayat'    => ?UploadedFile    foto kartu riwayat baru (mengganti yang lama)
     *   'hapus'            => int[]            id foto lama yang dihapus
     * ]
     */
    public function kirimKartu(JadwalPerawatan $jadwal, Aset $aset, User $vendor, string $namaTeknisi, string $uraian, array $material, array $foto = []): KartuPerawatan
    {
        abort_unless($vendor->vendor_id && $this->asetMilikVendor($jadwal, $aset, $vendor->vendor_id), 403,
            'Unit ini tidak termasuk gedung yang dibagikan ke vendor Anda.');

        // Foto diolah dan disimpan dulu (di luar transaksi); bila transaksi gagal, file baru dihapus lagi.
        $baru = [];
        foreach (array_keys(FotoKegiatan::CLEANING) as $jenis) {
            $baru[$jenis] = collect($foto[$jenis] ?? [])->filter()->map(fn ($file) => Gambar::simpan($file, 'perawatan'))->values()->all();
        }
        $riwayat = ($foto['kartu_riwayat'] ?? null) ? Gambar::simpan($foto['kartu_riwayat'], 'perawatan') : null;
        $hapus = array_map('intval', $foto['hapus'] ?? []);

        try {
            [$kartu, $fotoLama] = $this->simpanKartu($jadwal, $aset, $vendor, $namaTeknisi, $uraian, $material, $baru, $riwayat, $hapus);
        } catch (\Throwable $e) {
            collect($baru)->flatten()->push($riwayat)->filter()->each(fn ($path) => Gambar::hapus($path));
            throw $e;
        }

        // File foto yang dihapus atau diganti baru dibuang setelah data tersimpan.
        foreach ($fotoLama as $path) {
            Gambar::hapus($path);
        }

        return $kartu;
    }

    /** @return array{0: KartuPerawatan, 1: list<string>} kartu dan path foto lama yang dibuang */
    private function simpanKartu(JadwalPerawatan $jadwal, Aset $aset, User $vendor, string $namaTeknisi, string $uraian,
        array $material, array $baru, ?string $riwayatBaru, array $hapus): array
    {
        return DB::transaction(function () use ($jadwal, $aset, $vendor, $namaTeknisi, $uraian, $material, $baru, $riwayatBaru, $hapus) {
            $kartu = KartuPerawatan::where('jadwal_perawatan_id', $jadwal->id)->where('aset_id', $aset->id)->first();

            abort_if($kartu && ! $kartu->status->bolehUbahFoto(), 422,
                'Kartu untuk unit ini sudah dikirim.');

            $kartu ??= new KartuPerawatan([
                'nomor' => KartuPerawatan::nomorBerikutnya($jadwal->tahun),
                'jadwal_perawatan_id' => $jadwal->id,
                'aset_id' => $aset->id,
                'kegiatan' => 'Cleaning',
                'putaran' => 0,
            ]);

            $kartu->fill([
                'vendor_id' => $vendor->vendor_id,
                'nama_teknisi' => $namaTeknisi,
                'tanggal' => today(),
                'uraian_pekerjaan' => $uraian,
                'total_biaya' => array_sum(array_column($material, 'harga')),
                'status' => StatusKartu::Selesai,
                'catatan_kembali' => null,
                'diisi_oleh' => $vendor->id,
                'putaran' => $kartu->putaran + 1,
                'dikirim_at' => now(),
            ])->save();

            $kartu->material()->delete();
            foreach ($material as $m) {
                $kartu->material()->create($m);
            }

            // Foto: hapus yang dipilih, ganti kartu riwayat, tambah foto baru di akhir jenisnya.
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
                // Rapikan nomor urut menjadi 1, 2, 3, ...
                $kartu->foto()->where('jenis', $jenis)->get()->values()
                    ->each(fn (FotoKegiatan $f, int $i) => $f->urutan === $i + 1 || $f->update(['urutan' => $i + 1]));
            }

            return [$kartu, $fotoLama];
        });
    }

    /** @return array<int, int> gedung_id => jumlah AC aktif */
    public function jumlahAcPerGedung($gedungId): array
    {
        return Aset::query()
            ->where('kategori', KategoriAset::Ac)
            ->where('aktif', true)
            ->join('ruang', 'ruang.id', '=', 'aset.ruang_id')
            ->whereIn('ruang.gedung_id', $gedungId)
            ->selectRaw('ruang.gedung_id, count(*) as jumlah')
            ->groupBy('ruang.gedung_id')
            ->pluck('jumlah', 'gedung_id')
            ->all();
    }
}
