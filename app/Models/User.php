<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'peran', 'jabatan', 'aktif', 'unit_id', 'vendor_id',
    ];

    protected $hidden = ['password', 'kata_sandi_terlihat', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'peran' => Peran::class,
            'aktif' => 'boolean',
        ];
    }

    /**
     * Kata sandi disimpan sebagai hash untuk masuk. Setiap kali kata sandi baru diisi (oleh Admin UPA,
     * lewat Akun saya, atau seeder), salinannya juga disimpan terenkripsi agar dapat dilihat Admin UPA.
     */
    protected function password(): Attribute
    {
        return Attribute::make(set: function ($nilai) {
            if ($nilai === null || Hash::isHashed($nilai)) {
                return ['password' => $nilai];
            }

            return ['password' => Hash::make($nilai), 'kata_sandi_terlihat' => Crypt::encryptString($nilai)];
        });
    }

    /** Kata sandi yang dapat dibaca Admin UPA; null bila belum tercatat atau APP_KEY sudah berganti. */
    protected function kataSandiTerlihat(): Attribute
    {
        return Attribute::make(get: function ($nilai) {
            if (! $nilai) {
                return null;
            }
            try {
                return Crypt::decryptString($nilai);
            } catch (DecryptException) {
                return null;
            }
        });
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Alasan pengguna tidak boleh memakai aplikasi saat ini, atau null bila boleh.
     * Akun vendor ikut terkunci bila vendornya nonaktif atau di luar masa kontrak.
     */
    public function alasanTidakBolehMasuk(): ?string
    {
        if (! $this->aktif) {
            return 'Akun ini sudah dinonaktifkan. Hubungi Admin UPA.';
        }

        if ($this->peran === Peran::Vendor && $this->vendor && ($alasan = $this->vendor->alasanTidakBerlaku())) {
            return $alasan.' Hubungi Admin UPA.';
        }

        return null;
    }

    /** Apakah pengguna memiliki salah satu peran yang disebutkan. */
    public function punyaPeran(Peran|string ...$peran): bool
    {
        foreach ($peran as $p) {
            if ($this->peran === ($p instanceof Peran ? $p : Peran::from($p))) {
                return true;
            }
        }

        return false;
    }
}
