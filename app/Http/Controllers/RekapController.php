<?php

namespace App\Http\Controllers;

use App\Models\JadwalPerawatan;
use App\Models\LaporanKerusakan;
use App\Services\RekapService;
use App\Support\Cetak;
use App\Support\RekapExcel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Rekap kegiatan dan biaya (Wakil Direktur dan Admin UPA): tampilan, cetak PDF untuk ditandatangani Ka. UPA.PP, dan unduh Excel. */
class RekapController extends Controller
{
    public function __construct(private RekapService $rekap)
    {
    }

    public function index(Request $request): View
    {
        [$tahun, $bulan] = $this->periode($request);

        return view('rekap.index', [
            'r' => $this->rekap->susun($tahun, $bulan),
            'pilihanTahun' => $this->pilihanTahun(),
        ]);
    }

    public function pdf(Request $request): Response
    {
        [$tahun, $bulan] = $this->periode($request);
        $r = $this->rekap->susun($tahun, $bulan);

        // Penanda tangan rekap (tanda tangan basah): nama Ka. UPA.PP dari config/upa.php.
        return Cetak::pdf('cetak.rekap', ['r' => $r, 'namaKaUpa' => config('upa.ka_upa')], 'Rekap '.$r['periode']);
    }

    public function excel(Request $request, RekapExcel $excel): BinaryFileResponse
    {
        [$tahun, $bulan] = $this->periode($request);

        $path = tempnam(sys_get_temp_dir(), 'rekap');
        $excel->simpan($path, $tahun, $bulan);

        return response()
            ->download($path, 'Rekap-'.Str::slug($this->rekap->namaPeriode($tahun, $bulan)).'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    /**
     * Periode dari alamat halaman: ?tahun=2026&bulan=11.
     * Tanpa ?bulan dipakai bulan ini; bulan=0 berarti setahun penuh.
     */
    private function periode(Request $request): array
    {
        $tahun = $request->integer('tahun') ?: (int) now()->format('Y');
        $bulan = $request->has('bulan') ? $request->integer('bulan') : (int) now()->format('n');

        return [$tahun, $bulan >= 1 && $bulan <= 12 ? $bulan : null];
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
