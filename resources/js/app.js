/*
 * Skrip kecil untuk formulir. Aplikasi tetap bisa dipakai bila skrip ini tidak berjalan.
 */

// Formulir material/suku cadang: tambah baris dan hitung total biaya.
document.querySelectorAll('[data-material]').forEach((bagian) => {
    const wadah = bagian.querySelector('[data-baris-wadah]');
    const tombolTambah = bagian.querySelector('[data-tambah-baris]');
    const total = bagian.querySelector('[data-total]');
    const rupiah = (n) => 'Rp ' + n.toLocaleString('id-ID');

    const hitung = () => {
        let jumlah = 0;
        bagian.querySelectorAll('[data-harga]').forEach((isian) => {
            jumlah += parseInt(isian.value.replace(/\D/g, ''), 10) || 0;
        });
        total.textContent = rupiah(jumlah);
    };

    tombolTambah.hidden = false;
    tombolTambah.addEventListener('click', () => {
        const baris = wadah.querySelectorAll('[data-baris]');
        const baru = baris[baris.length - 1].cloneNode(true);
        const nomor = baris.length;
        baru.querySelectorAll('input').forEach((isian) => {
            isian.name = isian.name.replace(/\[\d+\]/, `[${nomor}]`);
            isian.id = isian.id.replace(/-\d+-/, `-${nomor}-`);
            isian.value = '';
        });
        baru.querySelectorAll('label').forEach((label) => {
            label.htmlFor = label.htmlFor.replace(/-\d+-/, `-${nomor}-`);
        });
        baru.querySelectorAll('.text-red-700').forEach((galat) => galat.remove());
        wadah.appendChild(baru);
        baru.querySelector('input').focus();
    });

    bagian.addEventListener('input', hitung);
    hitung();
});

// Tombol lihat/sembunyikan kata sandi (halaman masuk).
document.querySelectorAll('[data-lihat-sandi]').forEach((tombol) => {
    const isian = document.getElementById(tombol.dataset.lihatSandi);
    tombol.addEventListener('click', () => {
        const tampil = isian.type === 'password';
        isian.type = tampil ? 'text' : 'password';
        tombol.setAttribute('aria-pressed', String(tampil));
        tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        tombol.querySelector('[data-ikon="lihat"]').classList.toggle('hidden', tampil);
        tombol.querySelector('[data-ikon="sembunyi"]').classList.toggle('hidden', !tampil);
    });
});

// Foto diperkecil di perangkat sebelum diunggah (sisi terpanjang 1600 px, JPEG),
// agar cepat dan tidak melebihi batas unggah server. Bila gagal, file asli yang dipakai.
// Bila `cap` diisi (mis. "Cleaning Indoor · AC-MAR-004"), foto diberi cap teks itu beserta tanggal dan jam pengambilan.
async function kompresFoto(file, cap = '') {
    if (!file.type.startsWith('image/')) return file;
    try {
        const gambar = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const skala = Math.min(1, 1600 / Math.max(gambar.width, gambar.height));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(gambar.width * skala);
        kanvas.height = Math.round(gambar.height * skala);
        const ctx = kanvas.getContext('2d');
        ctx.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        if (cap) gambarCap(ctx, kanvas.width, kanvas.height, cap, new Date(file.lastModified || Date.now()));
        const blob = await new Promise((selesai) => kanvas.toBlob(selesai, 'image/jpeg', 0.82));
        if (blob && (cap || blob.size < file.size)) {
            return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: file.lastModified });
        }
    } catch (e) {
        // Peramban lama: kirim file asli.
    }
    return file;
}

// Cap di pojok kiri bawah foto: baris 1 = kegiatan dan kode AC, baris 2 = tanggal dan jam.
function gambarCap(ctx, lebar, tinggi, teks, waktu) {
    const tanggal = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZoneName: 'short',
    }).format(waktu);
    const huruf = Math.max(14, Math.round(Math.min(lebar, tinggi) / 26));
    const jarak = Math.round(huruf * 0.55);
    const pita = huruf * 2 + jarak * 3;
    ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
    ctx.fillRect(0, tinggi - pita, lebar, pita);
    ctx.fillStyle = '#fff';
    ctx.textBaseline = 'top';
    ctx.font = `bold ${huruf}px sans-serif`;
    ctx.fillText(teks, jarak, tinggi - pita + jarak, lebar - jarak * 2);
    ctx.font = `${huruf}px sans-serif`;
    ctx.fillText(tanggal, jarak, tinggi - pita + jarak * 2 + huruf, lebar - jarak * 2);
}

