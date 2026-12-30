<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderHistoryController extends Controller
{
    /**
     * Menampilkan seluruh riwayat pesanan pelanggan.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Pesanan::with('detailPesanan.produk')
            ->where('id_user', $user->id_user)
            ->latest('tgl_pesanan');

        // Filter berdasarkan status pengiriman.
        if ($request->filled('status')) {
            $query->where(
                'status_pengiriman',
                $request->status
            );
        }

        // Filter berdasarkan status pembayaran.
        if ($request->filled('pembayaran')) {
            $query->where(
                'status_bayar',
                $request->pembayaran
            );
        }

        $pesanan = $query->paginate(10)->withQueryString();

        return view('customer.orders.index', compact(
            'pesanan'
        ));
    }

    /**
     * Menampilkan detail pesanan pelanggan.
     */
    public function show($id)
    {
        $pesanan = Pesanan::with([
            'detailPesanan.produk.merk',
            'user',
        ])
            ->where('id_user', Auth::user()->id_user)
            ->where('id_pesanan', $id)
            ->firstOrFail();

        return view('customer.orders.show', compact(
            'pesanan'
        ));
    }
}