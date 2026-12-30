@extends('admin.layouts.app')

@section('title', 'Manajemen Pengiriman | StepUp')
@section('page-heading', 'Manajemen Pengiriman')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Pengiriman</h4>
        <p class="text-muted mb-0">
            Kelola pesanan COD aktif dan pesanan yang sudah lunas untuk diproses atau dikirim.
        </p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Total Pengiriman Aktif</small>
                    <i class="bi bi-truck text-secondary"></i>
                </div>
                <h3 class="fw-bold mt-2">{{ number_format($summary->total_pengiriman) }}</h3>
                <small class="text-muted">COD aktif atau pembayaran lunas</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Perlu Diproses</small>
                    <i class="bi bi-box-seam text-secondary"></i>
                </div>
                <h3 class="fw-bold mt-2">{{ number_format($summary->perlu_diproses) }}</h3>
                <small class="text-muted">Menunggu pengiriman</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Sedang Dikirim</small>
                    <i class="bi bi-box2-heart text-secondary"></i>
                </div>
                <h3 class="fw-bold mt-2">{{ number_format($summary->sedang_dikirim) }}</h3>
                <small class="text-muted">Dalam perjalanan ke pelanggan</small>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Daftar Pengiriman</h5>
                <small class="text-muted">
                    {{ $pesanan->total() }} pesanan memenuhi syarat pengiriman.
                </small>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.shipping.index') }}" class="row g-2 mb-4">
            <div class="col-md-6">
                <label for="shippingSearch" class="form-label small fw-semibold">
                    Cari pesanan atau pelanggan
                </label>
                <input
                    id="shippingSearch"
                    type="search"
                    name="search"
                    class="form-control"
                    placeholder="Nomor pesanan, Midtrans ID, atau nama..."
                    value="{{ request('search') }}"
                >
            </div>
            <div class="col-md-3">
                <label for="shippingStatusFilter" class="form-label small fw-semibold">
                    Status Pengiriman
                </label>
                <select id="shippingStatusFilter" name="status" class="form-select">
                    <option value="">Semua status aktif</option>
                    <option value="Diproses" @selected(request('status') === 'Diproses')>
                        Diproses
                    </option>
                    <option value="Dikirim" @selected(request('status') === 'Dikirim')>
                        Dikirim
                    </option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-dark flex-fill">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
                <a href="{{ route('admin.shipping.index') }}" class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Pesanan</th>
                        <th>Nama Penerima / Pelanggan</th>
                        <th>Tanggal Pesanan</th>
                        <th>Total Pembayaran</th>
                        <th>Kurir</th>
                        <th>Nomor Resi</th>
                        <th>Status Pengiriman</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pesanan as $item)
                        <tr>
                            <td>
                                <strong>#SU-{{ str_pad($item->id_pesanan, 6, '0', STR_PAD_LEFT) }}</strong>
                                @if($item->midtrans_order_id)
                                    <div class="small text-muted">{{ $item->midtrans_order_id }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold">
                                    {{ $item->user->nama ?? 'Pelanggan tidak ditemukan' }}
                                </span>
                                <div class="small text-muted">
                                    {{ $item->user->no_hp ?? 'Nomor telepon belum tersedia' }}
                                </div>
                            </td>
                            <td>
                                {{ $item->tgl_pesanan
                                    ? $item->tgl_pesanan->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                                    : '-' }}
                            </td>
                            <td class="fw-semibold">
                                Rp{{ number_format($item->total_harga, 0, ',', '.') }}
                            </td>
                            <td>{{ $item->kurir ?: 'Belum tersedia' }}</td>
                            <td>{{ $item->resi ?: 'Belum tersedia' }}</td>
                            <td>
                                @if($item->status_pengiriman === 'Dikirim')
                                    <span class="badge bg-primary">Dikirim</span>
                                @else
                                    <span class="badge bg-secondary">Diproses</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.shipping.show', $item->id_pesanan) }}"
                                    class="btn btn-sm btn-outline-dark"
                                >
                                    Kelola Pengiriman
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-truck fs-2 d-block mb-2"></i>
                                Tidak ada pesanan yang memenuhi syarat pengiriman aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
            <small class="text-muted">
                Menampilkan {{ $pesanan->firstItem() ?? 0 }}–{{ $pesanan->lastItem() ?? 0 }}
                dari {{ $pesanan->total() }} pengiriman.
            </small>
            {{ $pesanan->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

<div class="alert alert-light border mt-3 mb-0 small text-muted">
    Nama dan nomor telepon diambil dari profil pelanggan saat ini. Tanggal dan catatan pengiriman
    belum tersimpan dalam skema database.
</div>

@endsection
