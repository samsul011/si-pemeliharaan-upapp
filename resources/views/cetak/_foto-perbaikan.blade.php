{{--
    Lembar foto dokumentasi kegiatan perbaikan (halaman 2 cetak laporan), meniru lembar
    "KEGIATAN PERBAIKAN AC TAHUN ..." milik UPA.PP: setiap kelompok foto (sebelum, sesudah) satu baris
    atau lebih, dengan nama kegiatannya di bawah (mis. BONGKAR AC, PASANG AC).
    Variabel:
      $laporan -> LaporanKerusakan (dengan aset.ruang.gedung.unit, unit, vendor)
      $kartu   -> KartuPerbaikan
      $grupFoto -> [['label' => 'BONGKAR AC', 'foto' => [['src', 'rasio'], ...]], ...]  (dari CetakController::laporan);
                  kelompok terakhir boleh berupa kartu riwayat ('riwayat' => true), dicetak lebih besar di baris sendiri.
--}}
@php
    $aset = $laporan->aset;
    $gedung = $aset->ruang->gedung;
    $sebutan = $aset->kategori === \App\Enums\KategoriAset::Ac ? 'AC' : 'ALAT';
    $tahun = $kartu->tanggal_pengerjaan?->year ?? $laporan->tanggal->year;
    $unitKerja = $laporan->unit?->nama ?? $gedung->unit?->nama ?? $gedung->nama;
    $lokasi = $aset->ruang->nama.' – '.$gedung->nama;

    // Paling banyak 3 foto sebaris; 4 foto menjadi 2 + 2, 5 foto menjadi 3 + 2.
    $baris = fn (array $foto) => array_chunk($foto, (int) ceil(count($foto) / ceil(count($foto) / 3)));
    $grupBiasa = array_values(array_filter($grupFoto, fn ($g) => empty($g['riwayat'])));
    $grupRiwayat = collect($grupFoto)->first(fn ($g) => ! empty($g['riwayat']));
    $jumlahBaris = array_sum(array_map(fn ($g) => count($baris($g['foto'])), $grupBiasa));

    // Kartu riwayat: kotak tersendiri yang lebih besar (maks. 120 x 65 mm; 120 x 50 mm bila foto lebih dari 2 baris).
    $riwayatW = 120;
    $riwayatH = $jumlahBaris > 2 ? 50 : 65;
    $ukurRiwayat = fn (array $f) => $f['rasio'] >= $riwayatW / $riwayatH
        ? [round($riwayatW, 1), round($riwayatW / $f['rasio'], 1)]
        : [round($riwayatH * $f['rasio'], 1), $riwayatH];

    // Tinggi kotak foto menyesuaikan jumlah baris agar seluruh lembar muat satu halaman A4.
    $sisaTinggi = 210 - count($grupBiasa) * 7 - ($grupRiwayat ? $riwayatH + 12 : 0);
    $kotakH = (int) max(20, min(95, floor($sisaTinggi / max(1, $jumlahBaris) - 6)));
    $ukur = function (array $f, int $sebaris) use ($kotakH) {
        $kotakW = 190 / $sebaris - 8;

        return $f['rasio'] >= $kotakW / $kotakH
            ? [round($kotakW, 1), round($kotakW / $f['rasio'], 1)]
            : [round($kotakH * $f['rasio'], 1), $kotakH];
    };
@endphp

@include('cetak._kop')

<div class="tengah tebal" style="font-size: 10.5pt;">KEGIATAN PERBAIKAN {{ $sebutan }} TAHUN {{ $tahun }}</div>
<div class="tengah tebal" style="font-size: 9pt; margin: 0.8mm 0 2mm;"><span style="text-decoration: underline;">UNIT KERJA PENGGUNA {{ $sebutan }} : {{ mb_strtoupper($unitKerja) }}</span></div>

<table class="kotak" style="table-layout: fixed;">
    <tr>
        <td class="tengah tebal">
            LOKASI : {{ mb_strtoupper($lokasi) }}
            <span style="font-weight: normal;">&nbsp;·&nbsp; {{ $aset->kode_aset }} &nbsp;·&nbsp; {{ $aset->nama }}</span>
        </td>
    </tr>
</table>

{{-- Setiap deret foto satu tabel sendiri agar lebar kolomnya terbagi rata sesuai jumlah foto pada deret itu. --}}
@foreach ($grupBiasa as $grup)
    @foreach ($baris($grup['foto']) as $deret)
        <table class="kotak lanjut" style="table-layout: fixed;">
            <tr>
                @foreach ($deret as $f)
                    @php([$w, $h] = $ukur($f, count($deret)))
                    <td class="tengah tengah-v" style="width: {{ round(100 / count($deret), 3) }}%; height: {{ $kotakH + 4 }}mm;">
                        <img src="{{ $f['src'] }}" alt="" style="width: {{ $w }}mm; height: {{ $h }}mm;">
                    </td>
                @endforeach
            </tr>
        </table>
    @endforeach
    <table class="kotak lanjut">
        <tr><td class="tengah tebal" style="font-size: 9pt; padding: 1.5mm;">{{ $grup['label'] }}</td></tr>
    </table>
@endforeach

@if ($grupRiwayat)
    @php([$w, $h] = $ukurRiwayat($grupRiwayat['foto'][0]))
    {{-- Foto dan labelnya satu sel agar tidak terpisah ke halaman berikutnya. --}}
    <table class="kotak lanjut">
        <tr style="page-break-inside: avoid;">
            <td class="tengah" style="padding: 0;">
                <div style="height: {{ $riwayatH + 3 }}mm; padding-top: 1.5mm;">
                    <img src="{{ $grupRiwayat['foto'][0]['src'] }}" alt="" style="width: {{ $w }}mm; height: {{ $h }}mm;">
                </div>
                <div class="tebal" style="border-top: 0.6pt solid #000; padding: 1.5mm 0; font-size: 9pt;">KARTU RIWAYAT</div>
            </td>
        </tr>
    </table>
@endif

<p class="catatan-cetak">
    No. Laporan Kerusakan {{ $laporan->nomor }} &middot; Pelaksana: {{ $kartu->nama_teknisi }} ({{ $laporan->vendor?->nama }})
    @if ($kartu->tanggal_pengerjaan) &middot; {{ $kartu->tanggal_pengerjaan->translatedFormat('j F Y') }} @endif
    &middot; Foto diambil dengan kamera aplikasi dan bercap waktu.
</p>
