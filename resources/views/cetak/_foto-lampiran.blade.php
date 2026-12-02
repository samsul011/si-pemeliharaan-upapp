{{--
    Halaman lampiran foto dokumentasi (untuk foto pekerjaan yang tidak muat di halaman kartu).
    Enam foto per halaman (2 kolom x 3 baris).
    Variabel:
      $kartu       -> KartuPerawatan (dengan aset.ruang.gedung, jadwalPerawatan)
      $daftarFoto  -> [['src', 'rasio', 'label', 'nomor'], ...] paling banyak 6
      $halamanKe, $jumlahHalaman -> nomor halaman lampiran
--}}
@php
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('cetak/logo-polnes.png')));
    $kotakW = 84;
    $kotakH = 64;
    $ukur = function (array $f) use ($kotakW, $kotakH) {
        return $f['rasio'] >= $kotakW / $kotakH
            ? [$kotakW, round($kotakW / $f['rasio'], 1)]
            : [round($kotakH * $f['rasio'], 1), $kotakH];
    };
    $kegiatan = mb_strtoupper($kartu->kegiatan ?: 'Perawatan');
@endphp

<table style="border-bottom: 1.2pt solid #000; margin-bottom: 3mm;">
    <tr>
        <td style="width: 16mm; vertical-align: middle; padding: 0 0 2mm;"><img src="{{ $logo }}" alt="" style="height: 12mm;"></td>
        <td style="vertical-align: middle; padding: 0 0 2mm;">
            <div class="tebal" style="font-size: 10.5pt;">LAMPIRAN FOTO DOKUMENTASI</div>
            <div style="font-size: 8pt;">Kegiatan Perawatan AC Tahun {{ $kartu->jadwalPerawatan->tahun }} · UPA Perawatan dan Perbaikan</div>
        </td>
        <td class="kanan" style="vertical-align: middle; padding: 0 0 2mm; font-size: 8pt;">
            No. Laporan Perawatan: <span class="tebal">{{ $kartu->nomor }}</span><br>
            {{ $kartu->aset->kode_aset }} · {{ $kartu->aset->ruang->nama }} – {{ $kartu->aset->ruang->gedung->nama }}<br>
            Halaman lampiran {{ $halamanKe }} dari {{ $jumlahHalaman }}
        </td>
    </tr>
</table>

<table class="kotak" style="table-layout: fixed;">
    @foreach (array_chunk($daftarFoto, 2) as $baris)
        <tr>
            @foreach ($baris as $f)
                @php([$w, $h] = $ukur($f))
                <td class="tengah tengah-v" style="width: 50%; height: {{ $kotakH + 6 }}mm;">
                    <img src="{{ $f['src'] }}" alt="" style="width: {{ $w }}mm; height: {{ $h }}mm;">
                </td>
            @endforeach
            @if (count($baris) === 1)
                <td style="width: 50%;"></td>
            @endif
        </tr>
        <tr>
            @foreach ($baris as $f)
                <td class="tengah tebal">{{ ($f['label'] ?? '') ?: $kegiatan }} · Foto {{ $f['nomor'] }}</td>
            @endforeach
            @if (count($baris) === 1)
                <td></td>
            @endif
        </tr>
    @endforeach
</table>
