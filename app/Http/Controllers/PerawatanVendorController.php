<?php

namespace App\Http\Controllers;

use App\Enums\KategoriAset;
use App\Enums\StatusKartu;
use App\Models\Aset;
use App\Models\FotoKegiatan;
use App\Models\Gedung;
use App\Models\KartuPerawatan;
use App\Services\PerawatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Halaman vendor: gedung yang dirawat bulan ini dan pengisian kartu (foto Cleaning Indoor/Outdoor, uraian, material) per unit AC. */
class PerawatanVendorController extends Controller
{
    public function __construct(private PerawatanService $perawatan)
    {
    }

    public function index(Request $request): View
    {
        $jadwal = $this->perawatan->periodeBerjalan()->load('kelompokRotasi');
        $vendorId = (int) $request->user()->vendor_id;
        $gedungList = $this->perawatan->gedungVendor($jadwal, $vendorId);
        $gedung = $gedungList->firstWhere('id', $request->integer('gedung_id'));

        // Status kartu setiap unit AC di gedung yang dipilih.
        $unitPerRuang = collect();
        $kartu = collect();
        if ($gedung) {
            $unit = Aset::with('ruang')
                ->where('kategori', KategoriAset::Ac)->where('aktif', true)
                ->whereHas('ruang', fn ($q) => $q->where('gedung_id', $gedung->id))
                ->orderBy('kode_aset')->get();
            $kartu = KartuPerawatan::where('jadwal_perawatan_id', $jadwal->id)->whereIn('aset_id', $unit->pluck('id'))->get()->keyBy('aset_id');
            $unitPerRuang = $unit->groupBy(fn ($a) => $a->ruang->nama.($a->ruang->lantai ? ' · '.$a->ruang->lantai : ''));
        }

        $rincian = $this->perawatan->rincianGedung($jadwal)->keyBy(fn ($r) => $r['gedung']->id);

        return view('perawatan.vendor', compact('jadwal', 'gedungList', 'gedung', 'unitPerRuang', 'kartu', 'rincian'));
    }

    public function edit(Request $request, Aset $aset): View
    {
        $jadwal = $this->perawatan->periodeBerjalan();
        abort_unless($this->perawatan->asetMilikVendor($jadwal, $aset->load('ruang.gedung'), (int) $request->user()->vendor_id), 403,
            'Unit ini tidak termasuk gedung yang dibagikan ke vendor Anda bulan ini.');

        $kartu = KartuPerawatan::with('foto')->where('jadwal_perawatan_id', $jadwal->id)->where('aset_id', $aset->id)->first();
        abort_if($kartu && ! $kartu->status->bolehUbahFoto(), 403, 'Kartu unit ini sudah dikirim.');

        // Nama teknisi terakhir vendor pada periode ini dipakai sebagai isian awal agar lebih cepat.
        $terakhir = KartuPerawatan::where('jadwal_perawatan_id', $jadwal->id)
            ->where('vendor_id', $request->user()->vendor_id)->latest('updated_at')->first();

        return view('perawatan.form-kartu', [
            'jadwal' => $jadwal,
            'aset' => $aset,
            'kartu' => $kartu,
            'catatanKembali' => $kartu?->status === StatusKartu::Dikembalikan ? $kartu->catatan_kembali : null,
            'uraianTerakhir' => $terakhir?->uraian_pekerjaan,
            'terakhir' => $terakhir,
        ]);
    }

