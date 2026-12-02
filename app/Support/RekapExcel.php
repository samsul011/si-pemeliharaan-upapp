<?php

namespace App\Support;

use App\Models\KartuPerawatan;
use App\Models\LaporanKerusakan;
use App\Services\RekapService;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menyusun file Excel (.xlsx) rekap dengan tiga lembar:
 *   1. Ringkasan  : angka rekap seperti di halaman Rekap
 *   2. Perbaikan  : satu baris per laporan kerusakan
 *   3. Perawatan  : satu baris per kartu perawatan
 * Untuk menambah kolom, tambahkan judul di $judul dan isinya di baris yang sama.
 */
class RekapExcel
{
    private Style $tebal;

    private Style $angka;

    private Style $tanggal;

    public function __construct(private RekapService $rekap)
    {
        $this->tebal = new Style(fontBold: true);
        $this->angka = new Style(format: '#,##0');
        $this->tanggal = new Style(format: 'dd/mm/yyyy');
    }

    /** Menulis file Excel ke $path. */
    public function simpan(string $path, int $tahun, ?int $bulan): void
    {
        $writer = new Writer();
        $writer->openToFile($path);

        $writer->getCurrentSheet()->setName('Ringkasan');
        $this->ringkasan($writer, $this->rekap->susun($tahun, $bulan));

        $writer->addNewSheetAndMakeItCurrent()->setName('Perbaikan');
        $this->perbaikan($writer, $this->rekap->daftarPerbaikan($tahun, $bulan));

        $writer->addNewSheetAndMakeItCurrent()->setName('Perawatan');
        $this->perawatan($writer, $this->rekap->daftarPerawatan($tahun, $bulan));

        $writer->close();
    }

    private function ringkasan(Writer $w, array $r): void
    {
        $w->getCurrentSheet()->setColumnWidth(34, 1);
        $w->getCurrentSheet()->setColumnWidth(16, 2, 3, 4, 5);

        $w->addRow(Row::fromValuesWithStyle(['Rekap Kegiatan dan Biaya UPA Perawatan dan Perbaikan'], new Style(fontBold: true, fontSize: 14)));
        $w->addRow(Row::fromValues(['Periode', $r['periode']]));
        $w->addRow(Row::fromValues([]));

        $p = $r['perbaikan'];
        $w->addRow(Row::fromValuesWithStyle(['PERBAIKAN'], $this->tebal));
        $w->addRow(Row::fromValues(['Laporan masuk', $p['masuk']]));
        $w->addRow(Row::fromValues(['Perbaikan selesai', $p['selesai']]));
        $w->addRow(Row::fromValues(['Rata-rata lama penyelesaian (hari)', $p['rata_hari'] ?? '-']));
        $w->addRow(Row::fromValuesWithStyles(['Biaya perbaikan (Rp)', $p['biaya']], [1 => $this->angka]));
        $w->addRow(Row::fromValues([]));

        $this->tabel($w, ['Vendor perbaikan', 'Selesai', 'Biaya (Rp)'],
            $p['per_vendor']->map(fn ($v) => [$v['nama'], $v['selesai'], $v['biaya']]), [2]);
        $this->tabel($w, ['Jurusan / unit', 'Masuk', 'Selesai', 'Biaya (Rp)'],
            $p['per_unit']->map(fn ($u) => [$u['nama'], $u['masuk'], $u['selesai'], $u['biaya']]), [3]);

        $q = $r['perawatan'];
        $w->addRow(Row::fromValuesWithStyle(['PERAWATAN AC'], $this->tebal));
        $w->addRow(Row::fromValues(['Target unit', $q['target']]));
        $w->addRow(Row::fromValues(['Kartu dikirim vendor', $q['dikirim']]));
        $w->addRow(Row::fromValues(['Kartu selesai', $q['selesai']]));
        $w->addRow(Row::fromValuesWithStyles(['Biaya perawatan (Rp)', $q['biaya']], [1 => $this->angka]));
        $w->addRow(Row::fromValues([]));

        $this->tabel($w, ['Bulan', 'Kelompok', 'Target', 'Dikirim', 'Selesai', 'Biaya (Rp)'],
            $q['per_bulan']->map(fn ($b) => [$b['nama'], $b['kelompok'], $b['target'], $b['dikirim'], $b['selesai'], $b['biaya']]), [5]);
        $this->tabel($w, ['Vendor perawatan', 'Dikirim', 'Selesai', 'Biaya (Rp)'],
            $q['per_vendor']->map(fn ($v) => [$v['nama'], $v['dikirim'], $v['selesai'], $v['biaya']]), [3]);

        $w->addRow(Row::fromValuesWithStyles(['TOTAL BIAYA (Rp)', $r['total_biaya']], [0 => $this->tebal, 1 => new Style(fontBold: true, format: '#,##0')]));
    }

