<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Salinan kata sandi yang dapat dibaca Admin UPA di Data › Pengguna.
 * Disimpan terenkripsi dengan APP_KEY; kata sandi untuk masuk tetap memakai kolom password (hash).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('kata_sandi_terlihat')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('kata_sandi_terlihat');
        });
    }
};
