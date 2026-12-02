<?php

namespace App\Http\Controllers;

use App\Enums\KategoriAset;
use App\Support\NamaRuang;
use App\Enums\Peran;
use App\Enums\StatusLaporan;
use App\Enums\TingkatKerusakan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\FotoKegiatan;
use App\Models\LaporanKerusakan;
use App\Models\Ruang;
use App\Services\LaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(private LaporanService $layanan)
    {
    }

    /** Daftar laporan: "Laporan Saya" untuk pelapor, "Semua Laporan" untuk peran lain. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = StatusLaporan::tryFrom((string) $request->query('status'));
        $cari = trim((string) $request->query('q'));

        $tingkat = TingkatKerusakan::tryFrom((string) $request->query('tingkat'));

        $dasar = LaporanKerusakan::query()
            ->terlihatOleh($user)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($cari !== '', fn ($q) => $q->where(function ($q) use ($cari) {
                $q->where('nomor', 'like', "%{$cari}%")
                    ->orWhere('jenis_kerusakan', 'like', "%{$cari}%")
                    ->orWhereHas('aset', fn ($a) => $a->where('kode_aset', 'like', "%{$cari}%")
                        ->orWhere('nama', 'like', "%{$cari}%")
                        ->orWhereHas('ruang', fn ($r) => $r->where(fn ($n) => NamaRuang::cari($n, $cari))
                            ->orWhereHas('gedung', fn ($g) => $g->where('nama', 'like', "%{$cari}%"))));
            }));

        // Jumlah per tingkat mengikuti pencarian dan status yang sedang dipilih.
        $jumlahTingkat = (clone $dasar)->reorder()->toBase()
            ->selectRaw('tingkat_kerusakan, count(*) as jumlah')->groupBy('tingkat_kerusakan')
            ->pluck('jumlah', 'tingkat_kerusakan')->all();

        $laporan = $dasar
            ->with(['aset.ruang.gedung', 'unit', 'pelapor'])
            ->when($tingkat, fn ($q) => $q->where('tingkat_kerusakan', $tingkat))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $judul = $user->peran === Peran::Pelapor ? 'Laporan Saya' : 'Semua Laporan';

        return view('laporan.index', compact('laporan', 'judul', 'status', 'cari', 'tingkat', 'jumlahTingkat'));
    }

    /**
     * Formulir Laporan Kerusakan (FM-Polnes-11-02-03/R3).
     * Langkah 1 memilih gedung, langkah 2 memilih alat di gedung tersebut lalu mengisi kerusakan.
     */
    public function create(Request $request): View
    {
        $gedungList = Gedung::orderBy('nama')->get(['id', 'kode', 'nama']);
        $gedung = $request->filled('gedung_id') ? Gedung::find($request->integer('gedung_id')) : null;
        $cari = trim((string) $request->query('q'));

        $asetPerRuang = collect();
        if ($gedung) {
            $asetPerRuang = Aset::query()
                ->with('ruang')
                ->where('aktif', true)
                ->whereHas('ruang', fn ($q) => $q->where('gedung_id', $gedung->id))
                ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q->where('kode_aset', 'like', "%{$cari}%")
                    ->orWhere('nama', 'like', "%{$cari}%")
                    ->orWhereHas('ruang', fn ($r) => NamaRuang::cari($r, $cari))))
                ->orderBy('kode_aset')
                ->get()
                ->groupBy(fn (Aset $a) => $a->ruang->nama.($a->ruang->lantai ? ' · '.$a->ruang->lantai : ''));
        }

        return view('laporan.create', compact('gedungList', 'gedung', 'cari', 'asetPerRuang'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gedung_id' => ['required', 'exists:gedung,id'],
            'pilihan_aset' => ['required'],
            'baru_nama' => ['exclude_unless:pilihan_aset,baru', 'required', 'string', 'max:150'],
            'baru_ruang' => ['exclude_unless:pilihan_aset,baru', 'required', 'string', 'max:100'],
            'baru_lantai' => ['exclude_unless:pilihan_aset,baru', 'nullable', 'string', 'max:20'],
            'tingkat_kerusakan' => ['required', Rule::enum(TingkatKerusakan::class)],
            'jenis_kerusakan' => ['required', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'max:4096'],
        ], [], [
            'pilihan_aset' => 'alat yang rusak',
            'baru_nama' => 'nama alat',
            'baru_ruang' => 'nama ruang',
            'tingkat_kerusakan' => 'tingkat kerusakan',
            'jenis_kerusakan' => 'jenis kerusakan',
            'foto' => 'foto',
        ]);

        $gedung = Gedung::findOrFail($data['gedung_id']);

        if ($data['pilihan_aset'] === 'baru') {
            // Alat yang belum terdaftar dicatat saat pertama kali dilaporkan.
            $kategori = KategoriAset::Ac;
            $ruang = Ruang::firstOrCreate([
                'gedung_id' => $gedung->id,
                'nama' => NamaRuang::angka(trim($data['baru_ruang'])),
                'lantai' => ($data['baru_lantai'] ?? null) ?: null,
            ]);
            $aset = Aset::create([
                'kode_aset' => Aset::kodeBerikutnya($kategori, $gedung),
                'kategori' => $kategori,
                'nama' => trim($data['baru_nama']),
                'ruang_id' => $ruang->id,
                'aktif' => true,
            ]);
        } else {
            $aset = Aset::whereKey($data['pilihan_aset'])
                ->whereHas('ruang', fn ($q) => $q->where('gedung_id', $gedung->id))
                ->first();

            if (! $aset) {
                return back()->withInput()->withErrors(['pilihan_aset' => 'Pilih alat dari daftar.']);
            }
        }

        $laporan = $this->layanan->buat(
            $request->user(),
            $aset,
            TingkatKerusakan::from($data['tingkat_kerusakan']),
            $data['jenis_kerusakan'],
            $request->file('foto'),
        );

        return redirect()->route('laporan.show', $laporan)
            ->with('pesan', "Laporan {$laporan->nomor} berhasil dikirim.");
    }

    public function show(Request $request, LaporanKerusakan $laporan): View
    {
        abort_unless($laporan->bolehDilihatOleh($request->user()), 403, 'Anda tidak dapat melihat laporan ini.');

        $laporan->load(['aset.ruang.gedung', 'unit', 'pelapor', 'penyetuju', 'vendor', 'riwayatStatus.user',
            'kartuPerbaikan.material', 'kartuPerbaikan.foto', 'kartuPerbaikan.pengisi']);
        $kartu = $laporan->kartuPerbaikan;

        return view('laporan.show', [
            'laporan' => $laporan,
            'waktu' => $laporan->waktuTahap(),
            'kartu' => $kartu,
        ]);
    }

    public function foto(Request $request, LaporanKerusakan $laporan): StreamedResponse
    {
        abort_unless($laporan->bolehDilihatOleh($request->user()) && $laporan->foto, 404);

        return Storage::response($laporan->foto);
    }

    /** Foto sebelum/sesudah perbaikan pada kartu hasil laporan ini. */
    public function fotoKartu(Request $request, LaporanKerusakan $laporan, FotoKegiatan $foto): StreamedResponse
    {
        abort_unless($foto->kartu_type === 'perbaikan' && (int) $foto->kartu_id === (int) $laporan->kartuPerbaikan?->id, 404);
        abort_unless($laporan->bolehDilihatOleh($request->user()), 403, 'Anda tidak dapat melihat foto ini.');

        return Storage::response($foto->path);
    }
}
