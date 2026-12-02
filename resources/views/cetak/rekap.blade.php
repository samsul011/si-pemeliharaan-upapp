{{--
    Cetak rekap kegiatan dan biaya (A4 tegak). Data dari RekapController::pdf() / RekapService::susun().
--}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap {{ $r['periode'] }}</title>
    @include('cetak._gaya')
    <style>
        body { font-size: 9pt; }
        h1 { font-size: 13pt; margin: 0; }
        h2 { font-size: 10.5pt; margin: 5mm 0 1.5mm; }
        .data th { background: #e8f0eb; font-weight: bold; }
        .data td, .data th { padding: 1.2mm 2mm; }
        .ringkas td { border: 0.7pt solid #000; width: 25%; padding: 2mm; }
        .angka { font-size: 14pt; font-weight: bold; }
    </style>
</head>
<body>
@php
    $rupiah = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('cetak/logo-polnes.png')));
    $p = $r['perbaikan'];
    $q = $r['perawatan'];
@endphp

<table style="border-bottom: 1.5pt solid #000; margin-bottom: 4mm;">
    <tr>
        <td style="width: 16mm; vertical-align: middle;"><img src="{{ $logo }}" alt="" style="height: 14mm;"></td>
        <td style="vertical-align: middle;">
            <div class="tebal">POLITEKNIK NEGERI SAMARINDA</div>
            <div class="tebal">UPA PERAWATAN DAN PERBAIKAN</div>
        </td>
    </tr>
</table>

<h1>Rekap Kegiatan dan Biaya</h1>
<p style="margin: 1mm 0 3mm;">Periode: <span class="tebal">{{ $r['periode'] }}</span></p>

<table class="ringkas">
    <tr>
        <td>Laporan masuk<br><span class="angka">{{ $p['masuk'] }}</span></td>
        <td>Perbaikan selesai<br><span class="angka">{{ $p['selesai'] }}</span><br><span class="kecil">{{ $p['rata_teks'] }}</span></td>
        <td>Perawatan AC selesai<br><span class="angka">{{ $q['selesai'] }}</span><br><span class="kecil">dari target {{ $q['target'] }} unit</span></td>
        <td>Total biaya<br><span class="angka">{{ $rupiah($r['total_biaya']) }}</span></td>
    </tr>
</table>

<h2>A. Perbaikan</h2>
<table class="kotak data">
    <tr><th>Uraian</th><th class="kanan" style="width: 25%;">Jumlah</th></tr>
    <tr><td>Laporan kerusakan masuk</td><td class="kanan">{{ $p['masuk'] }}</td></tr>
    <tr><td>Perbaikan selesai pada periode ini</td><td class="kanan">{{ $p['selesai'] }}</td></tr>
    <tr><td class="tebal">Biaya perbaikan</td><td class="kanan tebal">{{ $rupiah($p['biaya']) }}</td></tr>
</table>

<h2>Perbaikan per vendor</h2>
<table class="kotak data">
    <tr><th>Vendor</th><th class="kanan" style="width: 18%;">Selesai</th><th class="kanan" style="width: 25%;">Biaya</th></tr>
    @forelse ($p['per_vendor'] as $v)
        <tr><td>{{ $v['nama'] }}</td><td class="kanan">{{ $v['selesai'] }}</td><td class="kanan">{{ $rupiah($v['biaya']) }}</td></tr>
    @empty
        <tr><td colspan="3" class="redup">Belum ada perbaikan selesai.</td></tr>
    @endforelse
</table>

<h2>Perbaikan per jurusan / unit</h2>
<table class="kotak data">
    <tr><th>Jurusan / unit</th><th class="kanan" style="width: 14%;">Masuk</th><th class="kanan" style="width: 14%;">Selesai</th><th class="kanan" style="width: 25%;">Biaya</th></tr>
    @forelse ($p['per_unit'] as $u)
        <tr><td>{{ $u['nama'] }}</td><td class="kanan">{{ $u['masuk'] }}</td><td class="kanan">{{ $u['selesai'] }}</td><td class="kanan">{{ $rupiah($u['biaya']) }}</td></tr>
    @empty
        <tr><td colspan="4" class="redup">Belum ada laporan.</td></tr>
    @endforelse
</table>

<h2>B. Perawatan AC per bulan</h2>
<table class="kotak data">
    <tr><th>Bulan</th><th>Kelompok</th><th class="kanan">Target</th><th class="kanan">Dikirim</th><th class="kanan">Selesai</th><th class="kanan" style="width: 22%;">Biaya</th></tr>
    @foreach ($q['per_bulan'] as $b)
        <tr><td>{{ $b['nama'] }}</td><td>{{ $b['kelompok'] }}</td><td class="kanan">{{ $b['target'] }}</td><td class="kanan">{{ $b['dikirim'] }}</td><td class="kanan">{{ $b['selesai'] }}</td><td class="kanan">{{ $rupiah($b['biaya']) }}</td></tr>
    @endforeach
    <tr class="tebal"><td colspan="2">Jumlah</td><td class="kanan">{{ $q['target'] }}</td><td class="kanan">{{ $q['dikirim'] }}</td><td class="kanan">{{ $q['selesai'] }}</td><td class="kanan">{{ $rupiah($q['biaya']) }}</td></tr>
</table>

<h2>Perawatan AC per vendor</h2>
<table class="kotak data">
    <tr><th>Vendor</th><th class="kanan" style="width: 14%;">Dikirim</th><th class="kanan" style="width: 14%;">Selesai</th><th class="kanan" style="width: 25%;">Biaya</th></tr>
    @forelse ($q['per_vendor'] as $v)
        <tr><td>{{ $v['nama'] }}</td><td class="kanan">{{ $v['dikirim'] }}</td><td class="kanan">{{ $v['selesai'] }}</td><td class="kanan">{{ $rupiah($v['biaya']) }}</td></tr>
    @empty
        <tr><td colspan="4" class="redup">Belum ada kartu perawatan.</td></tr>
    @endforelse
</table>

<p class="kecil redup" style="margin-top: 2mm;">
    Biaya dihitung dari kartu yang sudah diisi dan dikirim vendor.
    Target perawatan = jumlah AC aktif pada gedung kelompok rotasi bulan tersebut.
</p>

<table style="margin-top: 6mm; page-break-inside: avoid;">
    <tr>
        <td style="width: 60%;"></td>
        <td class="tengah">
            {{ config('upa.kota') }}, {{ now()->translatedFormat('j F Y') }}<br>
            Ka. UPA Perawatan dan Perbaikan
            <div style="height: 18mm;"></div>
            <span class="tebal" style="text-decoration: underline;">{{ $namaKaUpa ?: '..............................' }}</span>
        </td>
    </tr>
</table>
</body>
</html>
