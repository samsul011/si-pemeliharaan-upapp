<?php

namespace App\Http\Controllers;

use App\Enums\StatusLaporan;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Akun jurusan/unit: melihat gedung miliknya beserta progres perbaikan setiap unit.
 * Gedung yang tampil = gedung milik jurusan (Data › Gedung) + gedung tempat jurusan pernah melapor.
 */
class GedungJurusanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $laporan = LaporanKerusakan::milikJurusan($user)
            ->with(['aset.ruang', 'vendor', 'kartuPerbaikan'])
            ->latest('id')
            ->get();
        $perGedung = $laporan->groupBy(fn (LaporanKerusakan $l) => $l->aset->ruang->gedung_id);

        $gedungList = Gedung::query()
            ->where(fn ($q) => $q->where('unit_id', $user->unit_id ?? 0)->orWhereIn('id', $perGedung->keys()))
            ->withCount('aset')
            ->orderBy('nama')
            ->get()
            ->each(function (Gedung $g) use ($perGedung) {
                $daftar = $perGedung->get($g->id) ?? collect();
                $g->setAttribute('jumlah_berjalan', $daftar->where('status', '!=', StatusLaporan::Selesai)->count());
                $g->setAttribute('jumlah_selesai', $daftar->where('status', StatusLaporan::Selesai)->count());
            });

        $gedung = $gedungList->firstWhere('id', (int) $request->query('gedung_id')) ?? $gedungList->first();
        $laporanGedung = $gedung ? ($perGedung->get($gedung->id) ?? collect()) : collect();
        $berjalan = $laporanGedung->where('status', '!=', StatusLaporan::Selesai)->sortBy('id')->values();

        return view('gedung-jurusan.index', [
            'gedungList' => $gedungList,
            'gedung' => $gedung,
            'berjalan' => $berjalan,
            'selesai' => $laporanGedung->where('status', StatusLaporan::Selesai)->sortByDesc('selesai_at')->take(10)->values(),
            'unitPerRuang' => $gedung ? $this->unitPerRuang($gedung) : collect(),
            // Laporan berjalan per unit (yang terbaru bila lebih dari satu).
            'aktifPerAset' => $berjalan->sortByDesc('id')->unique('aset_id')->keyBy('aset_id'),
        ]);
    }

    /** Unit (AC dan alat lain) di gedung, dikelompokkan per ruang. */
    private function unitPerRuang(Gedung $gedung): Collection
    {
        return Aset::with('ruang')
            ->whereHas('ruang', fn ($q) => $q->where('gedung_id', $gedung->id))
            ->where('aktif', true)
            ->get()
            ->sortBy([fn ($a, $b) => strnatcasecmp($a->ruang->nama, $b->ruang->nama), fn ($a, $b) => strnatcasecmp($a->kode_aset, $b->kode_aset)])
            ->groupBy(fn (Aset $a) => $a->ruang->nama.($a->ruang->lantai ? ' · '.$a->ruang->lantai : ''));
    }
}
