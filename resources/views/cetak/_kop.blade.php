{{--
    Kop surat Politeknik Negeri Samarinda untuk lembar foto dokumentasi (perawatan dan perbaikan).
    Teks kop diatur di config/upa.php ('kop'); logo di resources/cetak/logo-polnes.png.
--}}
@php($logo = 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('cetak/logo-polnes.png'))))
<table>
    <tr>
        <td style="width: 24mm; text-align: center; vertical-align: middle; padding: 0;">
            <img src="{{ $logo }}" alt="" style="height: 17mm;">
        </td>
        <td class="tengah tengah-v" style="padding: 0;">
            @foreach (config('upa.kop.instansi') as $baris)
                <div class="tebal" style="font-size: 9.5pt; line-height: 1.15;">{{ $baris }}</div>
            @endforeach
            @foreach (config('upa.kop.alamat') as $baris)
                <div style="font-size: 6.8pt; line-height: 1.3;">{{ $baris }}</div>
            @endforeach
        </td>
        <td style="width: 24mm; padding: 0;"></td>
    </tr>
</table>
<div style="border-top: 1.8pt solid #000; border-bottom: 0.6pt solid #000; height: 0.8pt; margin: 1.2mm 0 2mm;"></div>
