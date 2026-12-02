<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use App\Models\FotoKegiatan;
use App\Models\Gedung;
use App\Models\JadwalPerawatan;
use App\Models\KartuPerawatan;
use App\Models\KartuPerbaikan;
use App\Models\LaporanKerusakan;
use App\Support\Cetak;
use App\Support\Gambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Cetak formulir baku UPA.PP sebagai PDF (dibuka di tab baru, bisa langsung dicetak atau disimpan).
 * Tampilan formulir ada di resources/views/cetak/.
 */
class CetakController extends Controller
{
    /** Relasi yang dibutuhkan formulir kartu perawatan. */
    private const MUAT_PERAWATAN = ['aset.ruang.gedung.unit', 'vendor', 'jadwalPerawatan', 'material', 'foto'];

    /**
     * Halaman 1: Laporan Kerusakan + Kartu Laporan Hasil Perbaikan.
     * Halaman 2: lembar foto dokumentasi kegiatan perbaikan (bila vendor sudah mengirim foto).
     */
    public function laporan(Request $request, LaporanKerusakan $laporan): Response
    {
        abort_unless($laporan->bolehDilihatOleh($request->user()), 403, 'Anda tidak dapat melihat laporan ini.');

        $laporan->load(['aset.ruang.gedung.unit', 'unit', 'pelapor', 'penyetuju', 'vendor',
            'kartuPerbaikan.material', 'kartuPerbaikan.foto']);
        $kartu = $laporan->kartuPerbaikan;

        return Cetak::pdf('cetak.laporan', [
            'laporan' => $laporan,
            'kartu' => $kartu,
            'grupFoto' => self::grupFotoPerbaikan($kartu),
        ], $laporan->nomor);
    }

    /**
     * Foto versi cetak kartu perbaikan per kelompok (sebelum, sesudah), dengan nama kegiatannya sebagai label,
     * ditambah foto kartu riwayat (opsional) sebagai kelompok terakhir dengan 'riwayat' => true.
     *
     * @return list<array{label: string, foto: list<array{src: string, rasio: float}>, riwayat?: bool}>
     */
    public static function grupFotoPerbaikan(?KartuPerbaikan $kartu): array
    {
        $grup = [];
        foreach (array_keys(FotoKegiatan::PERBAIKAN) as $jenis) {
            $daftar = $kartu?->foto->where('jenis', $jenis)->values() ?? collect();
            if ($daftar->isNotEmpty()) {
                $grup[] = [
                    'label' => mb_strtoupper($kartu->namaKegiatan($jenis)),
                    'foto' => $daftar->map(function (FotoKegiatan $f) {
                        $cetak = Gambar::untukCetak($f->path);

                        return ['src' => Gambar::dataUri($cetak), 'rasio' => Gambar::rasio($cetak)];
                    })->all(),
                ];
            }
        }

        $riwayat = $kartu?->foto->firstWhere('jenis', FotoKegiatan::KARTU_RIWAYAT);
        if ($riwayat) {
            $cetak = Gambar::untukCetak($riwayat->path);
            $grup[] = ['label' => 'KARTU RIWAYAT', 'riwayat' => true,
                'foto' => [['src' => Gambar::dataUri($cetak), 'rasio' => Gambar::rasio($cetak)]]];
        }

        return $grup;
    }

    /** Satu Kartu Laporan Hasil Perawatan. */
    public function kartuPerawatan(Request $request, KartuPerawatan $kartu): Response
    {
        $kartu->load(self::MUAT_PERAWATAN);
        abort_unless($kartu->bolehDilihatOleh($request->user()), 403, 'Anda tidak dapat melihat kartu ini.');

        return $this->cetakPerawatan(collect([$kartu]), $kartu->nomor);
    }