function tampilGalat(el, pesan) {
    if (!el) return;
    el.textContent = pesan;
    el.classList.toggle('hidden', !pesan);
}

const IKON_HAPUS = '<svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>';

// Tombol "Hapus foto" di bawah foto (foto baru maupun foto yang sudah terkirim).
function tombolHapus() {
    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'flex min-h-11 w-full items-center justify-center gap-2 border-t border-garis px-3 text-sm font-semibold text-red-700 hover:bg-red-50';
    tombol.innerHTML = `${IKON_HAPUS}<span>Hapus foto</span>`;
    return tombol;
}

function isiInputFile(input, file) {
    const wadah = new DataTransfer();
    wadah.items.add(file);
    input.files = wadah.files;
}

// Tombol "Kamera" untuk satu foto: hasil jepretan dipindahkan ke isian foto utama (yang juga dipakai tombol "Galeri").
document.querySelectorAll('input[type="file"][data-ke]').forEach((kamera) => {
    const tujuan = document.getElementById(kamera.dataset.ke);
    kamera.addEventListener('change', () => {
        const file = kamera.files[0];
        if (!file || !tujuan || !window.DataTransfer) return;
        isiInputFile(tujuan, file);
        kamera.value = '';
        tujuan.dispatchEvent(new Event('change'));
    });
});

// Satu foto (mis. foto kerusakan atau kartu riwayat): diperkecil lalu ditampilkan pratinjaunya.
document.querySelectorAll('input[type="file"][data-kompres]').forEach((input) => {
    const galat = document.querySelector(`[data-galat-foto="${input.id}"]`);
    const pratinjau = document.getElementById(input.dataset.pratinjau);
    const kosong = document.querySelector(`[data-kosong="${input.id}"]`);
    const batal = document.querySelector(`[data-batal-pilihan="${input.id}"]`);
    const srcAsli = pratinjau?.getAttribute('src') || '';

    // "Hapus foto ini" untuk foto yang baru diambil: kembali ke foto sebelumnya (atau kosong).
    batal?.addEventListener('click', () => {
        input.value = '';
        if (srcAsli) {
            pratinjau.src = srcAsli;
        } else {
            pratinjau?.classList.add('hidden');
            kosong?.classList.remove('hidden');
        }
        batal.classList.add('hidden');
        input.focus();
    });

    input.addEventListener('change', async () => {
        const file = input.files[0];
        if (!file) return;
        tampilGalat(galat, '');
        if (window.DataTransfer) isiInputFile(input, await kompresFoto(file, input.dataset.cap || ''));

        if (pratinjau) {
            pratinjau.src = URL.createObjectURL(input.files[0]);
            pratinjau.classList.remove('hidden');
            kosong?.classList.add('hidden');
        }
        batal?.classList.remove('hidden');
    });
});

