<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pengolah foto dokumentasi (memakai ekstensi GD PHP).
 *   - simpan()     : foto diperkecil (sisi terpanjang 1600 px, JPEG) lalu disimpan di disk lokal.
 *   - untukCetak() : versi kecil (900 px) untuk PDF, dibuat sekali lalu dipakai ulang,
 *                    agar PDF per gedung tidak terlalu besar.
 *   - hapus()      : menghapus foto beserta versi cetaknya.
 * Bila GD tidak tersedia, foto disimpan apa adanya.
 */
class Gambar
{
    public const SISI_MAKS = 1600;

    public const SISI_CETAK = 900;

    public static function simpan(UploadedFile $file, string $folder): string
    {
        $path = $folder.'/'.Str::random(40).'.jpg';
        $data = self::perkecil((string) file_get_contents($file->getRealPath()), self::SISI_MAKS, 82, $file->getRealPath());

        if ($data === null) {
            return $file->store($folder);
        }

        Storage::put($path, $data);

        return $path;
    }

    public static function untukCetak(string $path): string
    {
        $cetak = preg_replace('/\.\w+$/', '', $path).'-cetak.jpg';
        if (! Storage::exists($cetak)) {
            $data = self::perkecil((string) Storage::get($path), self::SISI_CETAK, 72);
            if ($data === null) {
                return $path;
            }
            Storage::put($cetak, $data);
        }

        return $cetak;
    }

    public static function hapus(string $path): void
    {
        Storage::delete([$path, preg_replace('/\.\w+$/', '', $path).'-cetak.jpg']);
    }

    /** Isi file sebagai data URI, untuk disisipkan ke PDF. */
    public static function dataUri(string $path): string
    {
        $mime = Storage::mimeType($path) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode((string) Storage::get($path));
    }

    /** Perbandingan lebar : tinggi gambar (untuk mengatur ukuran tampil di PDF). */
    public static function rasio(string $path): float
    {
        $ukuran = @getimagesizefromstring((string) Storage::get($path));

        return $ukuran && $ukuran[1] > 0 ? $ukuran[0] / $ukuran[1] : 4 / 3;
    }

    /** Memperkecil gambar ke sisi terpanjang $sisi piksel, hasil JPEG; null bila GD tak bisa membacanya. */
    private static function perkecil(string $isi, int $sisi, int $mutu, ?string $fileAsli = null): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $src = @imagecreatefromstring($isi);
        if ($src === false) {
            return null;
        }

        // Foto ponsel sering menyimpan arah putar di data EXIF.
        if ($fileAsli && function_exists('exif_read_data')) {
            $orientasi = (@exif_read_data($fileAsli) ?: [])['Orientation'] ?? 1;
            $sudut = [3 => 180, 6 => -90, 8 => 90][$orientasi] ?? 0;
            if ($sudut !== 0) {
                $src = imagerotate($src, $sudut, 0);
            }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $skala = min(1, $sisi / max($w, $h));
        $baruW = max(1, (int) round($w * $skala));
        $baruH = max(1, (int) round($h * $skala));

        $dst = imagecreatetruecolor($baruW, $baruH);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // latar putih untuk PNG transparan
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $baruW, $baruH, $w, $h);

        ob_start();
        imagejpeg($dst, null, $mutu);

        return (string) ob_get_clean();
    }
}
