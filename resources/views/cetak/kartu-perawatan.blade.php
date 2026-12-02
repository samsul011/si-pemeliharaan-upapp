{{--
    Cetak per unit:
      halaman 1 atas  = Kartu Laporan Hasil Perawatan (FM-Polnes-11-02-01/R3)
      halaman 1 bawah = Laporan foto dokumentasi kegiatan perawatan AC (maks. 4 foto)
      halaman lampiran = foto pekerjaan selebihnya, 6 foto per halaman
    $daftar: kumpulan KartuPerawatan (dengan aset.ruang.gedung.unit, vendor, material, foto).
    $foto  : foto siap cetak per kartu, [kartu_id => ['pekerjaan' => [...], 'riwayat' => ...|null]].
    Data dari CetakController::kartuPerawatan() (satu unit), perawatanGedung() (unit AC yang dipilih per kelas),
    dan arsipPerawatan() (kartu selesai yang dipilih di Rekap › Kartu Perawatan AC).
--}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    @include('cetak._gaya')
</head>
<body>
@foreach ($daftar as $kartu)
    @php
        $fotoKartu = $foto[$kartu->id];
        $diHalamanKartu = $fotoKartu['riwayat'] ? 3 : 4;
        $lampiran = collect($fotoKartu['pekerjaan'])->slice($diHalamanKartu)
            ->map(fn ($f, $i) => $f + ['nomor' => $i + 1])->values()->chunk(6);
    @endphp

    <div class="{{ $loop->first ? '' : 'halaman-baru' }}">
        @include('cetak._kartu', [
            'judulKiri' => 'Kartu Laporan Hasil Perawatan',
            'judulTengah' => 'KARTU LAPORAN HASIL PERAWATAN',
            'kodeDokumen' => config('upa.kode_formulir.kartu_perawatan'),
            'tampilRevisi' => false,
            'labelNomor' => 'No. Laporan Perawatan',
            'nomor' => $kartu->nomor,
            'aset' => $kartu->aset,
            'unitNama' => $kartu->aset->ruang->gedung->unit?->nama,
            'kartu' => $kartu,
            'namaVendor' => $kartu->vendor?->nama,
            'kolomKode' => 'Kode Alat',
            'jabatanTingkat1' => 'KaJur/Sekjur/Ka.Lab/Ka.Beng/Ka.Unit/Kasubag',
            'tinggiIsi' => 30, // lebih pendek agar kartu dan foto dokumentasi muat satu halaman
        ])
        <p class="catatan-cetak">
            Periode {{ $kartu->jadwalPerawatan->nama }}
            @if ($kartu->status !== \App\Enums\StatusKartu::Selesai)
                &middot; Status: {{ $kartu->status->label() }}
            @endif
            &middot; Dicetak {{ now()->format('d/m/Y H:i') }}. Kolom pemeriksa ditandatangani langsung pada kertas.
        </p>

        <div class="garis-potong"></div>

        @include('cetak._foto-dokumentasi', ['kartu' => $kartu, 'foto' => $fotoKartu])
    </div>

    @foreach ($lampiran as $halaman)
        <div class="halaman-baru">
            @include('cetak._foto-lampiran', [
                'kartu' => $kartu,
                'daftarFoto' => $halaman->all(),
                'halamanKe' => $loop->iteration,
                'jumlahHalaman' => $lampiran->count(),
            ])
        </div>
    @endforeach
@endforeach
</body>
</html>