    /**
     * Halaman memilih kelas (ruang) lalu unit AC yang kartunya akan dicetak, agar tidak mencetak
     * seluruh gedung sekaligus. ?ruang=<id> menampilkan unit AC di ruang tersebut.
     */
    public function pilihPerawatan(Request $request, JadwalPerawatan $jadwal, Gedung $gedung): View
    {
        $kartu = $this->kartuPerawatanGedung($jadwal, $gedung, ['aset.ruang', 'vendor']);
        $perRuang = $kartu->groupBy(fn (KartuPerawatan $k) => $k->aset->ruang_id);

        $ruangList = $perRuang
            ->map(fn (Collection $daftar) => ['ruang' => $daftar->first()->aset->ruang, 'jumlah' => $daftar->count()])
            ->sortBy(fn ($r) => $r['ruang']->nama, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $ruangId = (int) $request->query('ruang');

        return view('perawatan.pilih-cetak', [
            'jadwal' => $jadwal,
            'gedung' => $gedung,
            'ruangList' => $ruangList,
            'ruangDipilih' => $ruangList->firstWhere('ruang.id', $ruangId)['ruang'] ?? null,
            'kartu' => ($perRuang->get($ruangId) ?? collect())->sortBy(fn (KartuPerawatan $k) => $k->aset->kode_aset, SORT_NATURAL)->values(),
            'kembali' => route('perawatan.index', ['tahun' => $jadwal->tahun, 'bulan' => $jadwal->bulan]),
        ]);
    }

    /** Kartu perawatan unit AC yang dipilih (kartu[]=id) dari satu gedung dan satu periode, satu unit per halaman. */
    public function perawatanGedung(Request $request, JadwalPerawatan $jadwal, Gedung $gedung): Response|RedirectResponse
    {
        $id = collect((array) $request->query('kartu', []))
            ->filter(fn ($v) => ctype_digit((string) $v))->map(fn ($v) => (int) $v)->values()->all();

        $daftar = $id ? $this->kartuPerawatanGedung($jadwal, $gedung, self::MUAT_PERAWATAN, $id)
            ->sortBy(fn (KartuPerawatan $k) => [$k->aset->ruang->nama, $k->aset->kode_aset])
            ->values() : collect();

        if ($daftar->isEmpty()) {
            return redirect()->route('perawatan.pilih-cetak', [$jadwal, $gedung, 'ruang' => $request->query('ruang')])
                ->withErrors(['kartu' => 'Pilih minimal satu unit AC yang akan dicetak.']);
        }

        $ruang = $daftar->pluck('aset.ruang.nama')->unique();
        $judul = 'Perawatan '.$gedung->kode.($ruang->count() === 1 ? ' '.$ruang->first() : '').' '.$jadwal->nama;

        return $this->cetakPerawatan($daftar, $judul);
    }

    /** Batas kartu sekali cetak dari arsip Rekap (setiap kartu berfoto; PDF besar lambat dibuat). */
    public const MAKS_CETAK_ARSIP = 30;

    /** Arsip Rekap: kartu perawatan selesai yang dicentang (kartu[]=id), dari periode mana pun. */
    public function arsipPerawatan(Request $request): Response|RedirectResponse
    {
        $id = $this->idArsipDipilih($request);
        if ($id instanceof RedirectResponse) {
            return $id;
        }

        $daftar = KartuPerawatan::with(self::MUAT_PERAWATAN)
            ->whereIn('id', $id)->where('status', StatusKartu::Selesai)
            ->when($request->user()->peran === Peran::Vendor, fn ($q) => $q->where('vendor_id', $request->user()->vendor_id ?? 0))
            ->get()
            ->sortBy(fn (KartuPerawatan $k) => sprintf('%04d%02d %s %s', $k->jadwalPerawatan->tahun, $k->jadwalPerawatan->bulan,
                $k->aset->ruang->nama, $k->aset->kode_aset))
            ->values();

        return $daftar->isEmpty()
            ? back()->withErrors(['kartu' => 'Kartu yang dipilih tidak ditemukan.'])
            : $this->cetakPerawatan($daftar, 'Arsip Kartu Perawatan AC');
    }

    /** Arsip Rekap: laporan perbaikan selesai yang dicentang (kartu[]=id laporan), setiap laporan mulai di halaman baru. */
    public function arsipPerbaikan(Request $request): Response|RedirectResponse
    {
        $id = $this->idArsipDipilih($request);
        if ($id instanceof RedirectResponse) {
            return $id;
        }

        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $daftar = LaporanKerusakan::with(['aset.ruang.gedung.unit', 'unit', 'pelapor', 'penyetuju', 'vendor',
            'kartuPerbaikan.material', 'kartuPerbaikan.foto'])
            ->whereIn('id', $id)->where('status', StatusLaporan::Selesai)->whereHas('kartuPerbaikan')
            ->when($request->user()->peran === Peran::Vendor, fn ($q) => $q->where('vendor_id', $request->user()->vendor_id ?? 0))
            ->orderBy('selesai_at')->get()
            ->map(fn (LaporanKerusakan $l) => [
                'laporan' => $l,
                'kartu' => $l->kartuPerbaikan,
                'grupFoto' => self::grupFotoPerbaikan($l->kartuPerbaikan),
            ]);

        return $daftar->isEmpty()
            ? back()->withErrors(['kartu' => 'Kartu yang dipilih tidak ditemukan.'])
            : Cetak::pdf('cetak.laporan-kumpulan', ['daftar' => $daftar, 'judul' => 'Arsip Kartu Perbaikan'], 'Arsip Kartu Perbaikan');
    }

    /** @return list<int>|RedirectResponse id yang dicentang, atau kembali dengan pesan bila kosong/terlalu banyak */
    private function idArsipDipilih(Request $request): array|RedirectResponse
    {
        $id = collect((array) $request->query('kartu', []))
            ->filter(fn ($v) => ctype_digit((string) $v))->map(fn ($v) => (int) $v)->unique()->values()->all();

        return match (true) {
            $id === [] => back()->withErrors(['kartu' => 'Pilih minimal satu kartu yang akan dicetak.']),
            count($id) > self::MAKS_CETAK_ARSIP => back()->withErrors(['kartu' => 'Paling banyak '.self::MAKS_CETAK_ARSIP.' kartu sekali cetak.']),
            default => $id,
        };
    }

    /** Kartu perawatan satu gedung pada satu periode (opsional hanya id tertentu). */
    private function kartuPerawatanGedung(JadwalPerawatan $jadwal, Gedung $gedung, array $muat, ?array $id = null): Collection
    {
        return KartuPerawatan::with($muat)
            ->where('jadwal_perawatan_id', $jadwal->id)
            ->whereHas('aset.ruang', fn ($q) => $q->where('gedung_id', $gedung->id))
            ->when($id !== null, fn ($q) => $q->whereIn('id', $id))
            ->get();
    }

    private function cetakPerawatan(Collection $daftar, string $judul): Response
    {
        // Satu gedung bisa berisi puluhan unit berfoto: beri ruang memori dan waktu lebih.
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        // Foto versi cetak (diperkecil), diberi label CLEANING INDOOR / CLEANING OUTDOOR dan nomor dalam jenisnya.
        $siapCetak = function (FotoKegiatan $f, string $label = '', int $nomor = 1) {
            $cetak = Gambar::untukCetak($f->path);

            return ['src' => Gambar::dataUri($cetak), 'rasio' => Gambar::rasio($cetak), 'label' => $label, 'nomor' => $nomor];
        };
        $foto = $daftar->mapWithKeys(function (KartuPerawatan $k) use ($siapCetak) {
            $riwayat = $k->foto->firstWhere('jenis', FotoKegiatan::KARTU_RIWAYAT);
            $perJenis = collect(FotoKegiatan::CLEANING)->map(fn ($nama, $jenis) => $k->foto->where('jenis', $jenis)->values()
                ->map(fn ($f, $i) => $siapCetak($f, mb_strtoupper($nama), $i + 1))->all())->values()->all();

            return [$k->id => [
                'pekerjaan' => self::urutFotoCetak($perJenis, $riwayat ? 3 : 4),
                'riwayat' => $riwayat ? $siapCetak($riwayat, 'Kartu Riwayat') : null,
            ]];
        });

        return Cetak::pdf('cetak.kartu-perawatan', ['daftar' => $daftar, 'foto' => $foto, 'judul' => $judul], $judul);
    }

    /**
     * Urutan foto cetak: halaman kartu memuat $slot foto pertama, dibagi rata antara indoor dan outdoor
     * (mis. 2 indoor + 2 outdoor), sisanya ke halaman lampiran. Dalam setiap bagian foto tetap dikelompokkan per jenis.
     *
     * @param  list<list<array>>  $perJenis  [foto indoor, foto outdoor]
     */
    public static function urutFotoCetak(array $perJenis, int $slot): array
    {
        $ambil = array_fill(0, count($perJenis), 0);
        while (array_sum($ambil) < $slot) {
            $bisa = array_keys(array_filter($perJenis, fn ($daftar, $i) => $ambil[$i] < count($daftar), ARRAY_FILTER_USE_BOTH));
            if (! $bisa) {
                break;
            }
            // Jenis yang paling sedikit terambil didahulukan.
            usort($bisa, fn ($a, $b) => $ambil[$a] <=> $ambil[$b] ?: $a <=> $b);
            $ambil[$bisa[0]]++;
        }

        $halamanKartu = [];
        $lampiran = [];
        foreach ($perJenis as $i => $daftar) {
            array_push($halamanKartu, ...array_slice($daftar, 0, $ambil[$i]));
            array_push($lampiran, ...array_slice($daftar, $ambil[$i]));
        }

        return [...$halamanKartu, ...$lampiran];
    }
}
