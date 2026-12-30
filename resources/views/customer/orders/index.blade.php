@extends('layouts.customer')

@section('title', 'Riwayat Pesanan - StepUp')

@push('styles')
<style>
    .orders-page {
        background: #fafafa;
        min-height: 500px;
        padding: 40px 0 60px;
    }

    .orders-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 7px;
        padding: 25px;
    }

    .order-item {
        border: 1px solid #e5e5e5;
        border-radius: 6px;
        padding: 20px;
        margin-top: 16px;
    }

    .order-label {
        font-size: 12px;
        color: #777;
    }

    .order-value {
        font-size: 14px;
        font-weight: 600;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 11px;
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
        padding: 9px 16px;
        font-size: 13px;
        text-decoration: none;
        border: none;
    }

    .btn-stepup:hover {
        background: #333;
        color: #fff;
    }
</style>
@endpush

@section('content')
<div class="orders-page">
    <div class="container">

        <div class="mb-4">
            <h4 class="fw-bold mb-1">Riwayat Pesanan</h4>
            <p class="text-secondary small mb-0">
                Lihat dan pantau seluruh transaksi pembelianmu di StepUp.
            </p>
        </div>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="orders-card">

            {{-- FILTER PESANAN --}}
            <form action="{{ route('account.orders') }}" method="GET"
                class="row g-3 align-items-end mb-4">

                <div class="col-md-5">
                    <label class="form-label small fw-semibold">
                        Status Pengiriman
                    </label>

                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        @foreach(['Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'] as $status)
                            <option value="{{ $status }}"
                                {{ request('status') == $status ? 'selected' : '' }}>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label small fw-semibold">
                        Status Pembayaran
                    </label>

                    <select name="pembayaran" class="form-select">
                        <option value="">Semua Pembayaran</option>
                        @foreach(['Pending', 'Lunas', 'Gagal'] as $pembayaran)
                            <option value="{{ $pembayaran }}"
                                {{ request('pembayaran') == $pembayaran ? 'selected' : '' }}>
                                {{ $pembayaran }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn-stepup w-100">
                        Filter
                    </button>
                </div>
            </form>

            <hr>

            <div class="d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Daftar Pesanan</h5>
                <span class="text-secondary small">
                    {{ $pesanan->total() }} transaksi
                </span>
            </div>

            {{-- DAFTAR PESANAN --}}
            @forelse($pesanan as $order)
                <div class="order-item">

                    <div class="d-flex flex-wrap justify-content-between gap-3">

                        <div>
                            <div class="order-label mb-1">
                                Nomor Pesanan
                            </div>

                            <div class="order-value">
                                #{{ $order->id_pesanan }}
                            </div>
                        </div>

                        <div>
                            <div class="order-label mb-1">
                                Tanggal Pesanan
                            </div>

                            <div class="order-value">
                                {{ $order->tgl_pesanan
                                    ? $order->tgl_pesanan->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                                    : '-' }}
                            </div>
                        </div>

                        <div>
                            <div class="order-label mb-1">
                                Total Pembayaran
                            </div>

                            <div class="order-value">
                                Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                            </div>
                        </div>

                    </div>

                    <hr>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <div class="order-label mb-2">
                                Status Pembayaran
                            </div>

                            @php
                                $statusBayar = strtolower($order->status_bayar ?? '');
                            @endphp

                            <span class="status-badge
                                {{ $statusBayar == 'lunas' ? 'status-success' :
                                    (in_array($statusBayar, ['gagal', 'dibatalkan']) ? 'status-danger' : 'status-warning') }}">
                                {{ $order->status_bayar ?? 'Pending' }}
                            </span>
                        </div>

                        <div class="col-md-6">
                            <div class="order-label mb-2">
                                Status Pengiriman
                            </div>

                            @php
                                $statusKirim = strtolower($order->status_pengiriman ?? '');
                            @endphp

                            <span class="status-badge
                                {{ $statusKirim == 'selesai' ? 'status-success' :
                                    (in_array($statusKirim, ['dibatalkan', 'gagal']) ? 'status-danger' :
                                    ($statusKirim == 'dikirim' ? 'status-info' : 'status-warning')) }}">
                                {{ $order->status_pengiriman ?? '-' }}
                            </span>
                        </div>

                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">

                        <div class="text-secondary small">
                            {{ $order->detailPesanan->count() }} jenis produk
                        </div>

                        <div class="d-flex gap-2">
                            @if (
                                $order->metode_bayar !== 'cod' &&
                                $order->status_bayar === 'Pending' &&
                                $order->status_pengiriman === 'Diproses'
                            )
                                <form action="{{ route('checkout.pay', $order->id_pesanan) }}"
                                    method="POST">
                                    @csrf
                                    <button type="submit" class="btn-stepup">
                                        <i class="bi bi-credit-card me-1"></i>
                                        Bayar Sekarang
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('account.orders.show', $order->id_pesanan) }}"
                                class="btn-stepup">
                                Lihat Detail
                                <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>

                    </div>

                </div>

            @empty
                <div class="text-center py-5">
                    <i class="bi bi-receipt fs-1 text-secondary"></i>

                    <h6 class="fw-bold mt-3">
                        Belum Ada Pesanan
                    </h6>

                    <p class="text-secondary small">
                        Kamu belum memiliki transaksi pembelian di StepUp.
                    </p>

                    <a href="{{ route('products.index') }}" class="btn-stepup">
                        Mulai Belanja
                    </a>
                </div>
            @endforelse

            {{-- PAGINATION --}}
            @if($pesanan->hasPages())
                <div class="mt-4">
                    {{ $pesanan->links() }}
                </div>
            @endif

        </div>
    </div>
</div>
@endsection
