<?php

namespace App\Http\Controllers;

use App\Models\FotoKegiatan;
use App\Models\Gedung;
use App\Models\JadwalPerawatan;
use App\Models\KartuPerawatan;
use App\Models\KelompokRotasi;
use App\Models\UsulanKelompok;
use App\Services\PerawatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman perawatan AC untuk petugas UPA: jadwal, pembagian vendor, realisasi, dan usulan beban. */
class PerawatanController extends Controller
{
    public function __construct(private PerawatanService $perawatan)
    {
    }

    public function index(Request $request): View
    {
        $tahun = $request->integer('tahun') ?: (int) now()->format('Y');
        $bulan = min(12, max(1, $request->integer('bulan') ?: (int) now()->format('n')));

        $jadwal = $this->perawatan->periode($tahun, $bulan)->load('kelompokRotasi');
        $rincian = $this->perawatan->rincianGedung($jadwal);

        return view('perawatan.index', [
            'jadwal' => $jadwal,
            'rincian' => $rincian,
            'perVendor' => $this->perawatan->rincianVendor($rincian),
            'vendorList' => $this->perawatan->vendorUntuk($jadwal),
            'tahun' => $tahun,
            'bulan' => $bulan,
        ]);
    }

    public function pembagian(Request $request, JadwalPerawatan $jadwal): RedirectResponse
    {
        $data = $request->validate([
            'vendor' => ['array'],
            'vendor.*' => ['nullable', \Illuminate\Validation\Rule::in($this->perawatan->vendorUntuk($jadwal)->pluck('id'))],
        ], ['vendor.*.in' => 'Vendor yang dipilih tidak memiliki kontrak pada '.$jadwal->nama.'.']);

        $this->perawatan->simpanPembagian($jadwal, $data['vendor'] ?? []);

        return $this->kembali($jadwal, 'Pembagian vendor disimpan.');
    }

    public function bagiOtomatis(JadwalPerawatan $jadwal): RedirectResponse
    {
        $this->perawatan->bagiOtomatis($jadwal);

        return $this->kembali($jadwal, 'Gedung dibagi rata otomatis. Periksa lalu ubah bila perlu.');
    }

    /** Usulan pembagian beban jadwal dari skema SM keseimbangan beban perawatan AC. */
    public function usulan(): View
    {
        $gedung = Gedung::with(['kelompokRotasi', 'usulanKelompok.kelompokRotasi'])->orderBy('nama')->get();
        $jumlahAc = $this->perawatan->jumlahAcPerGedung($gedung->pluck('id'));
        $kelompok = KelompokRotasi::orderBy('nomor')->get();

        $total = $kelompok->mapWithKeys(fn ($k) => [$k->id => [
            'kelompok' => $k,
            'sekarang' => $gedung->where('kelompok_rotasi_id', $k->id)->sum(fn ($g) => $jumlahAc[$g->id] ?? 0),
            'usulan' => $gedung->filter(fn ($g) => $g->usulanKelompok?->kelompok_rotasi_id === $k->id)->sum(fn ($g) => $jumlahAc[$g->id] ?? 0),
        ]]);

        return view('perawatan.usulan', [
            'gedung' => $gedung->sortBy(fn ($g) => [$g->kelompok_rotasi_id, $g->nama])->values(),
            'jumlahAc' => $jumlahAc,
            'kelompok' => $kelompok,
            'total' => $total,
            'adaUsulan' => UsulanKelompok::exists(),
            'sumber' => UsulanKelompok::value('sumber'),
        ]);
    }

    public function simpanUsulan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'usulan' => ['array'],
            'usulan.*' => ['nullable', 'exists:kelompok_rotasi,id'],
            'sumber' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['usulan'] ?? [] as $gedungId => $kelompokId) {
                if ($kelompokId) {
                    UsulanKelompok::updateOrCreate(['gedung_id' => $gedungId], [
                        'kelompok_rotasi_id' => $kelompokId,
                        'sumber' => $data['sumber'] ?? null,
                    ]);
                } else {
                    UsulanKelompok::where('gedung_id', $gedungId)->delete();
                }
            }
        });

        return redirect()->route('perawatan.usulan')->with('pesan', 'Usulan pembagian beban disimpan.');
    }

    public function kartu(Request $request, KartuPerawatan $kartu): View
    {
        $user = $request->user();
        $kartu->load(['aset.ruang.gedung.unit', 'vendor', 'jadwalPerawatan', 'material', 'foto', 'pengisi']);

        abort_unless($kartu->bolehDilihatOleh($user), 403, 'Anda tidak dapat melihat kartu ini.');

        return view('perawatan.kartu', [
            'kartu' => $kartu,
        ]);
    }

    /** Menampilkan satu foto dokumentasi kartu (hanya untuk yang boleh melihat kartunya). */
    public function foto(Request $request, KartuPerawatan $kartu, FotoKegiatan $foto): StreamedResponse
    {
        abort_unless($foto->kartu_type === 'perawatan' && (int) $foto->kartu_id === (int) $kartu->id, 404);
        abort_unless($kartu->bolehDilihatOleh($request->user()), 403, 'Anda tidak dapat melihat foto ini.');

        return Storage::response($foto->path);
    }

    private function kembali(JadwalPerawatan $jadwal, string $pesan): RedirectResponse
    {
        return redirect()->route('perawatan.index', ['tahun' => $jadwal->tahun, 'bulan' => $jadwal->bulan])->with('pesan', $pesan);
    }
}
