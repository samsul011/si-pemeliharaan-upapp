<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use App\Models\Gedung;
use App\Models\JadwalPerawatan;
use App\Models\KartuPerawatan;
use App\Models\LaporanKerusakan;
use App\Models\Ruang;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * (Vendor: menu Kartu Perawatan AC dan Kartu Perbaikan, hanya kartu miliknya.)
 * Rekap › Kartu Perawatan AC / Kartu Perbaikan: arsip semua kartu hasil yang sudah selesai,
 * disaring per tahun, bulan, gedung (diketik atau dipilih), lalu kelas (ruang), untuk dicetak ulang
 * dari bulan atau tahun lalu.
 * Cetak kartu terpilih: CetakController::arsipPerawatan() dan arsipPerbaikan().
 */
class ArsipKartuController extends Controller
{
    public const JENIS = ['perawatan' => 'Kartu Perawatan AC', 'perbaikan' => 'Kartu Perbaikan'];

    private const PER_HALAMAN = 50;

    public function index(Request $request, string $jenis): View
    {
        $tahun = $request->integer('tahun') ?: null;
        $bulan = in_array($request->integer('bulan'), range(1, 12), true) ? $request->integer('bulan') : null;

        // Pilihan gedung: semua gedung, beserta jumlah kartu selesai pada periode terpilih.
        $dasar = $this->dasar($jenis, $tahun, $bulan, $request->user());
        $jumlahPerGedung = (clone $dasar)->select('ruang.gedung_id', DB::raw('count(*) as jumlah'))
            ->groupBy('ruang.gedung_id')->pluck('jumlah', 'gedung_id');
        $gedungList = Gedung::orderBy('nama')->get(['id', 'kode', 'nama'])
            ->each(fn (Gedung $g) => $g->setAttribute('jumlah_kartu', (int) ($jumlahPerGedung[$g->id] ?? 0)));

        // Gedung diketik (?gedung=nama atau kode) atau dipilih dari daftar (?gedung_id=).
        $cariGedung = trim((string) $request->query('gedung', ''));
        $gedung = $gedungList->firstWhere('id', $request->integer('gedung_id')) ?? $this->cariGedung($gedungList, $cariGedung);

        // Pilihan kelas muncul setelah gedung dipilih: semua ruang di gedung itu beserta jumlah kartunya.
        $ruangList = collect();
        $ruang = null;
        if ($gedung) {
            $dasar->where('ruang.gedung_id', $gedung->id);
            $jumlahPerRuang = (clone $dasar)->select('aset.ruang_id', DB::raw('count(*) as jumlah'))
                ->groupBy('aset.ruang_id')->pluck('jumlah', 'ruang_id');
            $ruangList = Ruang::where('gedung_id', $gedung->id)->get()
                ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values()
                ->each(fn (Ruang $r) => $r->setAttribute('jumlah_kartu', (int) ($jumlahPerRuang[$r->id] ?? 0)));
            $ruang = $ruangList->firstWhere('id', $request->integer('ruang_id'));
            if ($ruang) {
                $dasar->where('aset.ruang_id', $ruang->id);
            }
        }

        $kartu = $jenis === 'perawatan'
            ? $dasar->select('kartu_perawatan.*')
                ->with(['aset.ruang.gedung', 'vendor', 'jadwalPerawatan'])
                ->orderByDesc('jadwal_perawatan.tahun')->orderByDesc('jadwal_perawatan.bulan')
                ->orderBy('ruang.nama')->orderBy('aset.kode_aset')
                ->paginate(self::PER_HALAMAN)->withQueryString()
            : $dasar->select('laporan_kerusakan.*')
                ->with(['aset.ruang.gedung', 'vendor', 'kartuPerbaikan'])
                ->orderByDesc('laporan_kerusakan.selesai_at')
                ->paginate(self::PER_HALAMAN)->withQueryString();

        return view('rekap.arsip', [
            'jenis' => $jenis,
            'judul' => self::JENIS[$jenis],
            'kartu' => $kartu,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'gedungList' => $gedungList,
            'gedung' => $gedung,
            'gedungTakDitemukan' => $cariGedung !== '' && ! $gedung ? $cariGedung : null,
            'ruangList' => $ruangList,
            'ruang' => $ruang,
            'pilihanTahun' => $this->pilihanTahun(),
            'maksCetak' => CetakController::MAKS_CETAK_ARSIP,
        ]);
    }

