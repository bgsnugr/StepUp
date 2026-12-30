<?php

namespace App\Models;

use App\Support\CustomerIdentity;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
