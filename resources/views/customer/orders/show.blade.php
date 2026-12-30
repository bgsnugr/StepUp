
@extends('layouts.customer')

@section('title', 'Detail Pesanan - StepUp')

@push('styles')
<style>
    .detail-page {
        background: #fafafa;
        min-height: 500px;
        padding: 40px 0 60px;
    }

    .detail-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 7px;
        padding: 24px;
        margin-bottom: 20px;
    }

    .section-title {
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 18px;
    }

    .info-label {
        color: #777;
        font-size: 12px;
        margin-bottom: 5px;
    }

    .info-value {
        font-size: 14px;
        font-weight: 600;
    }

    .product-image {
        width: 85px;
        height: 85px;
        object-fit: cover;
        border: 1px solid #eee;
        border-radius: 5px;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-success {
        background: #d1e7dd;
        color: #0f5132;
    }

    .status-warning {
        background: #fff3cd;
        color: #856404;
    }

    .status-danger {
        background: #f8d7da;
        color: #842029;
    }

    .status-info {
        background: #cff4fc;
        color: #055160;
    }

    .btn-stepup {
        background: #171717;
        color: #fff;
        border-radius: 4px;
        padding: 10px 18px;
        font-size: 13px;
        text-decoration: none;
        border: none;
    }

    .btn-stepup:hover {
        background: #333;
        color: #fff;
    }

    .product-name {
        font-weight: 600;
        font-size: 14px;
    }

    .product-description {
        font-size: 12px;
        color: #777;
        margin-top: 5px;
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 13px;
    }

    .total-final {
        font-weight: 700;
        font-size: 16px;
        border-top: 1px solid #ddd;
        padding-top: 15px;
        margin-top: 15px;
    }
</style>
@endpush

@section('content')
<div class="detail-page">
    <div class="container">

        {{-- HEADER --}}
        <div class="mb-4">
            <a href="{{ route('account.orders') }}"
                class="text-decoration-none text-secondary small">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Riwayat Pesanan
            </a>

            <h4 class="fw-bold mt-3 mb-1">Detail Pesanan</h4>
            <p class="text-secondary small mb-0">
                Informasi lengkap transaksi pembelianmu di StepUp.
            </p>
        </div>

        {{-- INFORMASI PESANAN --}}
        <div class="detail-card">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <div class="info-label">Nomor Pesanan</div>
                    <h5 class="fw-bold mb-1">
                        #{{ $pesanan->id_pesanan }}
                    </h5>

                    <div class="text-secondary small">
                        {{ $pesanan->tgl_pesanan
                            ? $pesanan->tgl_pesanan->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                            : '-' }}
                    </div>
                </div>

                <div class="text-md-end">
                    <div class="info-label">Total Pembayaran</div>
                    <h5 class="fw-bold mb-0">
                        Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}
                    </h5>
                </div>
            </div>

            <hr>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="info-label mb-2">Status Pembayaran</div>

                    @php
                        $bayar = strtolower($pesanan->status_bayar ?? '');
                    @endphp

                    <span class="status-badge
                        {{ $bayar == 'lunas' ? 'status-success' :
                            (in_array($bayar, ['gagal', 'dibatalkan']) ? 'status-danger' : 'status-warning') }}">
                        {{ $pesanan->status_bayar ?? 'Pending' }}
                    </span>
                </div>

                <div class="col-md-4">
                    <div class="info-label mb-2">Status Pengiriman</div>

                    @php
                        $kirim = strtolower($pesanan->status_pengiriman ?? '');
                    @endphp

                    <span class="status-badge
                        {{ $kirim == 'selesai' ? 'status-success' :
                            (in_array($kirim, ['dibatalkan', 'gagal']) ? 'status-danger' :
                            ($kirim == 'dikirim' ? 'status-info' : 'status-warning')) }}">
                        {{ $pesanan->status_pengiriman ?? '-' }}
                    </span>
                </div>

                <div class="col-md-4">
                    <div class="info-label mb-2">Metode Pembayaran</div>
                    <div class="info-value">
                        {{ ucfirst(str_replace('_', ' ', $pesanan->metode_bayar ?? '-')) }}
                    </div>
                </div>
            </div>

            @if($pesanan->resi)
                <hr>

                <div>
                    <div class="info-label">Nomor Resi Pengiriman</div>
                    <div class="info-value">
                        {{ $pesanan->resi }}
                    </div>
                </div>
            @endif
        </div>

        {{-- DAFTAR PRODUK --}}
        <div class="detail-card">
            <h5 class="section-title">Produk yang Dibeli</h5>

            @foreach($pesanan->detailPesanan as $detail)
                <div class="d-flex flex-wrap align-items-center gap-3 py-3
                    {{ !$loop->last ? 'border-bottom' : '' }}">

                    @if($detail->produk && $detail->produk->gambar)
                        <img
                            src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($detail->produk->gambar) }}"
                            alt="{{ $detail->produk->nama_sepatu }}"
                            class="product-image">
                    @else
                        <div class="product-image d-flex align-items-center
                            justify-content-center bg-light">
                            <i class="bi bi-image text-secondary fs-3"></i>
                        </div>
                    @endif

                    <div class="flex-grow-1">
                        <div class="product-name">
                            {{ $detail->produk->nama_sepatu ?? 'Produk tidak tersedia' }}
                        </div>

                        <div class="product-description">
                            Merek:
                            {{ $detail->produk->merk->nama_merk ?? '-' }}
                        </div>

                        <div class="product-description">
                            Ukuran: {{ $detail->ukuran ?? '-' }}
                            <span class="mx-1">|</span>
                            Warna: {{ $detail->warna ?? '-' }}
                        </div>

                        <div class="product-description">
                            Jumlah: {{ $detail->jumlah }}
                        </div>
                    </div>

                    <div class="text-end">
                        <div class="info-label">Subtotal</div>
                        <div class="fw-bold small">
                            Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                        </div>
                    </div>

                </div>
            @endforeach
        </div>

        <div class="row g-3">

            {{-- ALAMAT PENGIRIMAN --}}
            <div class="col-lg-7">
                <div class="detail-card h-100">
                    <h5 class="section-title">
                        <i class="bi bi-geo-alt me-2"></i>
                        Alamat Pengiriman
                    </h5>

                    @if($pesanan->alamat_pengiriman)
                        <p class="small mb-0" style="line-height: 1.8;">
                            {{ $pesanan->alamat_pengiriman }}
                        </p>
                    @else
                        <p class="text-secondary small mb-0">
                            Informasi alamat pengiriman tidak tersedia.
                        </p>
                    @endif
                </div>
            </div>

            {{-- RINCIAN PEMBAYARAN --}}
            <div class="col-lg-5">
                <div class="detail-card h-100">
                    <h5 class="section-title">
                        Rincian Pembayaran
                    </h5>

                    <div class="total-row">
                        <span class="text-secondary">Jumlah jenis produk</span>
                        <span>
                            {{ $pesanan->detailPesanan->count() }} jenis
                        </span>
                    </div>

                    <div class="total-row">
                        <span class="text-secondary">Total item</span>
                        <span>
                            {{ $pesanan->detailPesanan->sum('jumlah') }} item
                        </span>
                    </div>

                    <div class="total-row total-final">
                        <span>Total Pembayaran</span>
                        <span>
                            Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

        </div>

        {{-- TOMBOL PEMBAYARAN / KEMBALI --}}
        <div class="mt-3 d-flex gap-2 flex-wrap">
            @if (
                $pesanan->metode_bayar !== 'cod' &&
                $pesanan->status_bayar === 'Pending' &&
                $pesanan->status_pengiriman === 'Diproses'
            )
                <form action="{{ route('checkout.pay', $pesanan->id_pesanan) }}"
                    method="POST">
                    @csrf
                    <button type="submit" class="btn-stepup">
                        <i class="bi bi-credit-card me-1"></i>
                        Bayar Sekarang
                    </button>
                </form>
            @endif

            <a href="{{ route('account.orders') }}" class="btn-stepup">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Riwayat Pesanan
            </a>
        </div>

    </div>
</div>
@endsection