    /**
     * Gedung dari teks yang diketik, urutan kecocokan: nama/kode sama persis, kata yang sama
     * (mis. "TI" → "Gedung TI (Lama)"), kata yang diawali teks itu, lalu nama yang memuat teks itu.
     */
    private function cariGedung(Collection $gedungList, string $cari): ?Gedung
    {
        $kecil = mb_strtolower($cari);
        if ($kecil === '') {
            return null;
        }

        $skor = function (Gedung $g) use ($kecil): ?int {
            $nama = mb_strtolower($g->nama);
            $kata = preg_split('/[^\p{L}\p{N}]+/u', $nama, -1, PREG_SPLIT_NO_EMPTY);

            return match (true) {
                $nama === $kecil || mb_strtolower((string) $g->kode) === $kecil => 0,
                in_array($kecil, $kata, true) => 1,
                collect($kata)->contains(fn ($k) => str_starts_with($k, $kecil)) => 2,
                str_contains($nama, $kecil) => 3,
                default => null,
            };
        };

        return $gedungList
            ->map(fn (Gedung $g) => ['gedung' => $g, 'skor' => $skor($g)])
            ->whereNotNull('skor')
            ->sortBy('skor')
            ->first()['gedung'] ?? null;
    }

    /** Kartu selesai beserta join aset dan ruang (untuk saring gedung/kelas), disaring periode. */
    private function dasar(string $jenis, ?int $tahun, ?int $bulan, User $user): Builder
    {
        if ($jenis === 'perawatan') {
            return KartuPerawatan::query()
                ->join('aset', 'aset.id', '=', 'kartu_perawatan.aset_id')
                ->join('ruang', 'ruang.id', '=', 'aset.ruang_id')
                ->join('jadwal_perawatan', 'jadwal_perawatan.id', '=', 'kartu_perawatan.jadwal_perawatan_id')
                ->where('kartu_perawatan.status', StatusKartu::Selesai->value)
                ->when($user->peran === Peran::Vendor, fn ($q) => $q->where('kartu_perawatan.vendor_id', $user->vendor_id ?? 0))
                ->when($tahun, fn ($q) => $q->where('jadwal_perawatan.tahun', $tahun))
                ->when($bulan, fn ($q) => $q->where('jadwal_perawatan.bulan', $bulan));
        }

        // Perbaikan: dikelompokkan menurut tanggal selesai (saat vendor mengirim kartu).
        return LaporanKerusakan::query()
            ->join('kartu_perbaikan', 'kartu_perbaikan.laporan_kerusakan_id', '=', 'laporan_kerusakan.id')
            ->join('aset', 'aset.id', '=', 'laporan_kerusakan.aset_id')
            ->join('ruang', 'ruang.id', '=', 'aset.ruang_id')
            ->where('laporan_kerusakan.status', StatusLaporan::Selesai->value)
            ->when($user->peran === Peran::Vendor, fn ($q) => $q->where('laporan_kerusakan.vendor_id', $user->vendor_id ?? 0))
            ->when($tahun, fn ($q) => $q->whereYear('laporan_kerusakan.selesai_at', $tahun))
            ->when($bulan, fn ($q) => $q->whereMonth('laporan_kerusakan.selesai_at', $bulan));
    }

    /** Tahun yang dapat dipilih: dari data tertua sampai tahun ini. */
    private function pilihanTahun(): array
    {
        $sekarang = (int) now()->format('Y');
        $tertua = min(
            $sekarang,
            (int) (JadwalPerawatan::min('tahun') ?? $sekarang),
            (int) substr((string) (LaporanKerusakan::min('tanggal') ?? $sekarang), 0, 4),
        );

        return range($sekarang, $tertua);
    }
}
