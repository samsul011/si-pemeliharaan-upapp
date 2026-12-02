{{-- Pekerjaan perbaikan yang sudah ditugaskan: sedang dikerjakan vendor dan menunggu vendor mengirim kartu. --}}
@if ($sedangDikerjakan->isEmpty())
    <x-kosong>Belum ada pekerjaan yang berjalan.</x-kosong>
@else
    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Nomor</th><th>Alat</th><th>Lokasi</th><th>Vendor</th><th>Jadwal</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($sedangDikerjakan as $l)
                    <tr>
                        <td class="whitespace-nowrap"><a href="{{ route('laporan.show', $l) }}" class="tautan">{{ $l->nomor }}</a></td>
                        <td>{{ $l->aset->nama }}<span class="block text-redup">{{ $l->aset->kode_aset }}</span></td>
                        <td>{{ $l->aset->ruang->gedung->nama }} · {{ $l->aset->ruang->nama }}</td>
                        <td>{{ $l->vendor?->nama }}</td>
                        <td class="whitespace-nowrap">{{ $l->jadwal_mulai?->translatedFormat('j M Y H.i') }}</td>
                        <td>
                            @if ($l->status === \App\Enums\StatusLaporan::Dikerjakan && $l->kartuPerbaikan)
                                <x-status-kartu :status="$l->kartuPerbaikan->status" />
                            @else
                                <x-status-badge :status="$l->status" />
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
