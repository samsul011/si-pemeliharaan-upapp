<?php

namespace App\Http\Controllers;

use App\Enums\StatusLaporan;
use App\Models\LaporanKerusakan;
use App\Services\LaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengesahan laporan kerusakan oleh Wakil Direktur. */
class PersetujuanController extends Controller
{
    public function index(): View
    {
        $laporan = LaporanKerusakan::query()
            ->with(['aset.ruang.gedung', 'unit', 'pelapor'])
            ->where('status', StatusLaporan::Dilaporkan)
            ->oldest()
            ->get();

        return view('laporan.persetujuan', compact('laporan'));
    }

    public function store(Request $request, LaporanKerusakan $laporan, LaporanService $layanan): RedirectResponse
    {
        if ($laporan->status !== StatusLaporan::Dilaporkan) {
            return back()->with('pesan', "Laporan {$laporan->nomor} sudah disetujui sebelumnya.");
        }

        $layanan->setujui($laporan, $request->user());

        return back()->with('pesan', "Laporan {$laporan->nomor} disetujui dan masuk antrean UPA.");
    }
}
