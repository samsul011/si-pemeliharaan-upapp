<?php

namespace App\Providers;

use App\Models\KartuPerawatan;
use App\Models\KartuPerbaikan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama singkat untuk kolom kartu_type pada tabel material dan pemeriksaan.
        Relation::enforceMorphMap([
            'perbaikan' => KartuPerbaikan::class,
            'perawatan' => KartuPerawatan::class,
        ]);

        // Alamat halaman berbahasa Indonesia: /tambah dan /ubah.
        Route::resourceVerbs(['create' => 'tambah', 'edit' => 'ubah']);

        // Nama hari dan bulan dalam bahasa Indonesia.
        Carbon::setLocale(config('app.locale'));
    }
}
