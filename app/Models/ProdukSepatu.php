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

        $path = ltrim($this->gambar, '/');

        // Pertahankan struktur folder lama di Supabase.
        if (!str_starts_with($path, 'storage/app/public/')) {
            $path = 'storage/app/public/' . $path;
        }

        return Storage::disk(
            config('filesystems.uploads_disk', 's3')
        )->url($path);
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
