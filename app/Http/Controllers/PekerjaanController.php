<?php

namespace App\Http\Controllers;

use App\Enums\StatusKartu;
use App\Enums\StatusLaporan;
use App\Models\FotoKegiatan;
use App\Models\LaporanKerusakan;
use App\Services\PerbaikanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Halaman vendor: daftar pekerjaan perbaikan dan pengisian Kartu Laporan Hasil Perbaikan
 * (foto sebelum/sesudah, uraian, tanggal, material, dan biaya). Setelah dikirim, pekerjaan Selesai dan masuk Rekap.
 */
class PekerjaanController extends Controller
{
    public function index(Request $request): View
    {
        $semua = LaporanKerusakan::with(['aset.ruang.gedung', 'pelapor', 'unit', 'kartuPerbaikan.foto'])
            ->where('vendor_id', $request->user()->vendor_id ?? 0)
            ->orderBy('jadwal_mulai')
            ->get();

        return view('pekerjaan.index', [
            'dikerjakan' => $semua->where('status', StatusLaporan::Dikerjakan),
            'selesai' => $semua->where('status', StatusLaporan::Selesai)->sortByDesc('selesai_at')->take(20),
        ]);
    }

    public function edit(Request $request, LaporanKerusakan $laporan): View
    {
        $this->pastikanBolehFoto($request, $laporan);
        $laporan->load(['aset.ruang.gedung', 'unit', 'kartuPerbaikan.foto']);
        $kartu = $laporan->kartuPerbaikan;

        return view('pekerjaan.kartu', [
            'laporan' => $laporan,
            'kartu' => $kartu,
            'catatanKembali' => $kartu?->status === StatusKartu::Dikembalikan ? $kartu->catatan_kembali : null,
        ]);
    }

    /** Vendor mengirim kartu: foto sebelum dan sesudah (minimal 1 masing-masing), nama teknisi, uraian, tanggal, dan material. */
    public function store(Request $request, LaporanKerusakan $laporan, PerbaikanService $perbaikan): RedirectResponse
    {
        $this->pastikanBolehFoto($request, $laporan);

        $fotoAda = $laporan->kartuPerbaikan?->foto ?? collect();
        $aturanFoto = ['image', 'max:10240'];
        $maks = FotoKegiatan::MAKS_PERBAIKAN;

        $data = $request->validate([
            'nama_teknisi' => ['required', 'string', 'max:100'],
            'uraian_pekerjaan' => ['required', 'string', 'max:3000'],
            'tanggal_pengerjaan' => ['required', 'date', 'before_or_equal:today'],
            'material' => ['array'],
            'material.*.nama' => ['nullable', 'string', 'max:150'],
            'material.*.kode' => ['nullable', 'string', 'max:50'],
            'material.*.harga' => ['nullable', 'integer', 'min:0'],
            'kegiatan_sebelum' => ['nullable', 'string', 'max:60'],
            'kegiatan_sesudah' => ['nullable', 'string', 'max:60'],
            'sebelum' => ['nullable', 'array', 'max:'.$maks],
            'sebelum.*' => $aturanFoto,
            'sesudah' => ['nullable', 'array', 'max:'.$maks],
            'sesudah.*' => $aturanFoto,
            'kartu_riwayat' => ['nullable', ...$aturanFoto],
            'hapus_foto' => ['nullable', 'array'],
            'hapus_foto.*' => ['integer'],
        ], [], [
            'kartu_riwayat' => 'foto kartu riwayat',
            'nama_teknisi' => 'nama teknisi',
            'uraian_pekerjaan' => 'uraian pekerjaan', 'tanggal_pengerjaan' => 'tanggal pengerjaan',
            'material.*.harga' => 'harga material',
            'kegiatan_sebelum' => 'nama kegiatan sebelum', 'kegiatan_sesudah' => 'nama kegiatan sesudah',
            'sebelum' => 'foto sebelum perbaikan', 'sebelum.*' => 'foto sebelum perbaikan',
            'sesudah' => 'foto sesudah perbaikan', 'sesudah.*' => 'foto sesudah perbaikan',
        ]);

        // Jumlah foto per jenis setelah dikirim = foto lama yang tidak dihapus + foto baru: minimal 1, maksimal 5.
        $hapus = collect($data['hapus_foto'] ?? [])->map(fn ($id) => (int) $id)->intersect($fotoAda->pluck('id'))->values()->all();
        $galat = [];
        foreach (FotoKegiatan::PERBAIKAN as $jenis => $nama) {
            $nama = mb_strtolower($nama);
            $jumlah = $fotoAda->where('jenis', $jenis)->whereNotIn('id', $hapus)->count() + count($request->file($jenis, []));
            if ($jumlah < 1) {
                $galat[$jenis] = "Ambil minimal satu foto {$nama}.";
            } elseif ($jumlah > $maks) {
                $galat[$jenis] = "Foto {$nama} paling banyak {$maks} foto.";
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        // Baris material yang namanya kosong diabaikan.
        $material = collect($data['material'] ?? [])
            ->filter(fn ($m) => trim((string) ($m['nama'] ?? '')) !== '')
            ->map(fn ($m) => ['nama' => trim($m['nama']), 'kode' => $m['kode'] ?? null, 'harga' => (int) ($m['harga'] ?? 0)])
            ->values()->all();

        $perbaikan->kirimKartu($laporan, $request->user(), $data['nama_teknisi'], [
            'uraian_pekerjaan' => $data['uraian_pekerjaan'],
            'tanggal_pengerjaan' => $data['tanggal_pengerjaan'],
            'kegiatan_sebelum' => $data['kegiatan_sebelum'] ?? null,
            'kegiatan_sesudah' => $data['kegiatan_sesudah'] ?? null,
        ], $material, [
            FotoKegiatan::SEBELUM => $request->file(FotoKegiatan::SEBELUM, []),
            FotoKegiatan::SESUDAH => $request->file(FotoKegiatan::SESUDAH, []),
            'kartu_riwayat' => $request->file('kartu_riwayat'),
            'hapus' => $hapus,
        ]);

        return redirect()->route('pekerjaan.index')
            ->with('pesan', "Kartu hasil perbaikan {$laporan->nomor} terkirim; pekerjaan selesai dan masuk Rekap.");
    }

    /** Pekerjaan milik vendor ini, masih Dikerjakan, dan kartunya belum dikirim. */
    private function pastikanBolehFoto(Request $request, LaporanKerusakan $laporan): void
    {
        abort_unless($request->user()->vendor_id && $laporan->vendor_id === $request->user()->vendor_id, 403,
            'Pekerjaan ini tidak ditugaskan ke vendor Anda.');
        abort_unless($laporan->status === StatusLaporan::Dikerjakan, 403,
            'Kartu hanya dapat dikirim saat pekerjaan berstatus Dikerjakan.');
        abort_if($laporan->kartuPerbaikan && ! $laporan->kartuPerbaikan->status->bolehUbahFoto(), 403,
            'Kartu pekerjaan ini sudah dikirim.');
    }
}
