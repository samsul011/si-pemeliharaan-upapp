{{--
    Kepala formulir baku UPA.PP.
    Variabel: $judulKiri, $judulTengah, $kodeDokumen, $tampilRevisi (bool), $kotakKanan (HTML isi kotak kanan).
    Logo diambil dari resources/cetak/logo-polnes.png (ganti file itu bila logo berubah).
--}}
@php($logo = 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('cetak/logo-polnes.png'))))
<table class="kotak">
    <tr>
        <td class="judul-kiri" style="width: 48%;">{{ $judulKiri }}</td>
        <td style="width: 52%;">
            <table class="polos">
                @if ($tampilRevisi)
                    <tr><td style="width: 45%;">Tanggal Revisi</td><td>: {{ config('upa.formulir.tanggal_revisi') }}</td></tr>
                @endif
                <tr><td style="width: 45%;">Tanggal Berlaku</td><td>: {{ config('upa.formulir.tanggal_berlaku') }}</td></tr>
                <tr><td>Kode Dokumen</td><td>: {{ $kodeDokumen }}</td></tr>
            </table>
        </td>
    </tr>
</table>
<table class="kotak lanjut">
    <tr>
        <td class="logo" style="width: 21%;">
            Politeknik Negeri Samarinda<br>
            <img src="{{ $logo }}" alt=""><br>
            UPA. PP
        </td>
        <td class="judul-tengah" style="width: 55%;">{{ $judulTengah }}</td>
        <td style="width: 24%;">{!! $kotakKanan !!}</td>
    </tr>
</table>