    private function perbaikan(Writer $w, $daftar): void
    {
        $judul = ['Nomor', 'Tanggal lapor', 'Kode alat', 'Nama alat', 'Gedung', 'Ruang', 'Jurusan / unit',
            'Jenis kerusakan', 'Tingkat kerusakan', 'Status', 'Vendor', 'Tanggal selesai', 'Biaya (Rp)'];
        $w->getCurrentSheet()->setColumnWidth(14, 1, 2, 3, 9, 10, 12, 13);
        $w->getCurrentSheet()->setColumnWidth(24, 4, 5, 6, 7, 11);
        $w->getCurrentSheet()->setColumnWidth(40, 8);
        $w->addRow(Row::fromValuesWithStyle($judul, $this->tebal));

        foreach ($daftar as $l) {
            /** @var LaporanKerusakan $l */
            $w->addRow(Row::fromValuesWithStyles([
                $l->nomor,
                $l->tanggal->toDateTimeImmutable(),
                $l->aset->kode_aset,
                $l->aset->nama,
                $l->aset->ruang->gedung->nama,
                $l->aset->ruang->nama,
                $l->unit?->nama,
                $l->jenis_kerusakan,
                $l->tingkat_kerusakan?->label(),
                $l->status->label(),
                $l->vendor?->nama,
                $l->selesai_at?->toDateTimeImmutable(),
                $l->kartuPerbaikan?->total_biaya,
            ], [1 => $this->tanggal, 11 => $this->tanggal, 12 => $this->angka]));
        }
    }

    private function perawatan(Writer $w, $daftar): void
    {
        $judul = ['Nomor', 'Periode', 'Kelompok', 'Kode alat', 'Nama alat', 'Gedung', 'Ruang', 'Jurusan / unit',
            'Vendor', 'Teknisi', 'Tanggal', 'Status', 'Biaya (Rp)'];
        $w->getCurrentSheet()->setColumnWidth(14, 1, 2, 3, 4, 11, 12, 13);
        $w->getCurrentSheet()->setColumnWidth(24, 5, 6, 7, 8, 9, 10);
        $w->addRow(Row::fromValuesWithStyle($judul, $this->tebal));

        foreach ($daftar as $k) {
            /** @var KartuPerawatan $k */
            $w->addRow(Row::fromValuesWithStyles([
                $k->nomor,
                $k->jadwalPerawatan->nama,
                $k->jadwalPerawatan->kelompokRotasi?->nama,
                $k->aset->kode_aset,
                $k->aset->nama,
                $k->aset->ruang->gedung->nama,
                $k->aset->ruang->nama,
                $k->aset->ruang->gedung->unit?->nama,
                $k->vendor?->nama,
                $k->nama_teknisi,
                $k->tanggal->toDateTimeImmutable(),
                $k->status->label(),
                $k->total_biaya,
            ], [10 => $this->tanggal, 12 => $this->angka]));
        }
    }

    /** Menulis tabel kecil: baris judul tebal, isi, lalu satu baris kosong. $kolomRupiah = indeks kolom berformat angka. */
    private function tabel(Writer $w, array $judul, $baris, array $kolomRupiah): void
    {
        $w->addRow(Row::fromValuesWithStyle($judul, $this->tebal));
        $gaya = array_fill_keys($kolomRupiah, $this->angka);
        foreach ($baris as $b) {
            $w->addRow(Row::fromValuesWithStyles($b, $gaya));
        }
        if ($baris->isEmpty()) {
            $w->addRow(Row::fromValues(['(belum ada data)']));
        }
        $w->addRow(Row::fromValues([]));
    }
}
