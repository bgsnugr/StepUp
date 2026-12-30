
@extends('admin.layouts.app')

@section('title', 'Manajemen Pesanan | StepUp')
@section('page-heading', 'Manajemen Pesanan')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Pesanan</h4>
        <p class="text-muted mb-0">
            Pantau pembayaran dan kelola seluruh pesanan pelanggan StepUp.
        </p>
    </div>
</div>

{{-- Ringkasan pesanan --}}
<div class="row g-3 mb-4">

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Total Pesanan</small>
                    <i class="bi bi-receipt text-secondary"></i>
                </div>
                <h3 class="fw-bold mt-2">{{ number_format($summary->total_pesanan) }}</h3>
                <small class="text-muted">Seluruh pesanan</small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Menunggu Pembayaran</small>
                    <i class="bi bi-hourglass-split text-secondary"></i>
                </div>
                <h3 class="fw-bold mt-2">{{ number_format($summary->menunggu_pembayaran) }}</h3>
                <small class="text-muted">Belum lunas</small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Perlu Diproses</small>
                    <i class="bi bi-box-seam text-secondary"></i>
                </div>
                <h3 class="fw-bold mt-2">{{ number_format($summary->perlu_diproses) }}</h3>
                <small class="text-muted">COD atau Lunas, siap diproses</small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Selesai</small>
                    <i class="bi bi-check-circle text-secondary"></i>
                </div>
                <h3 class="fw-bold mt-2">{{ number_format($summary->selesai) }}</h3>
                <small class="text-muted">Pengiriman selesai</small>
            </div>
        </div>
    </div>

</div>

