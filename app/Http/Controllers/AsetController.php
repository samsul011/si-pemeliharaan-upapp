<?php

namespace App\Http\Controllers;

use App\Enums\KategoriAset;
use App\Support\NamaRuang;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\Ruang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AsetController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = KategoriAset::tryFrom((string) $request->query('kategori'));
        $gedungId = $request->integer('gedung_id') ?: null;
        $cari = trim((string) $request->query('q'));

        $aset = Aset::query()
            ->with('ruang.gedung')
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->when($gedungId, fn ($q) => $q->whereHas('ruang', fn ($r) => $r->where('gedung_id', $gedungId)))
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q->where('kode_aset', 'like', "%{$cari}%")
                ->orWhere('nama', 'like', "%{$cari}%")
                ->orWhere('merek', 'like', "%{$cari}%")
                ->orWhere('no_inventaris', 'like', "%{$cari}%")
                ->orWhereHas('ruang', fn ($r) => NamaRuang::cari($r, $cari))))
            ->orderBy('kode_aset')
            ->paginate(25)
            ->withQueryString();

        $gedungList = Gedung::orderBy('nama')->get(['id', 'nama']);

        return view('aset.index', compact('aset', 'gedungList', 'kategori', 'gedungId', 'cari'));
    }

    public function show(Aset $aset): View
    {
        $aset->load('ruang.gedung.kelompokRotasi');
        $riwayat = $aset->riwayat();

        return view('aset.show', [
            'aset' => $aset,
            'riwayat' => $riwayat,
            'jumlahPerbaikan' => $riwayat->where('jenis', 'Perbaikan')->count(),
            'jumlahPerawatan' => $riwayat->where('jenis', 'Perawatan')->count(),
            // Biaya dihitung dari kegiatan yang sudah selesai saja.
            'totalBiaya' => $riwayat->where('selesai', true)->sum('biaya'),
        ]);
    }

    public function create(): View
    {
        return view('aset.form', ['aset' => new Aset(['aktif' => true]), 'gedungList' => Gedung::orderBy('nama')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $gedung = Gedung::findOrFail($data['gedung_id']);
        // Isian kategori dihapus dari formulir: alat baru selalu tercatat sebagai AC.
        $kategori = KategoriAset::Ac;

        $aset = Aset::create([
            ...$this->isian($data, $gedung),
            'kode_aset' => Aset::kodeBerikutnya($kategori, $gedung),
            'kategori' => $kategori,
        ]);

        return redirect()->route('aset.show', $aset)->with('pesan', "Aset {$aset->kode_aset} ditambahkan.");
    }

    public function edit(Aset $aset): View
    {
        $aset->load('ruang');

        return view('aset.form', ['aset' => $aset, 'gedungList' => Gedung::orderBy('nama')->get()]);
    }

    public function update(Request $request, Aset $aset): RedirectResponse
    {
        $data = $this->validasi($request, $aset);
        $gedung = Gedung::findOrFail($data['gedung_id']);

        // Kode aset dan kategori tidak berubah agar riwayat unit tetap tertelusuri.
        $aset->update($this->isian($data, $gedung));

        return redirect()->route('aset.show', $aset)->with('pesan', "Aset {$aset->kode_aset} diperbarui.");
    }

    private function validasi(Request $request, ?Aset $aset = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'gedung_id' => ['required', 'exists:gedung,id'],
            'ruang' => ['required', 'string', 'max:100'],
            'lantai' => ['nullable', 'string', 'max:20'],
            'jenis' => ['nullable', 'string', 'max:30'],
            'kapasitas' => ['nullable', 'string', 'max:20'],
            'merek' => ['nullable', 'string', 'max:50'],
            'no_inventaris' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['boolean'],
        ], [], ['gedung_id' => 'gedung', 'no_inventaris' => 'nomor inventaris']);
    }

    private function isian(array $data, Gedung $gedung): array
    {
        $ruang = Ruang::firstOrCreate([
            'gedung_id' => $gedung->id,
            'nama' => NamaRuang::angka(trim($data['ruang'])),
            'lantai' => ($data['lantai'] ?? null) ?: null,
        ]);

        return [
            'nama' => $data['nama'],
            'ruang_id' => $ruang->id,
            'jenis' => $data['jenis'] ?? null,
            'kapasitas' => $data['kapasitas'] ?? null,
            'merek' => $data['merek'] ?? null,
            'no_inventaris' => $data['no_inventaris'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'aktif' => (bool) ($data['aktif'] ?? false),
        ];
    }
}