    /** Vendor mengirim foto Cleaning Indoor dan Outdoor (masing-masing 1 foto) dan nama teknisinya. */
    public function store(Request $request, Aset $aset): RedirectResponse
    {
        $jadwal = $this->perawatan->periodeBerjalan();
        $aset->load('ruang.gedung');

        // Foto lama milik kartu ini (ada bila foto diubah atau dikirim ulang setelah dikembalikan).
        $fotoAda = KartuPerawatan::with('foto')->where('jadwal_perawatan_id', $jadwal->id)->where('aset_id', $aset->id)
            ->first()?->foto ?? collect();
        $aturanFoto = ['image', 'max:10240'];
        $maks = FotoKegiatan::MAKS_CLEANING;

        $data = $request->validate([
            'nama_teknisi' => ['required', 'string', 'max:100'],
            'uraian_pekerjaan' => ['required', 'string', 'max:3000'],
            'material' => ['array'],
            'material.*.nama' => ['nullable', 'string', 'max:150'],
            'material.*.kode' => ['nullable', 'string', 'max:50'],
            'material.*.harga' => ['nullable', 'integer', 'min:0'],
            'cleaning_indoor' => ['nullable', 'array', 'max:'.$maks],
            'cleaning_indoor.*' => $aturanFoto,
            'cleaning_outdoor' => ['nullable', 'array', 'max:'.$maks],
            'cleaning_outdoor.*' => $aturanFoto,
            'kartu_riwayat' => ['nullable', ...$aturanFoto],
            'hapus_foto' => ['nullable', 'array'],
            'hapus_foto.*' => ['integer'],
        ], [
            'cleaning_indoor.max' => $this->pesanBatas('Cleaning Indoor', $maks),
            'cleaning_outdoor.max' => $this->pesanBatas('Cleaning Outdoor', $maks),
        ], [
            'nama_teknisi' => 'nama teknisi', 'uraian_pekerjaan' => 'uraian pekerjaan', 'material.*.harga' => 'harga material',
            'kartu_riwayat' => 'foto kartu riwayat',
            'cleaning_indoor' => 'foto Cleaning Indoor', 'cleaning_indoor.*' => 'foto Cleaning Indoor',
            'cleaning_outdoor' => 'foto Cleaning Outdoor', 'cleaning_outdoor.*' => 'foto Cleaning Outdoor',
        ]);

        // Jumlah foto per jenis setelah dikirim = foto lama yang tidak dihapus + foto baru: wajib ada, paling banyak MAKS_CLEANING.
        $hapus = collect($data['hapus_foto'] ?? [])->map(fn ($id) => (int) $id)->intersect($fotoAda->pluck('id'))->values()->all();
        $galat = [];
        foreach (FotoKegiatan::CLEANING as $jenis => $nama) {
            $jumlah = $fotoAda->where('jenis', $jenis)->whereNotIn('id', $hapus)->count() + count($request->file($jenis, []));
            if ($jumlah < 1) {
                $galat[$jenis] = "Ambil minimal satu foto {$nama}.";
            } elseif ($jumlah > $maks) {
                $galat[$jenis] = $this->pesanBatas($nama, $maks);
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        $material = collect($data['material'] ?? [])
            ->filter(fn ($m) => trim((string) ($m['nama'] ?? '')) !== '')
            ->map(fn ($m) => ['nama' => trim($m['nama']), 'kode' => $m['kode'] ?? null, 'harga' => (int) ($m['harga'] ?? 0)])
            ->values()->all();

        $this->perawatan->kirimKartu($jadwal, $aset, $request->user(), $data['nama_teknisi'], $data['uraian_pekerjaan'], $material, [
            FotoKegiatan::CLEANING_INDOOR => $request->file(FotoKegiatan::CLEANING_INDOOR, []),
            FotoKegiatan::CLEANING_OUTDOOR => $request->file(FotoKegiatan::CLEANING_OUTDOOR, []),
            'kartu_riwayat' => $request->file('kartu_riwayat'),
            'hapus' => $hapus,
        ]);

        return redirect()->route('perawatan.vendor', ['gedung_id' => $aset->ruang->gedung_id])
            ->with('pesan', "Kartu {$aset->kode_aset} terkirim dan selesai; masuk Rekap.");
    }

    private function pesanBatas(string $nama, int $maks): string
    {
        return $maks === 1
            ? "Foto {$nama} hanya boleh 1 foto. Hapus foto lama untuk menggantinya."
            : "Foto {$nama} paling banyak {$maks} foto.";
    }
}
