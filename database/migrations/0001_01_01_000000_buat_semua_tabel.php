<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Seluruh struktur tabel aplikasi dalam satu file.
 *
 * Urutan pembuatan mengikuti ketergantungan foreign key:
 *   1. Tabel bawaan Laravel (cache, antrean job)
 *   2. Data master: unit, kelompok rotasi, vendor, pengguna, gedung, ruang, aset
 *   3. Perbaikan: laporan kerusakan, riwayat status, kartu hasil perbaikan
 *   4. Perawatan AC: jadwal, pembagian vendor, usulan kelompok (SM), kartu hasil perawatan
 *   5. Dipakai bersama kartu perbaikan dan perawatan: material, pemeriksaan, foto kegiatan
 *
 * Untuk menambah kolom baru, buat migrasi baru (lihat README.md, bagian "Menambah kolom baru").
 */
return new class extends Migration
{
    public function up(): void
    {
        // ===== 1. Tabel bawaan Laravel =====
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedSmallInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('connection');
            $table->string('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();

            $table->index(['connection', 'queue', 'failed_at']);
        });

        // ===== 2. Data master =====

        // Jurusan atau unit kerja pengguna peralatan.
        Schema::create('unit', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->string('jenis', 20)->default('unit'); // jurusan / unit
            $table->timestamps();
        });

        // Empat kelompok rotasi perawatan AC; tiap kelompok dirawat tiap 4 bulan.
        Schema::create('kelompok_rotasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('nomor')->unique();
            $table->string('nama', 50);
            $table->unsignedTinyInteger('bulan_mulai'); // 1-4 (Jan-Apr)
            $table->timestamps();
        });

        Schema::create('vendor', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('jenis_layanan', 20); // perawatan / perbaikan / keduanya
            $table->boolean('khusus_lab')->default(false); // vendor perawatan khusus gedung lab/bengkel
            $table->string('no_hp', 20)->nullable();
            $table->string('alamat')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username', 50)->unique();
            $table->string('email')->nullable()->unique();
            $table->string('peran', 20)->index();
            $table->string('jabatan', 100)->nullable();
            // Unit asal untuk peran pelapor; perusahaan untuk akun vendor.
            $table->foreignId('unit_id')->nullable()->constrained('unit')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendor')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('gedung', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique(); // dipakai pada kode aset, mis. AC-TIK-003
            $table->string('nama', 100);
            $table->foreignId('unit_id')->nullable()->constrained('unit')->nullOnDelete();
            $table->foreignId('kelompok_rotasi_id')->nullable()->constrained('kelompok_rotasi')->nullOnDelete();
            $table->boolean('is_lab')->default(false); // gedung lab/bengkel ditangani vendor khusus
            $table->timestamps();
        });

        Schema::create('ruang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gedung_id')->constrained('gedung')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->string('lantai', 20)->nullable();
            $table->timestamps();
        });

        // AC, peralatan laboratorium/bengkel, dan peralatan penunjang.
        Schema::create('aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aset', 30)->unique(); // dibuat sistem, mis. AC-TIK-003
            $table->string('kategori', 20)->index(); // ac / lab_bengkel / penunjang
            $table->string('nama', 150);
            $table->foreignId('ruang_id')->constrained('ruang')->restrictOnDelete();
            $table->string('jenis', 30)->nullable(); // Split, Standing, VRV, ...
            $table->string('kapasitas', 20)->nullable(); // 1 PK, 2 PK, ...
            $table->string('merek', 50)->nullable();
            $table->string('no_inventaris', 50)->nullable(); // belum ada pada data mitra
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // ===== 3. Perbaikan =====

        // Formulir Laporan Kerusakan (FM-Polnes-11-02-03/R3).
        Schema::create('laporan_kerusakan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal');
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->foreignId('pelapor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('unit')->nullOnDelete();
            $table->string('tingkat_kerusakan', 10); // ringan / sedang / berat
            $table->text('jenis_kerusakan');
            $table->string('foto')->nullable();

            $table->string('status', 15)->default('dilaporkan');

            // Pengesahan Wakil Direktur (tanpa penolakan).
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();

            // Penugasan vendor dan slot pengerjaan (earliest-fit).
            $table->foreignId('vendor_id')->nullable()->constrained('vendor')->nullOnDelete();
            $table->timestamp('ditugaskan_at')->nullable();
            $table->dateTime('jadwal_mulai')->nullable();
            $table->dateTime('jadwal_selesai')->nullable();

            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // Jejak setiap perubahan status laporan: tahap, pelaku, waktu.
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_kerusakan_id')->constrained('laporan_kerusakan')->cascadeOnDelete();
            $table->string('status', 15);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // Kartu Laporan Hasil Perbaikan (FM-Polnes-11-02-03/R3), satu per laporan kerusakan.
        Schema::create('kartu_perbaikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_kerusakan_id')->unique()->constrained('laporan_kerusakan')->cascadeOnDelete();
            $table->text('uraian_pekerjaan');
            $table->string('nama_teknisi', 100); // teknisi dari vendor
            $table->date('tanggal_pengerjaan');
            $table->unsignedBigInteger('total_biaya')->default(0);
            $table->unsignedTinyInteger('putaran')->default(1); // naik setiap kartu dikirim ulang
            $table->timestamp('dikirim_at')->nullable();
            $table->timestamps();
        });

        // ===== 4. Perawatan AC =====

        // Periode perawatan AC bulanan: satu kelompok rotasi per bulan.
        Schema::create('jadwal_perawatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->foreignId('kelompok_rotasi_id')->constrained('kelompok_rotasi')->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'bulan']);
        });

        // Pembagian gedung ke vendor pada satu periode.
        Schema::create('pembagian_vendor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_perawatan_id')->constrained('jadwal_perawatan')->cascadeOnDelete();
            $table->foreignId('gedung_id')->constrained('gedung')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendor')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['jadwal_perawatan_id', 'gedung_id']);
        });

        // Hasil skema SM keseimbangan beban jadwal: usulan kelompok rotasi tiap gedung.
        Schema::create('usulan_kelompok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gedung_id')->unique()->constrained('gedung')->cascadeOnDelete();
            $table->foreignId('kelompok_rotasi_id')->constrained('kelompok_rotasi')->restrictOnDelete();
            $table->string('sumber', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // Kartu Laporan Hasil Perawatan (FM-Polnes-11-02-01/R3), satu per unit AC per periode.
        Schema::create('kartu_perawatan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->foreignId('jadwal_perawatan_id')->constrained('jadwal_perawatan')->restrictOnDelete();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendor')->restrictOnDelete();
            $table->date('tanggal');
            $table->text('uraian_pekerjaan')->nullable();
            $table->string('kegiatan', 60)->nullable(); // judul singkat di bawah foto, mis. "Cleaning"
            $table->string('nama_teknisi', 100);
            $table->unsignedBigInteger('total_biaya')->default(0);
            $table->string('status', 15)->default('diperiksa'); // diperiksa / dikembalikan / selesai
            $table->unsignedTinyInteger('putaran')->default(1);
            $table->timestamps();

            $table->unique(['jadwal_perawatan_id', 'aset_id']);
        });

        // ===== 5. Dipakai bersama kartu perbaikan dan perawatan =====

        // Material / suku cadang pada kartu hasil perbaikan maupun perawatan.
        Schema::create('material', function (Blueprint $table) {
            $table->id();
            $table->morphs('kartu'); // kartu_type: perbaikan / perawatan
            $table->string('nama', 150);
            $table->string('kode', 50)->nullable(); // No. Inventaris / Kode Alat pada formulir
            $table->unsignedBigInteger('harga')->default(0);
            $table->timestamps();
        });

        // Paraf pemeriksaan berjenjang: 1 pejabat jurusan/unit, 2 Teknisi UPA.PP, 3 Ka. UPA.PP.
        Schema::create('pemeriksaan', function (Blueprint $table) {
            $table->id();
            $table->morphs('kartu');
            $table->unsignedTinyInteger('putaran')->default(1);
            $table->unsignedTinyInteger('tingkat');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama', 100);
            $table->string('jabatan', 100);
            $table->string('keputusan', 15); // setuju / dikembalikan
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // Foto dokumentasi kartu: banyak foto pekerjaan (urutan 1..10) dan satu foto kartu riwayat.
        Schema::create('foto_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->morphs('kartu');
            $table->string('jenis', 20)->default('pekerjaan'); // pekerjaan / kartu_riwayat
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('path');
            $table->timestamps();

            $table->index(['kartu_type', 'kartu_id', 'jenis', 'urutan']);
        });
    }

    public function down(): void
    {
        foreach ([
            'foto_kegiatan', 'pemeriksaan', 'material',
            'kartu_perawatan', 'usulan_kelompok', 'pembagian_vendor', 'jadwal_perawatan',
            'kartu_perbaikan', 'riwayat_status', 'laporan_kerusakan',
            'aset', 'ruang', 'gedung',
            'sessions', 'password_reset_tokens', 'users',
            'vendor', 'kelompok_rotasi', 'unit',
            'failed_jobs', 'job_batches', 'jobs', 'cache_locks', 'cache',
        ] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
