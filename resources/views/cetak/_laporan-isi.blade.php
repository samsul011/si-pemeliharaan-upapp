{{--
    Isi cetak satu laporan: Laporan Kerusakan + Kartu Laporan Hasil Perbaikan (halaman 1) dan lembar foto
    kegiatan perbaikan (halaman 2, bila ada foto). Dipakai cetak/laporan (satu laporan) dan
    cetak/laporan-kumpulan (beberapa laporan dari arsip Rekap).
    Variabel: $laporan, $kartu, $grupFoto (opsional)
--}}
@php
    $aset = $laporan->aset;
    $kotakNomor = 'Nomor &nbsp;: '.e($laporan->nomor).'<br><br>Tanggal : '.e($laporan->tanggal->format('d/m/Y'));
@endphp

{{-- ===================== LAPORAN KERUSAKAN ===================== --}}
@include('cetak._kepala', [
    'judulKiri' => 'Laporan Kerusakan',
    'judulTengah' => 'LAPORAN KERUSAKAN',
    'kodeDokumen' => config('upa.kode_formulir.laporan_kerusakan'),
    'tampilRevisi' => true,
    'kotakKanan' => $kotakNomor,
])

<table class="kotak lanjut">
    <tr>
        <td style="width: 76%;">
            <table class="polos">
                <tr><td style="width: 24%;">Nama Alat / Mesin</td><td>: {{ $aset->nama }}{{ $aset->merek ? ' ('.$aset->merek.')' : '' }}</td></tr>
                <tr><td>No. Inventaris</td><td>: {{ $aset->no_inventaris ?: '-' }}</td></tr>
                <tr><td>Lokasi Alat / Mesin</td><td>: {{ $aset->ruang->nama }}{{ $aset->ruang->lantai ? ', '.$aset->ruang->lantai : '' }} &ndash; {{ $aset->ruang->gedung->nama }}</td></tr>
                <tr><td>Kode Alat</td><td>: {{ $aset->kode_aset }}</td></tr>
                <tr><td>Jurusan / Unit</td><td>: {{ $laporan->unit?->nama ?? '-' }}</td></tr>
            </table>
        </td>
        <td style="width: 24%;">
            <span class="tebal">Tingkat Kerusakan :</span>
            <table class="polos" style="margin-top: 1.5mm;">
                @foreach (\App\Enums\TingkatKerusakan::cases() as $t)
                    <tr>
                        <td style="padding: 0.9mm 0;">{{ $t->label() }}</td>
                        <td class="kanan" style="padding: 0.9mm 0;">
                            <span class="kotak-centang centang">{{ $laporan->tingkat_kerusakan === $t ? '✓' : '' }}</span>
                        </td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

<table class="kotak lanjut">
    <tr>
        <td style="height: 30mm;">
            <span class="tebal">Jenis Kerusakan :</span>
            <div style="margin-top: 1mm; white-space: pre-line;">{{ $laporan->jenis_kerusakan }}</div>
        </td>
    </tr>
</table>

<table class="kotak lanjut">
    <tr>
        <td class="tengah bawah" style="width: 34%; height: 22mm;">
            <span class="centang">✓</span> <span class="kecil">Dilaporkan elektronik, {{ $laporan->created_at->format('d/m/Y') }}</span><br>
            <span class="tebal">Wadir/KaJur/Sekjur/ka.Lab/Ka.Beng/Ka.Unit</span>
        </td>
        <td class="tengah bawah tebal" style="width: 28%;">Teknisi UPA. PP</td>
        <td class="tengah bawah tebal" style="width: 38%;">Ka. UPA. PP</td>
    </tr>
</table>
<p class="catatan-cetak">
    @if ($laporan->penyetuju) Disetujui {{ $laporan->penyetuju->name }} pada {{ $laporan->disetujui_at?->format('d/m/Y') }} @endif
    &middot; Status: {{ $laporan->status->label() }}
</p>

<div class="garis-potong"></div>

{{-- ================ KARTU LAPORAN HASIL PERBAIKAN ================ --}}
@include('cetak._kartu', [
    'judulKiri' => 'Kartu Laporan Hasil Perbaikan',
    'judulTengah' => 'KARTU LAPORAN HASIL PERBAIKAN',
    'kodeDokumen' => config('upa.kode_formulir.kartu_perbaikan'),
    'tampilRevisi' => true,
    'labelNomor' => 'No. Laporan Kerusakan',
    'nomor' => $laporan->nomor,
    'aset' => $aset,
    'unitNama' => $laporan->unit?->nama,
    'kartu' => $kartu?->sudahDiisi() ? $kartu : null,
    'namaVendor' => $laporan->vendor?->nama,
    'kolomKode' => 'No. Inventaris',
    'jabatanTingkat1' => 'Wadir/Kajur/Sekjur/Ka.lab/Ka. Beng/Ka.Unit',
])
<p class="catatan-cetak">
    @if (! $kartu || ! $kartu->sudahDiisi())
        Kartu hasil perbaikan belum diisi vendor.
    @endif
    Dicetak dari SI Pemeliharaan UPA.PP pada {{ now()->format('d/m/Y H:i') }}. Kolom pemeriksa ditandatangani langsung pada kertas.
</p>

@if (! empty($grupFoto))
    <div class="halaman-baru">
        @include('cetak._foto-perbaikan')
    </div>
@endif
