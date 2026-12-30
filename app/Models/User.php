<?php

namespace App\Models;

use App\Support\CustomerIdentity;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role_akses',
        'alamat',
        'no_hp',
        'foto_profil',
        'jenis_kelamin',
        'tanggal_lahir',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
        ];
    }

    public function getFotoProfilUrlAttribute(): ?string
    {
        if (!$this->foto_profil) {
            return null;
        }

        $disk = config('filesystems.uploads_disk', 'public');
        $driver = config(
            'filesystems.disks.'.$disk.'.driver',
            'local'
        );
        $prefix = 'storage/app/public/';
        $path = ltrim($this->foto_profil, '/');

        if ($driver === 's3') {
            if (! str_starts_with($path, $prefix)) {
                $path = $prefix.$path;
            }
        } elseif (str_starts_with($path, $prefix)) {
            $path = substr($path, strlen($prefix));
        }

        return Storage::disk($disk)->url($path);
    }

    public function setNamaAttribute(mixed $value): void
    {
        $this->attributes['nama'] = CustomerIdentity::normalizeName($value);
    }

    public function setEmailAttribute(mixed $value): void
    {
        $this->attributes['email'] = CustomerIdentity::normalizeEmail($value);
    }

    public function setNoHpAttribute(mixed $value): void
    {
        $this->attributes['no_hp'] = CustomerIdentity::normalizePhone($value);
    }

    public function pesanan()
    {
        return $this->hasMany(
            Pesanan::class,
            'id_user',
            'id_user'
        );
    }

    public function alamatPengiriman()
    {
        return $this->hasMany(
            AlamatPengiriman::class,
            'id_user',
            'id_user'
        );
    }
}
