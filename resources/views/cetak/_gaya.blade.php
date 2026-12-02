{{--
    Gaya bersama untuk semua cetakan PDF (dibuat dengan dompdf).
    Ukuran memakai mm/pt agar hasil cetak sama di semua printer.
    Catatan dompdf: hindari flexbox/grid; tata letak memakai tabel.
--}}
<style>
    @page { margin: 9mm 10mm; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 8pt; color: #000; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 1mm 1.5mm; vertical-align: top; text-align: left; }

    /* Tabel berbingkai seperti formulir baku */
    .kotak td, .kotak th { border: 0.7pt solid #000; }
    .lanjut tr:first-child td, .lanjut tr:first-child th { border-top: none; }
    /* Tabel tanpa garis di dalam sel berbingkai */
    .polos td, .polos th { border: none; padding: 0.4mm 0; }

    .tebal { font-weight: bold; }
    .tengah { text-align: center; }
    .kanan { text-align: right; }
    .bawah { vertical-align: bottom; }
    .tengah-v { vertical-align: middle; }
    .kecil { font-size: 6.5pt; }
    .redup { color: #555; }
    .judul-kiri { font-size: 12pt; font-weight: bold; vertical-align: middle; }
    .judul-tengah { font-size: 15pt; font-weight: bold; text-align: center; vertical-align: middle; }
    .logo { text-align: center; font-weight: bold; font-size: 7pt; vertical-align: middle; }
    .logo img { height: 11mm; margin: 0.8mm 0; }
    .centang { font-family: "DejaVu Sans", sans-serif; }
    .kotak-centang { display: inline-block; width: 3mm; height: 3mm; border: 0.7pt solid #000; text-align: center; line-height: 3mm; font-size: 7pt; }
    .catatan-cetak { font-size: 6.5pt; color: #555; margin-top: 1mm; }
    .garis-potong { border-top: 0.7pt dashed #777; margin: 3mm 0; height: 0; }
    .ganti-halaman { page-break-after: always; }
    .halaman-baru { page-break-before: always; }
</style>