// Kelompok foto (mis. Cleaning Indoor): tombol "Kamera" dan "Galeri" bisa dipakai berkali-kali.
// Setiap foto baru disimpan di input file tersembunyi bernama sesuai data-nama (mis. cleaning_indoor[]).
document.querySelectorAll('[data-unggah-foto]').forEach((wadah) => {
    const maks = Number(wadah.dataset.maks);
    const nama = wadah.dataset.nama || 'foto_pekerjaan[]';
    const cap = wadah.dataset.cap || '';
    const galeri = wadah.querySelector('[data-galeri]');
    const tombol = wadah.querySelector('[data-tombol-tambah]');
    const pemilihan = [...wadah.querySelectorAll('[data-pemilih]')]; // Kamera dan Galeri
    const hitung = wadah.querySelector('[data-hitung]');
    const galat = wadah.querySelector('[data-galat-foto]');
    const infoHapus = wadah.querySelector('[data-info-hapus]');
    const urungkan = wadah.querySelector('[data-urungkan]');
    if (!window.DataTransfer) return; // peramban lama: input file biasa tetap berfungsi
    pemilihan.forEach((p) => p.removeAttribute('name'));

    const hapusLama = () => [...galeri.querySelectorAll('[data-hapus-lama]')];
    const jumlah = () => galeri.querySelectorAll('[data-foto-baru]').length + hapusLama().filter((c) => !c.checked).length;
    const perbarui = () => {
        const n = jumlah();
        hitung.textContent = maks === 1 ? (n ? 'Foto sudah diambil.' : 'Belum ada foto.') : `${n} dari ${maks} foto`;
        tombol.classList.toggle('hidden', n >= maks);
        // Foto lama yang ditandai hapus bisa dikembalikan selama masih ada tempat.
        const adaDihapus = hapusLama().some((c) => c.checked);
        infoHapus?.classList.toggle('hidden', !adaDihapus);
        infoHapus?.classList.toggle('flex', adaDihapus);
        urungkan?.classList.toggle('hidden', n >= maks);
    };
    const fokusAmbil = () => tombol.querySelector('input').focus();

    // Foto yang sudah terkirim: kotak centang "Hapus foto ini" diganti tombol "Hapus foto".
    galeri.querySelectorAll('[data-foto-lama]').forEach((kartu) => {
        const cek = kartu.querySelector('[data-hapus-lama]');
        cek.closest('label').classList.add('hidden');
        const hapus = tombolHapus();
        hapus.addEventListener('click', () => { cek.checked = true; kartu.classList.add('hidden'); perbarui(); fokusAmbil(); });
        kartu.append(hapus);
        if (cek.checked) kartu.classList.add('hidden');
    });
    urungkan?.addEventListener('click', () => {
        hapusLama().filter((c) => c.checked).forEach((c) => {
            if (jumlah() >= maks) return;
            c.checked = false;
            c.closest('[data-foto-lama]').classList.remove('hidden');
        });
        perbarui();
    });

    pemilihan.forEach((pemilih) => pemilih.addEventListener('change', async () => {
        tampilGalat(galat, '');
        for (const asli of [...pemilih.files]) {
            if (jumlah() >= maks) break;
            const file = await kompresFoto(asli, cap);

            const kartu = document.createElement('div');
            kartu.dataset.fotoBaru = '';
            kartu.className = 'overflow-hidden rounded-xl border border-garis bg-white';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = `${cap || 'Foto'} (baru)`;
            img.className = 'aspect-[4/3] w-full object-cover';
            const batal = tombolHapus();
            batal.addEventListener('click', () => { kartu.remove(); perbarui(); fokusAmbil(); });
            const input = document.createElement('input');
            input.type = 'file';
            input.name = nama;
            input.hidden = true;
            isiInputFile(input, file);

            kartu.append(img, batal, input);
            galeri.insertBefore(kartu, tombol);
        }
        pemilih.value = '';
        perbarui();
    }));

    galeri.addEventListener('change', (e) => {
        if (e.target.matches('[data-hapus-lama]')) perbarui();
    });
    perbarui();
});

// Pilihan yang langsung dikirim saat diganti (mis. pilih kelas pada halaman cetak kartu perawatan).
// data-kosongkan="nama_isian": isian itu dikosongkan dulu, mis. kelas dikosongkan saat gedung diganti.
// Pada isian ketik (mis. gedung dengan daftar pilihan), formulir dikirim saat pilihan dipilih atau isian ditinggalkan.
document.querySelectorAll('select[data-kirim-otomatis], input[data-kirim-otomatis]').forEach((pilihan) => {
    pilihan.addEventListener('change', () => {
        const kosongkan = pilihan.dataset.kosongkan && pilihan.form.elements[pilihan.dataset.kosongkan];
        if (kosongkan) kosongkan.value = '';
        pilihan.form.requestSubmit();
    });
});

