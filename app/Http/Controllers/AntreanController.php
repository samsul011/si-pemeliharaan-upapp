<?php

namespace App\Http\Controllers;

use App\Enums\JenisLayananVendor;
use App\Enums\StatusLaporan;
use App\Models\LaporanKerusakan;
use App\Models\Vendor;
use App\Services\AntreanService;
use App\Services\PerbaikanService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Antrean perbaikan dan penugasan vendor oleh Admin UPA. */
class AntreanController extends Controller
{
    public function index(AntreanService $antrean): View
    {
        $berjalan = LaporanKerusakan::with(['aset.ruang.gedung', 'vendor', 'kartuPerbaikan.foto'])
            ->whereIn('status', [StatusLaporan::Dikerjakan])
            ->orderBy('jadwal_mulai')
            ->get();

        return view('antrean.index', [
            'antrean' => $antrean->susun(),
            'vendorList' => $this->vendorPerbaikan()->get(),
            'sedangDikerjakan' => $berjalan,
        ]);
    }

    public function tugaskan(Request $request, LaporanKerusakan $laporan, PerbaikanService $perbaikan): RedirectResponse
    {
        if ($laporan->status !== StatusLaporan::Disetujui) {
            return back()->with('pesan', "Laporan {$laporan->nomor} sudah ditugaskan sebelumnya.");
        }

        // Satu kantong galat per laporan, agar pesan tampil di bawah formulir laporan yang dikirim.
        $data = $request->validateWithBag('tugaskan'.$laporan->id, [
            'vendor_id' => ['required', Rule::exists('vendor', 'id')->where('aktif', true)
                ->whereIn('jenis_layanan', [JenisLayananVendor::Perbaikan->value, JenisLayananVendor::Keduanya->value])],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            // Jam tidak diisi Admin UPA: memakai jam usulan antrean, atau awal jam kerja.
            'jam' => ['nullable', 'date_format:H:i'],
        ], [], ['vendor_id' => 'vendor', 'jam' => 'jam mulai']);

        $vendor = Vendor::findOrFail($data['vendor_id']);
        $mulai = CarbonImmutable::parse($data['tanggal'].' '.($data['jam'] ?? config('upa.jam_kerja_mulai')));

        // Tanggal pengerjaan harus masih dalam masa kontrak vendor.
        if ($alasan = $vendor->alasanTidakBerlaku($mulai)) {
            throw ValidationException::withMessages(['vendor_id' => $alasan])->errorBag('tugaskan'.$laporan->id);
        }

        $perbaikan->tugaskan($laporan, $vendor, $mulai, $request->user());

        return redirect()->route('antrean.index')
            ->with('pesan', "Laporan {$laporan->nomor} ditugaskan ke {$vendor->nama}.");
    }

    /** Vendor yang dapat menerima pekerjaan perbaikan: aktif dan kontraknya berlaku hari ini. */
    private function vendorPerbaikan()
    {
        return Vendor::berkontrak()
            ->whereIn('jenis_layanan', [JenisLayananVendor::Perbaikan, JenisLayananVendor::Keduanya])
            ->orderBy('nama');
    }
}
