<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusLaporan;
use App\Models\KelompokRotasi;
use App\Models\LaporanKerusakan;
use App\Services\PerawatanService;
use App\Services\PerbaikanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Jumlah laporan per status, dibatasi sesuai peran.
        $laporan = LaporanKerusakan::query()
            ->when($user->peran === Peran::Pelapor, fn ($q) => $q->where('pelapor_id', $user->id))
            ->when($user->peran === Peran::Vendor, fn ($q) => $q->where('vendor_id', $user->vendor_id))
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $ringkasan = collect(StatusLaporan::cases())->map(fn (StatusLaporan $s) => [
            'status' => $s,
            'label' => $s->label(),
            'jumlah' => (int) ($laporan[$s->value] ?? 0),
        ]);

        // Perawatan AC bulan berjalan: semua gedung untuk petugas UPA, gedung sendiri untuk vendor.
        $perawatan = null;
        if ($user->punyaPeran(Peran::AdminUpa, Peran::Vendor) && KelompokRotasi::exists()) {
            $layanan = app(PerawatanService::class);
            $jadwal = $layanan->periodeBerjalan()->load('kelompokRotasi');
            $rincian = $layanan->rincianGedung($jadwal);
            if ($user->peran === Peran::Vendor) {
                $rincian = $rincian->filter(fn ($r) => $r['vendor']?->id === $user->vendor_id);
            }
            $perawatan = [
                'jadwal' => $jadwal,
                'gedung' => $rincian->count(),
                'jumlah_ac' => $rincian->sum('jumlah_ac'),
                'dikerjakan' => $rincian->sum('dikerjakan'),
                'selesai' => $rincian->sum('selesai'),
                'tautan' => $user->peran === Peran::Vendor ? route('perawatan.vendor') : route('perawatan.index'),
            ];
        }

        // Perbaikan AC milik vendor: pekerjaan yang ditugaskan, foto yang sudah dikirim, dan yang selesai.
        $perbaikan = null;
        if ($user->peran === Peran::Vendor) {
            $kerja = LaporanKerusakan::with('kartuPerbaikan')
                ->where('vendor_id', $user->vendor_id ?? 0)
                ->whereIn('status', [StatusLaporan::Dikerjakan, StatusLaporan::Selesai])
                ->get();
            $berjalan = $kerja->where('status', StatusLaporan::Dikerjakan);
            $perbaikan = [
                'jumlah' => $kerja->count(),
                'berjalan' => $berjalan->count(),
                'selesai' => $kerja->where('status', StatusLaporan::Selesai)->count(),
            ];
        }

        $menungguPersetujuan = $user->peran === Peran::Wadir
            ? LaporanKerusakan::where('status', StatusLaporan::Dilaporkan)->count()
            : null;

        // Kartu hasil perbaikan yang fotonya sudah dikirim vendor dan menunggu diisi Admin UPA.

        return view('beranda', compact('user', 'ringkasan', 'perawatan', 'perbaikan', 'menungguPersetujuan'));
    }
}