{{-- Daftar pesanan --}}
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-1">Daftar Pesanan</h5>
                <small class="text-muted">
                    Menampilkan {{ $pesanan->total() }} pesanan.
                </small>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('admin.orders.index') }}"
              class="row g-2 mb-4">

            @if($errors->any())
                <div class="col-12">
                    <div class="alert alert-danger mb-2" role="alert">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="col-md-4 col-xl-2">
                <label for="orderStatusFilter" class="form-label small fw-semibold">Status Pesanan</label>
                <select id="orderStatusFilter" name="order_status" class="form-select">
                    <option value="">Semua pesanan</option>
                    <option value="pending" @selected(request('order_status') === 'pending')>
                        Menunggu pembayaran
                    </option>
                    <option value="processing" @selected(request('order_status') === 'processing')>
                        Diproses
                    </option>
                    <option value="shipped" @selected(request('order_status') === 'shipped')>
                        Dikirim
                    </option>
                    <option value="completed" @selected(request('order_status') === 'completed')>
                        Selesai
                    </option>
                    <option value="cancelled" @selected(request('order_status') === 'cancelled')>
                        Dibatalkan
                    </option>
                </select>
            </div>

            <div class="col-md-4 col-xl-2">
                <label for="orderNumberSearch" class="form-label small fw-semibold">Nomor Pesanan</label>
                <input
                    type="text"
                    id="orderNumberSearch"
                    name="order_number"
                    class="form-control"
                    placeholder="ID atau Midtrans ID"
                    value="{{ request('order_number') }}">
            </div>

            <div class="col-md-4 col-xl-2">
                <label for="customerSearch" class="form-label small fw-semibold">Nama Pelanggan</label>
                <input
                    type="text"
                    id="customerSearch"
                    name="customer"
                    class="form-control"
                    placeholder="Cari pelanggan..."
                    value="{{ request('customer') }}">
            </div>

            <div class="col-md-4 col-xl-2">
                <label for="orderDate" class="form-label small fw-semibold">Tanggal Pesanan</label>
                <input
                    type="date"
                    id="orderDate"
                    name="date"
                    class="form-control"
                    value="{{ request('date') }}">
            </div>

            <div class="col-md-4 col-xl-2">
                <label for="paymentStatus" class="form-label small fw-semibold">Status Pembayaran</label>
                <select id="paymentStatus" name="payment" class="form-select">
                    <option value="">Semua pembayaran</option>
                    <option value="Pending" @selected(request('payment') === 'Pending')>
                        Pending
                    </option>
                    <option value="Lunas" @selected(request('payment') === 'Lunas')>
                        Lunas
                    </option>
                    <option value="Gagal" @selected(request('payment') === 'Gagal')>
                        Gagal
                    </option>
                    <option value="Perlu Pemeriksaan"
                        @selected(request('payment') === 'Perlu Pemeriksaan')>
                        Perlu Pemeriksaan
                    </option>
                </select>
            </div>

            <div class="col-md-4 col-xl-2">
                <label for="shippingStatus" class="form-label small fw-semibold">Status Pengiriman</label>
                <select id="shippingStatus" name="shipping" class="form-select">
                    <option value="">Semua pengiriman</option>
                    <option value="Diproses" @selected(request('shipping', request('status')) === 'Diproses')>
                        Diproses
                    </option>
                    <option value="Dikirim" @selected(request('shipping', request('status')) === 'Dikirim')>
                        Dikirim
                    </option>
                    <option value="Selesai" @selected(request('shipping', request('status')) === 'Selesai')>
                        Selesai
                    </option>
                    <option value="Dibatalkan" @selected(request('shipping', request('status')) === 'Dibatalkan')>
                        Dibatalkan
                    </option>
                </select>
            </div>

            <div class="col-12 d-flex gap-2 justify-content-end">
                <button type="submit" class="btn btn-dark flex-fill">
                    <i class="bi bi-search"></i> Cari
                </button>

                <a href="{{ route('admin.orders.index') }}"
                   class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>

        </form>

        {{-- Tabel --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Order ID</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status Pesanan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($pesanan as $item)

                        @php
                            $produkPertama = $item->detailPesanan->first();
                            $jumlahProduk = $item->detail_pesanan_count;
                        @endphp

                        <tr>
                            <td>
                                <strong>
                                    #SU-{{ str_pad($item->id_pesanan, 6, '0', STR_PAD_LEFT) }}
                                </strong>

                                @if($item->midtrans_order_id)
                                    <div class="small text-muted">
                                        {{ $item->midtrans_order_id }}
                                    </div>
                                @endif
                            </td>

                            <td>
                                <strong>
                                    {{ $item->user->nama ?? 'Pelanggan tidak ditemukan' }}
                                </strong>
                                <div class="small text-muted">
                                    {{ $item->user->email ?? '-' }}
                                </div>
                            </td>

                            <td>
                                {{ $item->tgl_pesanan
                                    ? $item->tgl_pesanan->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                                    : '-' }}
                            </td>

                            <td>
                                @if($produkPertama)
                                    <strong>
                                        {{ $produkPertama->produk->nama_sepatu ?? 'Produk tidak ditemukan' }}
                                    </strong>
                                    <div class="small text-muted">
                                        {{ $produkPertama->jumlah }} pasang
                                        @if($jumlahProduk > 1)
                                            + {{ $jumlahProduk - 1 }} produk lainnya
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">Tidak ada detail</span>
                                @endif
                            </td>

                            <td class="fw-semibold">
                                Rp{{ number_format($item->total_harga, 0, ',', '.') }}
                            </td>

                            <td>
                                @if($item->status_bayar === 'Lunas')
                                    <span class="badge bg-success">Lunas</span>
                                @elseif($item->status_bayar === 'Pending')
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @elseif($item->status_bayar === 'Perlu Pemeriksaan')
                                    <span class="badge bg-info text-dark">Perlu Pemeriksaan</span>
                                @else
                                    <span class="badge bg-danger">
                                        {{ $item->status_bayar }}
                                    </span>
                                @endif

                                <div class="small text-muted mt-1">
                                    {{ ucfirst(str_replace('_', ' ', $item->metode_bayar ?? '-')) }}
                                </div>
                            </td>

                            <td>
                                @if($item->status_pengiriman === 'Selesai')
                                    <span class="badge bg-success">Selesai</span>
                                @elseif($item->status_pengiriman === 'Dikirim')
                                    <span class="badge bg-primary">Dikirim</span>
                                @elseif($item->status_pengiriman === 'Dibatalkan')
                                    <span class="badge bg-danger">Dibatalkan</span>
                                @else
                                    <span class="badge bg-secondary">
                                        {{ $item->status_pengiriman }}
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                <a href="{{ route('admin.orders.show', $item->id_pesanan) }}"
                                   class="btn btn-sm btn-outline-dark">
                                    Detail
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada pesanan yang ditemukan.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <small class="text-muted">
                Menampilkan {{ $pesanan->firstItem() ?? 0 }}
                sampai {{ $pesanan->lastItem() ?? 0 }}
                dari {{ $pesanan->total() }} pesanan.
            </small>

            {{ $pesanan->links('pagination::bootstrap-5') }}
        </div>

    </div>
</div>

@endsection
