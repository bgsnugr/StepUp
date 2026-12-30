<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProdukSepatu extends Model
{
    protected $table = 'produk_sepatu';

    protected $primaryKey = 'id_produk';

    protected $fillable = [
        'id_merk',
        'id_admin',
        'nama_sepatu',
        'ukuran',
        'warna',
        'harga',
        'stok',
        'slug',
        'deskripsi',
        'gambar',
    ];

    public function getGambarUrlAttribute()
    {
        if (!$this->gambar) {
            return null;
        }

        $disk = config('filesystems.uploads_disk', 'public');
        $driver = config(
            'filesystems.disks.'.$disk.'.driver',
            'local'
        );
        $prefix = 'storage/app/public/';
        $path = ltrim($this->gambar, '/');

        if ($driver === 's3') {
            if (! str_starts_with($path, $prefix)) {
                $path = $prefix.$path;
            }
        } elseif (str_starts_with($path, $prefix)) {
            $path = substr($path, strlen($prefix));
        }

        return Storage::disk($disk)->url($path);
    }

    public function merk()
    {
        return $this->belongsTo(Merk::class, 'id_merk', 'id_merk');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function detailPesanan()
    {
        return $this->hasMany(
            DetailPesanan::class,
            'id_produk',
            'id_produk'
        );
    }
}
