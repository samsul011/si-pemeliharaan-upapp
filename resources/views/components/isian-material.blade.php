@props(['baris' => []])
@php
    // Selalu sediakan minimal 3 baris kosong untuk diisi.
    $baris = array_values($baris);
    while (count($baris) < 3) { $baris[] = ['nama' => '', 'kode' => '', 'harga' => '']; }
@endphp
{{-- Daftar material / suku cadang pada kartu hasil. Tombol "Tambah baris" dan total dihitung oleh resources/js/app.js --}}
<fieldset class="kartu" data-material>
    <legend class="sr-only">Material / suku cadang</legend>
    <p class="label text-base">Material / suku cadang <span class="font-normal text-redup">(kosongkan bila tidak ada)</span></p>
    <div class="space-y-3" data-baris-wadah>
        @foreach ($baris as $i => $m)
            <div class="grid gap-2 rounded-xl border border-garis p-3 sm:grid-cols-[1fr_180px_180px]" data-baris>
                <div>
                    <label class="text-sm text-redup" for="material-{{ $i }}-nama">Nama material</label>
                    <input id="material-{{ $i }}-nama" name="material[{{ $i }}][nama]" value="{{ $m['nama'] ?? '' }}" class="isian" placeholder="mis. Kapasitor 35 µF">
                </div>
                <div>
                    <label class="text-sm text-redup" for="material-{{ $i }}-kode">No. inventaris / kode</label>
                    <input id="material-{{ $i }}-kode" name="material[{{ $i }}][kode]" value="{{ $m['kode'] ?? '' }}" class="isian">
                </div>
                <div>
                    <label class="text-sm text-redup" for="material-{{ $i }}-harga">Harga (Rp)</label>
                    <input id="material-{{ $i }}-harga" name="material[{{ $i }}][harga]" value="{{ $m['harga'] ?? '' }}" class="isian" inputmode="numeric" data-harga placeholder="0">
                    <x-galat :untuk="'material.'.$i.'.harga'" />
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <button type="button" class="tombol-garis" data-tambah-baris hidden>+ Tambah baris</button>
        <p class="text-lg">Total biaya: <span class="font-bold" data-total>Rp 0</span></p>
    </div>
</fieldset>
