<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Masa kontrak vendor. Di luar tanggal ini semua akun vendor tersebut tidak dapat masuk,
 * dan vendor tidak dapat dipilih untuk penugasan perbaikan maupun pembagian perawatan.
 * Kosong berarti tidak dibatasi (vendor lama sebelum kolom ini ada).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->date('kontrak_mulai')->nullable()->after('alamat');
            $table->date('kontrak_selesai')->nullable()->after('kontrak_mulai');
        });
    }

    public function down(): void
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->dropColumn(['kontrak_mulai', 'kontrak_selesai']);
        });
    }
};