// Halaman cetak kartu terpilih: "Pilih semua", jumlah yang dipilih, dan batas sekali cetak (data-maks).
document.querySelectorAll('[data-pilih-cetak]').forEach((form) => {
    const semua = form.querySelector('[data-pilih-semua]');
    const item = [...form.querySelectorAll('[data-pilih-item]')];
    const info = form.querySelector('[data-jumlah-pilih]');
    const satuan = form.dataset.satuan || 'unit';
    const maks = Number(form.dataset.maks) || Infinity;
    const perbarui = () => {
        const n = item.filter((c) => c.checked).length;
        semua.checked = n === item.length;
        semua.indeterminate = n > 0 && n < item.length;
        info.textContent = `${n} dari ${item.length} ${satuan} dipilih` + (n > maks ? ` — paling banyak ${maks} sekali cetak` : '');
        info.classList.toggle('text-red-700', n > maks);
    };
    semua.addEventListener('change', () => { item.forEach((c) => { c.checked = semua.checked; }); perbarui(); });
    item.forEach((c) => c.addEventListener('change', perbarui));
    form.addEventListener('submit', (e) => {
        const n = item.filter((c) => c.checked).length;
        if (n === 0) { e.preventDefault(); info.textContent = `Pilih minimal satu ${satuan}.`; }
        else if (n > maks) { e.preventDefault(); info.textContent = `Paling banyak ${maks} ${satuan} sekali cetak.`; }
    });
    perbarui();
});

// Isian tanggal berurutan bulan/tanggal/tahun (mm/dd/yyyy). Format isian tanggal bawaan peramban
// mengikuti bahasa perangkat dan tidak bisa diubah, jadi ditampilkan isian teks; nilai yang dikirim
// tetap dari isian tanggal asli (yyyy-mm-dd). Tombol kalender membuka pemilih tanggal bawaan.
document.querySelectorAll('input[type=date][data-bulan-dulu]').forEach((asli) => {
    const dua = (n) => String(n).padStart(2, '0');
    const keTeks = (v) => (v ? `${v.slice(5, 7)}/${v.slice(8, 10)}/${v.slice(0, 4)}` : '');

    const wadah = document.createElement('div');
    wadah.className = 'relative';
    asli.parentNode.insertBefore(wadah, asli);

    const teks = document.createElement('input');
    teks.type = 'text';
    teks.id = asli.id + '-teks';
    teks.className = asli.className + ' pr-11';
    teks.placeholder = 'bb/hh/tttt';
    teks.inputMode = 'numeric';
    teks.autocomplete = 'off';
    teks.maxLength = 10;
    teks.required = asli.required;
    teks.setAttribute('aria-describedby', asli.id + '-format');
    teks.value = keTeks(asli.value);

    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'absolute inset-y-0 right-0 grid w-11 place-items-center text-redup hover:text-hijau-tua';
    tombol.setAttribute('aria-label', 'Buka kalender');
    tombol.innerHTML = '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>';

    const format = document.createElement('span');
    format.id = asli.id + '-format';
    format.className = 'sr-only';
    format.textContent = 'Format bulan/tanggal/tahun';

    // Isian asli tetap ada (untuk dikirim dan membuka kalender), tetapi tidak terlihat.
    asli.tabIndex = -1;
    asli.setAttribute('aria-hidden', 'true');
    asli.className = 'pointer-events-none absolute bottom-0 left-0 size-px opacity-0';

    wadah.append(teks, tombol, asli, format);
    const label = document.querySelector(`label[for="${asli.id}"]`);
    if (label) label.htmlFor = teks.id;

    const sinkronDariTeks = () => {
        const angka = teks.value.replace(/\D/g, '').slice(0, 8);
        const m = angka.match(/^(\d{2})(\d{2})(\d{4})$/);
        let nilai = '';
        if (m) {
            const [, bb, hh, tttt] = m;
            const d = new Date(+tttt, +bb - 1, +hh);
            if (d.getMonth() === +bb - 1 && d.getDate() === +hh) nilai = `${tttt}-${dua(bb)}-${dua(hh)}`;
        }
        asli.value = nilai;
        teks.setCustomValidity(teks.value && !nilai ? 'Isi tanggal dengan format bulan/tanggal/tahun, mis. 11/27/2026.' : '');
    };

    teks.addEventListener('input', (e) => {
        if (e.inputType && e.inputType.startsWith('delete')) return sinkronDariTeks();
        const angka = teks.value.replace(/\D/g, '').slice(0, 8);
        teks.value = [angka.slice(0, 2), angka.slice(2, 4), angka.slice(4)].filter(Boolean).join('/');
        sinkronDariTeks();
    });
    const sinkronDariAsli = () => {
        teks.value = keTeks(asli.value);
        teks.setCustomValidity('');
    };
    asli.addEventListener('input', sinkronDariAsli);
    asli.addEventListener('change', sinkronDariAsli);
    tombol.addEventListener('click', () => {
        try { asli.showPicker(); } catch (e) { teks.focus(); }
    });
});
