
@extends('admin.layouts.app')

@section('title', 'Manajemen Stok')
@section('page-heading', 'Manajemen Stok')

@push('styles')
<style>
    .stock-card {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 20px;
        height: 100%;
    }

    .stock-card .card-label {
        color: #777;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .stock-card .card-value {
        font-size: 25px;
        font-weight: 700;
        color: #222;
    }

    .stock-table th {
        background: #f8f9fa;
        color: #555;
        font-size: 12px;
        text-transform: uppercase;
        white-space: nowrap;
        padding: 15px;
    }

    .stock-table td {
        padding: 14px 15px;
        vertical-align: middle;
        font-size: 13px;
    }

    .product-image {
        width: 55px;
        height: 55px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #eee;
    }

    .stock-badge {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .stock-available {
        background: #d1fae5;
        color: #047857;
    }

    .stock-low {
        background: #fef3c7;
        color: #92400e;
    }

    .stock-empty {
        background: #fee2e2;
        color: #b91c1c;
    }

    .stock-input {
        width: 85px;
        text-align: center;
    }

    .filter-box {
        background: #fff;
        padding: 18px;
        border: 1px solid #e9ecef;
        border-radius: 12px;
    }

    .table-wrapper {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        overflow: hidden;
    }
</style>
@endpush

@section('content')

@php
    $totalProduk = \App\Models\ProdukSepatu::count();

    $stokHabis = \App\Models\ProdukSepatu::where('stok', 0)->count();

    $stokMenipis = \App\Models\ProdukSepatu::whereBetween('stok', [1, 5])->count();

    $stokTersedia = \App\Models\ProdukSepatu::where('stok', '>', 5)->count();
@endphp

<div class="container-fluid px-0">

    {{-- NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- RINGKASAN STOK --}}
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="stock-card">
                <div class="card-label">Total Produk</div>
                <div class="card-value">{{ $totalProduk }}</div>
                <small class="text-muted">Produk terdaftar</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stock-card">
                <div class="card-label">Stok Tersedia</div>
                <div class="card-value text-success">{{ $stokTersedia }}</div>
                <small class="text-muted">Stok lebih dari 5 unit</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stock-card">
                <div class="card-label">Stok Menipis</div>
                <div class="card-value text-warning">{{ $stokMenipis }}</div>
                <small class="text-muted">Stok 1–5 unit</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stock-card">
                <div class="card-label">Stok Habis</div>
                <div class="card-value text-danger">{{ $stokHabis }}</div>
                <small class="text-muted">Stok 0 unit</small>
            </div>
        </div>

    </div>

    {{-- FILTER DAN PENCARIAN --}}
    <div class="filter-box mb-4">

        <form action="{{ route('admin.stocks.index') }}" method="GET">

            <div class="row g-3 align-items-end">

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Cari Produk</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Masukkan nama sepatu..."
                        value="{{ request('search') }}"
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Merek</label>
                    <select name="brand" class="form-select">
                        <option value="">Semua Merek</option>

                        @foreach($merks as $merk)
                            <option
                                value="{{ $merk->id_merk }}"
                                {{ request('brand') == $merk->id_merk ? 'selected' : '' }}
                            >
                                {{ $merk->nama_merk }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status Stok</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="tersedia" {{ request('status') == 'tersedia' ? 'selected' : '' }}>
                            Tersedia
                        </option>
                        <option value="menipis" {{ request('status') == 'menipis' ? 'selected' : '' }}>
                            Menipis
                        </option>
                        <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>
                            Habis
                        </option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100">
                        Cari
                    </button>

                    <a href="{{ route('admin.stocks.index') }}"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>

            </div>

        </form>

    </div>

    {{-- TABEL PRODUK --}}
    <div class="table-wrapper">

        <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
            <div>
                <h6 class="fw-bold mb-1">Daftar Stok Produk</h6>
                <small class="text-muted">
                    Kelola jumlah persediaan sepatu StepUp.
                </small>
            </div>

            <span class="badge bg-dark">
                {{ $products->total() }} Produk
            </span>
        </div>

        <div class="table-responsive">

            <table class="table stock-table mb-0">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Produk</th>
                        <th>Merek</th>
                        <th>Harga</th>
                        <th>Stok Saat Ini</th>
                        <th>Status</th>
                        <th>Perbarui Stok</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($products as $index => $product)

                        <tr>

                            <td>
                                {{ $products->firstItem() + $index }}
                            </td>

                            <td>
                                <div class="d-flex align-items-center gap-3">

                                    @if($product->gambar)
                                        <img
                                            src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($product->gambar) }}"
                                            class="product-image"
                                            alt="{{ $product->nama_sepatu }}"
                                            onerror="this.style.display='none'"
                                        >
                                    @else
                                        <div class="product-image d-flex align-items-center justify-content-center bg-light">
                                            <span class="text-muted">-</span>
                                        </div>
                                    @endif

                                    <div>
                                        <div class="fw-semibold">
                                            {{ $product->nama_sepatu }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $product->ukuran }}
                                        </small>
                                    </div>

                                </div>
                            </td>

                            <td>
                                {{ $product->merk->nama_merk ?? '-' }}
                            </td>

                            <td>
                                Rp{{ number_format($product->harga, 0, ',', '.') }}
                            </td>

                            <td>
                                <strong>{{ $product->stok }}</strong> unit
                            </td>

                            <td>
                                @if($product->stok == 0)
                                    <span class="stock-badge stock-empty">
                                        Habis
                                    </span>
                                @elseif($product->stok <= 5)
                                    <span class="stock-badge stock-low">
                                        Menipis
                                    </span>
                                @else
                                    <span class="stock-badge stock-available">
                                        Tersedia
                                    </span>
                                @endif
                            </td>

                            <td>
                                <form
                                    action="{{ route('admin.stocks.update', $product->id_produk) }}"
                                    method="POST"
                                    class="d-flex align-items-center gap-2"
                                >

                                    @csrf
                                    @method('PUT')

                                    <input
                                        type="number"
                                        name="stok"
                                        class="form-control form-control-sm stock-input"
                                        min="0"
                                        max="999999"
                                        step="1"
                                        value="{{ $product->stok }}"
                                        required
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-dark"
                                        onclick="return confirm('Simpan perubahan stok produk ini?')"
                                    >
                                        Simpan
                                    </button>

                                </form>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    Tidak ada produk yang ditemukan.
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="p-3 border-top">
            {{ $products->links('pagination::bootstrap-5') }}
        </div>

    </div>

</div>

@endsection
