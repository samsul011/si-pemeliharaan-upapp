{{--
    Kartu Laporan Hasil Perbaikan / Perawatan, sesuai formulir baku UPA.PP.
    Variabel:
      $judulKiri, $judulTengah, $kodeDokumen, $tampilRevisi  -> kepala formulir
      $labelNomor, $nomor   -> mis. "No. Laporan Kerusakan" dan "LK-2026-0001"
      $aset                 -> unit yang dikerjakan (dengan ruang.gedung)
      $unitNama             -> jurusan / unit pemilik
      $kartu                -> KartuPerbaikan / KartuPerawatan, atau null bila belum diisi
      $namaVendor           -> nama vendor pelaksana
      $kolomKode            -> judul kolom kode material ("No. Inventaris" / "Kode Alat")
      $jabatanTingkat1      -> jabatan pemeriksa pertama pada formulir (kolom pemeriksa ditandatangani di kertas)
      $tinggiIsi (opsional) -> tinggi kotak uraian pekerjaan dalam mm (bawaan 40)
--}}
@php
    $nomorHtml = e($labelNomor).' :<br><br><span class="tebal" style="font-size: 9pt;">'.e($nomor).'</span>';
    $material = $kartu?->material ?? collect();
    $rupiah = fn ($n) => number_format((int) $n, 0, ',', '.');
    $tinggiIsi ??= 40;
@endphp

@include('cetak._kepala', ['kotakKanan' => $nomorHtml])

{{-- Identitas alat --}}
<table class="kotak lanjut">
    <tr>
        <td style="width: 52%; border-right: none;">
            <table class="polos">
                <tr><td style="width: 32%;">Nama Alat / Mesin</td><td>: {{ $aset->nama }}{{ $aset->merek ? ' ('.$aset->merek.')' : '' }}</td></tr>
                <tr><td>No. Inventaris</td><td>: {{ $aset->no_inventaris ?: '-' }}</td></tr>
                <tr><td>Lokasi Alat / Mesin</td><td>: {{ $aset->ruang->nama }}{{ $aset->ruang->lantai ? ', '.$aset->ruang->lantai : '' }}</td></tr>
            </table>
        </td>
        <td style="width: 48%; border-left: none;">
            <table class="polos">
                <tr><td style="width: 32%;">Gedung</td><td>: {{ $aset->ruang->gedung->nama }}</td></tr>
                <tr><td>Kode Alat/Mesin</td><td>: {{ $aset->kode_aset }}</td></tr>
                <tr><td>Jurusan/Unit</td><td>: {{ $unitNama ?: '-' }}</td></tr>
            </table>
        </td>
    </tr>
</table>

{{-- Uraian pekerjaan dan material: judul "Uraian Pekerjaan" sebaris dengan judul kolom material
     (seperti formulir kertas), isinya di bawah garis judul. --}}
<table class="kotak lanjut">
    <tr>
        <td rowspan="2" class="tengah-v" style="width: 76%;">Uraian Pekerjaan</td>
        <td colspan="2" class="tengah kecil" style="width: 24%;">Material / Suku Cadang</td>
    </tr>
    <tr>
        <td class="tengah kecil" style="width: 12%;">{{ $kolomKode }}</td>
        <td class="tengah kecil" style="width: 12%;">Harga (Rp)</td>
    </tr>
    @php($tanpaGaris = 'border-top: none; border-bottom: none;')
    <tr>
        <td rowspan="{{ $material->count() + 1 }}" style="vertical-align: top;">
            <div style="white-space: pre-line;">{{ $kartu?->uraian_pekerjaan }}</div>
        </td>
        @if ($material->isEmpty())
            <td style="height: {{ $tinggiIsi }}mm;"></td><td></td>
        @else
            <td class="kecil" style="{{ $tanpaGaris }}">{{ $material[0]->kode }}</td>
            <td class="kecil kanan" style="{{ $tanpaGaris }}">{{ $rupiah($material[0]->harga) }}</td>
        @endif
    </tr>
    {{-- Baris material tanpa garis pemisah antarbaris, seperti formulir kertas --}}
    @foreach ($material->slice(1) as $m)
        <tr>
            <td class="kecil" style="{{ $tanpaGaris }}">{{ $m->kode }}</td>
            <td class="kecil kanan" style="{{ $tanpaGaris }}">{{ $rupiah($m->harga) }}</td>
        </tr>
    @endforeach
    @if ($material->isNotEmpty())
        {{-- Baris pengisi agar kotak setinggi formulir --}}
        <tr><td style="border-top: none; height: {{ max(4, $tinggiIsi - 7 * $material->count()) }}mm;"></td><td style="border-top: none;"></td></tr>
    @endif
</table>

{{-- Pelaksana, pemeriksa (tanda tangan di kertas), dan biaya --}}
<table class="kotak lanjut">
    <tr>
        <td style="width: 8%;"></td>
        <td class="tengah" style="width: 16%;">Pelaksana</td>
        <td class="tengah" colspan="3" style="width: 54%;">Pemeriksa</td>
        <td class="tengah" style="width: 22%;">Biaya</td>
    </tr>
    <tr>
        <td>Nama</td>
        <td class="tengah tebal">{{ $kartu?->nama_teknisi }}@if ($namaVendor)<br><span class="kecil" style="font-weight: normal;">{{ $namaVendor }}</span>@endif</td>
        @foreach ([1, 2, 3] as $t)
            <td class="tengah tebal" style="width: {{ $t === 1 ? 22 : 16 }}%;"></td>
        @endforeach
        <td rowspan="4" class="tengah tengah-v tebal" style="font-size: 11pt;">
            @if ($kartu)
                Rp {{ $rupiah($kartu->total_biaya) }}
            @endif
        </td>
    </tr>
    <tr>
        <td>Jabatan</td>
        <td class="tengah tebal">Teknisi</td>
        <td class="tengah tebal kecil">{{ $jabatanTingkat1 }}</td>
        <td class="tengah tebal kecil">Teknisi UPA. PP</td>
        <td class="tengah tebal kecil">Ka. UPA. PP</td>
    </tr>
    <tr>
        <td>Tanggal</td>
        <td class="tengah">{{ ($kartu?->tanggal_pengerjaan ?? $kartu?->tanggal)?->format('d/m/Y') }}</td>
        @foreach ([1, 2, 3] as $t)
            <td class="tengah"></td>
        @endforeach
    </tr>
    <tr>
        <td style="height: 12mm;">Paraf</td>
        <td class="tengah tengah-v">@if ($kartu)<span class="centang">✓</span> <span class="kecil">Dikirim</span>@endif</td>
        @foreach ([1, 2, 3] as $t)
            <td></td>
        @endforeach
    </tr>
</table>
