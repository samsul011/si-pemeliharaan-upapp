{{--
    Laporan foto dokumentasi kegiatan perawatan AC (bagian bawah Kartu Laporan Hasil Perawatan).
    Meniru lembar foto milik UPA.PP: tanpa kop surat dan judul, diawali baris LOKASI.
    Foto kartu riwayat dicetak lebih besar di baris tersendiri di bawah foto cleaning.
    Variabel:
      $kartu -> KartuPerawatan (dengan aset.ruang.gedung.unit, jadwalPerawatan)
      $foto  -> ['pekerjaan' => [['src', 'rasio', 'label', 'nomor'], ...], 'riwayat' => [...] | null]
    Paling banyak 4 foto di sini (3 foto cleaning + kartu riwayat, atau 4 foto cleaning), diurutkan
    CetakController::urutFotoCetak() agar indoor dan outdoor sama-sama tampil;
    sisanya dicetak di halaman lampiran (cetak/_foto-lampiran.blade.php).
--}}
@php
    $gedung = $kartu->aset->ruang->gedung;
    $lokasi = $kartu->aset->ruang->nama.' – '.$gedung->nama;

    $riwayat = $foto['riwayat'];
    $semuaPekerjaan = $foto['pekerjaan'];
    $pekerjaan = array_slice($semuaPekerjaan, 0, $riwayat ? 3 : 4);
    $sisa = count($semuaPekerjaan) - count($pekerjaan);
    $jumlah = max(1, count($pekerjaan));

    // Lebar kolom dalam persen agar tabel tidak pernah melebihi lebar kertas (190 mm).
    // Foto dikecilkan agar muat di kotak tanpa berubah bentuk.
    $kotakW = 190 / $jumlah - 9;
    $kotakH = $riwayat ? 44 : 56;
    $ukur = function (array $f, float $kotakW, float $kotakH) {
        return $f['rasio'] >= $kotakW / $kotakH
            ? [round($kotakW, 1), round($kotakW / $f['rasio'], 1)]
            : [round($kotakH * $f['rasio'], 1), $kotakH];
    };
    // Kartu riwayat: kotak tersendiri yang lebih besar (maks. 110 x 54 mm) agar kartu dan foto tetap satu halaman.
    $riwayatW = 110;
    $riwayatH = 54;
@endphp

<table class="kotak" style="table-layout: fixed;">
    <tr>
        <td colspan="{{ $jumlah }}" class="tengah tebal">
            LOKASI : {{ mb_strtoupper($lokasi) }}
            <span style="font-weight: normal;">&nbsp;·&nbsp; {{ $kartu->aset->kode_aset }} &nbsp;·&nbsp; {{ $kartu->aset->nama }}</span>
        </td>
    </tr>
    <tr>
        @if (empty($pekerjaan))
            <td class="tengah tengah-v redup" style="height: {{ $kotakH + 4 }}mm;">Belum ada foto dokumentasi.</td>
        @endif
        @foreach ($pekerjaan as $f)
            @php([$w, $h] = $ukur($f, $kotakW, $kotakH))
            <td class="tengah tengah-v" style="width: {{ round(100 / $jumlah, 3) }}%; height: {{ $kotakH + 4 }}mm;">
                <img src="{{ $f['src'] }}" alt="" style="width: {{ $w }}mm; height: {{ $h }}mm;">
            </td>
        @endforeach
    </tr>
    @if (! empty($pekerjaan))
        <tr>
            {{-- Satu sel label untuk setiap kelompok foto berurutan yang labelnya sama (CLEANING INDOOR, CLEANING OUTDOOR). --}}
            @foreach (collect($pekerjaan)->chunkWhile(fn ($f, $i, $kelompok) => ($f['label'] ?? '') === ($kelompok->last()['label'] ?? '')) as $kelompok)
                <td colspan="{{ $kelompok->count() }}" class="tengah tebal">{{ ($kelompok->first()['label'] ?? '') ?: mb_strtoupper($kartu->kegiatan ?: 'Perawatan') }}</td>
            @endforeach
        </tr>
    @endif
    @if ($riwayat)
        @php([$w, $h] = $ukur($riwayat, $riwayatW, $riwayatH))
        {{-- Foto dan labelnya satu sel agar tidak terpisah ke halaman berikutnya. --}}
        <tr style="page-break-inside: avoid;">
            <td colspan="{{ $jumlah }}" class="tengah" style="padding: 0;">
                <div style="height: {{ $riwayatH + 3 }}mm; padding-top: 1.5mm;">
                    <img src="{{ $riwayat['src'] }}" alt="" style="width: {{ $w }}mm; height: {{ $h }}mm;">
                </div>
                <div class="tebal" style="border-top: 0.6pt solid #000; padding: 1mm 0;">KARTU RIWAYAT</div>
            </td>
        </tr>
    @endif
</table>
@if ($sisa > 0)
    <p class="catatan-cetak">{{ $sisa }} foto lainnya dicetak di halaman lampiran.</p>
@endif
