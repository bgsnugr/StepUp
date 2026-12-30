<?php

namespace App\Models;

use App\Casts\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    protected $fillable = [
        'id_user',
        'alamat_pengiriman',
        'tgl_pesanan',
        'total_harga',
        'status_pengiriman',
        'kurir',
        'resi',
        'metode_bayar',
        'status_bayar',
        'midtrans_order_id',
        'snap_token',
        'paid_at',
        'midtrans_payment_type',
    ];

    protected $casts = [
        'tgl_pesanan' => UtcDateTime::class,
        'total_harga' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    // Relasi ke tabel users
    public function user()
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
        );
    }

    // Relasi ke tabel detail_pesanan
    public function detailPesanan()
    {
        return $this->hasMany(
            DetailPesanan::class,
            'id_pesanan',
            'id_pesanan'
        );
    }
}
