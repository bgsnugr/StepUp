
@extends('admin.layouts.app')

@section('title', 'Detail Pesanan | StepUp')
@section('page-heading', 'Detail Pesanan')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Detail Pesanan</h4>
        <p class="text-muted mb-0">
            Informasi lengkap transaksi pelanggan StepUp.
        </p>
    </div>

</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-3">

    {{-- Informasi pesanan --}}
    <div class="col-lg-8">

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">

                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <small class="text-muted">Order ID</small>
                        <h5 class="fw-bold mt-1">
                            #SU-{{ str_pad($pesanan->id_pesanan, 6, '0', STR_PAD_LEFT) }}
                        </h5>
                        <small class="text-muted">
                            {{ $pesanan->tgl_pesanan
                                ? $pesanan->tgl_pesanan->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                                : '-' }}
                        </small>
                    </div>

                    <span class="badge bg-secondary">
                        {{ $pesanan->status_pengiriman }}
                    </span>
                </div>

                <hr>

                <h6 class="fw-bold mb-3">Produk yang Dipesan</h6>

                <div class="table-responsive">
                    <table class="table align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th>Ukuran</th>
                                <th>Warna</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($pesanan->detailPesanan as $detail)

                                <tr>
                                    <td>
                                        <strong>
                                            {{ $detail->produk->nama_sepatu ?? 'Produk tidak ditemukan' }}
                                        </strong>
                                        <div class="small text-muted">
                                            {{ $detail->produk->merk->nama_merk ?? '-' }}
                                        </div>
                                    </td>

                                    <td>{{ $detail->ukuran ?? '-' }}</td>
                                    <td>{{ $detail->warna ?? '-' }}</td>

                                    <td>
                                        Rp{{ number_format($detail->harga_satuan, 0, ',', '.') }}
                                    </td>

                                    <td>{{ $detail->jumlah }}</td>

                                    <td class="fw-semibold">
                                        Rp{{ number_format($detail->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Detail produk tidak ditemukan.
                                    </td>
                                </tr>

                            @endforelse
                        </tbody>

                    </table>
                </div>

                <div class="d-flex justify-content-end">
                    <div style="min-width: 250px;">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total pembayaran</span>
                            <strong>
                                Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}
                            </strong>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Alamat pengiriman --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Informasi Pengiriman</h6>

                <p class="text-muted mb-1">Alamat penerima</p>
                <p class="mb-3">
                    {{ $pesanan->alamat_pengiriman ?: 'Alamat belum tersedia.' }}
                </p>

                <hr>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <small class="text-muted">Kurir</small>
                        <p class="fw-semibold mb-0">{{ $pesanan->kurir ?: 'Belum tersedia' }}</p>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted">Nomor Resi</small>
                        <p class="fw-semibold mb-0">{{ $pesanan->resi ?: 'Belum tersedia' }}</p>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted">Status Pengiriman</small>
                        <p class="fw-semibold mb-0">{{ $pesanan->status_pengiriman }}</p>
                    </div>
                </div>

                @if(
                    $pesanan->status_bayar === 'Lunas' &&
                    $pesanan->status_pengiriman === 'Dikirim' &&
                    filled($pesanan->resi)
                )
                    <form
                        action="{{ route('admin.orders.shipping.update', $pesanan->id_pesanan) }}"
                        method="POST"
                        onsubmit="return confirm('Tandai pesanan ini sebagai Selesai?');"
                    >
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="resi" value="{{ $pesanan->resi }}">
                        <input type="hidden" name="status_pengiriman" value="Selesai">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle me-1"></i> Tandai Selesai
                        </button>
                    </form>
                @endif

                @if($pesanan->status_pengiriman === 'Dibatalkan')
                    <div class="alert alert-danger mb-0">
                        Pesanan dibatalkan dan tidak dapat dikirim.
                    </div>
                @elseif(
                    $pesanan->status_bayar === 'Lunas' ||
                    ($pesanan->metode_bayar === 'cod' && $pesanan->status_bayar === 'Pending')
                )
                    @if(in_array($pesanan->status_pengiriman, ['Diproses', 'Dikirim'], true))
                        <a
                            href="{{ route('admin.shipping.show', $pesanan->id_pesanan) }}"
                            class="btn btn-outline-dark"
                        >
                            <i class="bi bi-truck me-1"></i> Buka Manajemen Pengiriman
                        </a>
                    @endif
                @else
                    <div class="alert alert-warning mb-0">
                        Pengiriman belum dapat diproses karena status pembayaran belum memenuhi syarat.
                    </div>
                @endif
            </div>
        </div>

    {{-- Informasi pelanggan dan pembayaran --}}
    <div class="col-lg-4">

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">

                <h6 class="fw-bold mb-3">Detail Pelanggan</h6>

                <div class="mb-3">
                    <small class="text-muted">Nama pelanggan</small>
                    <div class="fw-semibold">
                        {{ $pesanan->user->nama ?? 'Pelanggan tidak ditemukan' }}
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted">Email</small>
                    <div>
                        {{ $pesanan->user->email ?? '-' }}
                    </div>
                </div>

                <div>
                    <small class="text-muted">Nomor HP</small>
                    <div>
                        {{ $pesanan->user->no_hp ?? '-' }}
                    </div>
                </div>

            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <h6 class="fw-bold mb-1">Informasi Pembayaran</h6>

                <div class="mb-3">
                    <small class="text-muted">Status pembayaran</small>
                    <div class="mt-1">
                        @if($pesanan->status_bayar === 'Lunas')
                            <span class="badge bg-success">Lunas</span>
                        @elseif($pesanan->status_bayar === 'Pending')
                            <span class="badge bg-warning text-dark">Pending</span>
                        @elseif($pesanan->status_bayar === 'Perlu Pemeriksaan')
                            <span class="badge bg-info text-dark">Perlu Pemeriksaan</span>
                        @else
                            <span class="badge bg-danger">
                                {{ $pesanan->status_bayar }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted">Metode pembayaran</small>
                    <div class="fw-semibold">
                        {{ ucfirst(str_replace('_', ' ', $pesanan->midtrans_payment_type ?? $pesanan->metode_bayar ?? '-')) }}
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted">Midtrans Order ID</small>
                    <div class="small">
                        {{ $pesanan->midtrans_order_id ?? 'Tidak menggunakan Midtrans' }}
                    </div>
                </div>

                @if(
                    $pesanan->metode_bayar === 'cod' &&
                    $pesanan->status_bayar === 'Pending' &&
                    $pesanan->status_pengiriman !== 'Dibatalkan'
                )
                    <form
                        method="POST"
                        action="{{ route('admin.orders.cod-payment.confirm', $pesanan->id_pesanan) }}"
                        onsubmit="return confirm('Konfirmasi bahwa uang COD untuk pesanan ini sudah diterima?');"
                    >
                        @csrf
                        <button type="submit" class="btn btn-dark w-100">
                            <i class="bi bi-cash-coin me-1"></i>
                            Konfirmasi Pembayaran COD
                        </button>
                    </form>
                @endif

                <div class="mb-3">
                    <small class="text-muted">Waktu pembayaran</small>
                    <div class="small">
                        {{ $pesanan->paid_at
                            ? $pesanan->paid_at->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                            : 'Belum tersedia' }}
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>

@endsection