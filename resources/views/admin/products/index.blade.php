@extends('admin.layouts.app')

@section('title', 'Manajemen Produk | StepUp')
@section('page-heading', 'Manajemen Produk')

@push('styles')
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f8f8f8;
            color: #222;
            font-family: Arial, sans-serif;
            font-size: 13px;
        }

        .sidebar {
            width: 245px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #fff;
            border-right: 1px solid #eaeaea;
            padding: 22px 15px;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .brand {
            padding: 0 10px 23px;
            border-bottom: 1px solid #eee;
        }

        .brand-name {
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .brand-name span {
            color: #dc3545;
        }

        .brand-subtitle {
            font-size: 9px;
            letter-spacing: 1.5px;
            color: #777;
            margin-top: 3px;
        }

        .sidebar-label {
            font-size: 9px;
            color: #999;
            margin: 23px 10px 9px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 10px;
            margin-bottom: 4px;
            border-radius: 5px;
            color: #555;
            text-decoration: none;
            font-size: 12px;
        }

        .sidebar-link i {
            font-size: 15px;
        }

        .sidebar-link.active {
            background: #171717;
            color: #fff;
        }

        .sidebar-link:not(.active):hover {
            background: #f2f2f2;
            color: #111;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .logout-button {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 11px;
            background: transparent;
            border: none;
            color: #555;
            padding: 11px 10px;
            font-size: 12px;
            text-align: left;
        }

        .logout-button:hover {
            color: #dc3545;
        }

        .sidebar-note {
            border-top: 1px solid #eee;
            padding: 14px 10px 0;
            margin-top: 12px;
            color: #999;
            font-size: 10px;
        }

        .main-content {
            margin-left: 245px;
            min-height: 100vh;
        }

        .topbar {
            height: 65px;
            background: #fff;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
        }

        .page-title {
            font-size: 17px;
            font-weight: 600;
            margin: 0;
        }

        .admin-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #171717;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }

        .admin-name {
            font-size: 11px;
            font-weight: 600;
        }

        .admin-role {
            font-size: 10px;
            color: #888;
        }

        .content {
            padding: 27px 30px;
        }

        .heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .heading h2 {
            font-size: 21px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .heading p {
            color: #888;
            font-size: 11px;
            margin: 0;
        }

        .panel {
            background: #fff;
            border: 1px solid #ededed;
            border-radius: 7px;
            padding: 20px;
        }

        .summary-card {
            height: 100%;
            padding: 17px;
            border: 1px solid #ededed;
            border-radius: 7px;
            background: #fff;
        }

        .summary-card__label {
            color: #888;
            font-size: 11px;
        }

        .summary-card__value {
            margin: 9px 0 3px;
            color: #222;
            font-size: 24px;
            font-weight: 700;
        }

        .summary-card__note {
            color: #999;
            font-size: 10px;
        }

        .stock-status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }

        .stock-status--available {
            background: #e8f5ec;
            color: #238348;
        }

        .stock-status--low {
            background: #fff4df;
            color: #a56a00;
        }

        .stock-status--out {
            background: #fdeaea;
            color: #c0392b;
        }

        .search-input {
            font-size: 12px;
            min-height: 38px;
        }

        .table {
            font-size: 11px;
            white-space: nowrap;
            margin-bottom: 0;
        }

        .table thead th {
            color: #888;
            font-weight: 500;
            border-bottom: 1px solid #eee;
            padding: 13px 10px;
        }

        .table tbody td {
            padding: 12px 10px;
            border-bottom: 1px solid #f1f1f1;
            vertical-align: middle;
        }

        .product-image {
            width: 48px;
            height: 48px;
            object-fit: contain;
            background: #f7f7f7;
            border-radius: 5px;
            padding: 3px;
        }

        .empty-image {
            width: 48px;
            height: 48px;
            background: #f5f5f5;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aaa;
        }

        .action-btn {
            width: 29px;
            height: 29px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            border: 1px solid #e5e5e5;
            background: white;
            color: #555;
            text-decoration: none;
        }

        .action-btn:hover {
            background: #f3f3f3;
            color: #111;
        }

        .delete-btn {
            color: #dc3545;
        }

        .empty-state {
            text-align: center;
            color: #999;
            padding: 35px 10px !important;
        }

        .footer {
            padding: 20px 0 5px;
            color: #999;
            font-size: 9px;
            display: flex;
            justify-content: space-between;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 65px;
                padding: 15px 7px;
            }

            .brand {
                padding: 5px 0 18px;
                text-align: center;
            }

            .brand-name {
                font-size: 14px;
            }

            .brand-subtitle,
            .sidebar-label,
            .sidebar-link span,
            .logout-button span,
            .sidebar-note {
                display: none;
            }

            .sidebar-link,
            .logout-button {
                justify-content: center;
                padding: 12px 5px;
            }

            .main-content {
                margin-left: 65px;
            }

            .topbar {
                padding: 0 15px;
            }

            .content {
                padding: 20px 12px;
            }

            .heading {
                align-items: flex-start;
                flex-wrap: wrap;
            }
        }
    </style>
@endpush

@section('content')

    <div class="heading">
        <div>
            <h2>Daftar Produk</h2>
            <p>Kelola katalog produk dan persediaan sepatu StepUp.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.brands.index') }}" class="btn btn-outline-dark btn-sm px-3 py-2">
                <i class="bi bi-tags me-1"></i> Manajemen Merek
            </a>
            <a href="{{ route('admin.stocks.index') }}" class="btn btn-outline-dark btn-sm px-3 py-2">
                <i class="bi bi-boxes me-1"></i> Manajemen Stok
            </a>
            <a href="{{ route('admin.products.create') }}" class="btn btn-dark btn-sm px-3 py-2">
                <i class="bi bi-plus-lg me-1"></i> Tambah Produk
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="summary-card">
                <div class="d-flex justify-content-between">
                    <span class="summary-card__label">Total Produk</span>
                    <i class="bi bi-box-seam text-secondary"></i>
                </div>
                <div class="summary-card__value">{{ number_format($summary->total_produk) }}</div>
                <div class="summary-card__note">Semua produk di katalog</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="summary-card">
                <div class="d-flex justify-content-between">
                    <span class="summary-card__label">Produk Tersedia</span>
                    <i class="bi bi-check-circle text-secondary"></i>
                </div>
                <div class="summary-card__value">{{ number_format($summary->produk_tersedia) }}</div>
                <div class="summary-card__note">Stok lebih dari 0 unit</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="summary-card">
                <div class="d-flex justify-content-between">
                    <span class="summary-card__label">Stok Menipis</span>
                    <i class="bi bi-exclamation-circle text-secondary"></i>
                </div>
                <div class="summary-card__value">{{ number_format($summary->stok_menipis) }}</div>
                <div class="summary-card__note">Stok 1–5 unit</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="summary-card">
                <div class="d-flex justify-content-between">
                    <span class="summary-card__label">Stok Habis</span>
                    <i class="bi bi-x-circle text-secondary"></i>
                </div>
                <div class="summary-card__value">{{ number_format($summary->stok_habis) }}</div>
                <div class="summary-card__note">Stok 0 unit</div>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show small">
            <strong>Filter produk tidak valid.</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show small">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show small">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="panel">

        <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 mb-4 align-items-end">
            <div class="col-md-3">
                <label for="productSearch" class="form-label small fw-semibold">Cari Produk</label>
                <input type="text" name="search" id="productSearch" class="form-control search-input"
                    placeholder="Cari nama produk..." value="{{ request('search') }}">
            </div>

            <div class="col-md-2">
                <label for="productBrand" class="form-label small fw-semibold">Merek</label>
                <select name="brand" id="productBrand" class="form-select search-input">
                    <option value="">Semua merek</option>
                    @foreach($merks as $merk)
                        <option value="{{ $merk->id_merk }}" @selected(request('brand') == $merk->id_merk)>
                            {{ $merk->nama_merk }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label for="productStatus" class="form-label small fw-semibold">Status Stok</label>
                <select name="status" id="productStatus" class="form-select search-input">
                    <option value="">Semua status</option>
                    <option value="available" @selected(request('status') === 'available')>Tersedia</option>
                    <option value="low" @selected(request('status') === 'low')>Menipis</option>
                    <option value="out" @selected(request('status') === 'out')>Habis</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="productSort" class="form-label small fw-semibold">Urutkan</label>
                <select name="sort" id="productSort" class="form-select search-input">
                    <option value="latest" @selected($sort === 'latest')>Terbaru</option>
                    <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Harga terendah</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Harga tertinggi</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm flex-fill">Terapkan</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Foto</th>
                        <th>Nama Produk</th>
                        <th>Merek</th>
                        <th>Ukuran</th>
                        <th>Warna</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status Stok</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($products as $index => $product)
                        <tr>
                            <td>
                                {{ $products->firstItem() + $index }}
                            </td>

                            <td>
                                @if($product->gambar)
                                    <img src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($product->gambar) }}" alt="{{ $product->nama_sepatu }}"
                                        class="product-image">
                                @else
                                    <div class="empty-image" aria-label="Foto belum tersedia">
                                        <i class="bi bi-image"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $product->nama_sepatu }}</td>
                            <td>{{ $product->merk->nama_merk ?? '-' }}</td>
                            <td>{{ $product->ukuran }}</td>
                            <td>{{ $product->warna }}</td>
                            <td>Rp{{ number_format($product->harga, 0, ',', '.') }}</td>
                            <td>{{ number_format($product->stok, 0, ',', '.') }}</td>
                            <td>
                                @if($product->stok > 5)
                                    <span class="stock-status stock-status--available">Tersedia</span>
                                @elseif($product->stok > 0)
                                    <span class="stock-status stock-status--low">Menipis</span>
                                @else
                                    <span class="stock-status stock-status--out">Habis</span>
                                @endif
                            </td>

                            <td class="text-center">
                                <a href="{{ route('admin.products.edit', $product->id_produk) }}" class="action-btn"
                                    title="Edit produk">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form action="{{ route('admin.products.destroy', $product->id_produk) }}" method="POST"
                                    class="d-inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="action-btn delete-btn" title="Hapus produk">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty-state">
                                <i class="bi bi-box-seam fs-3 d-block mb-2"></i>
                                Belum ada produk yang tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
            <small class="text-secondary">
                Menampilkan {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}
                dari {{ $products->total() }} produk.
            </small>

            {{ $products->links('pagination::bootstrap-5') }}
        </div>

    </div>

    <footer class="footer">
        <span>© {{ date('Y') }} StepUp. Seluruh hak dilindungi.</span>
        <span>Administrator Workspace</span>
    </footer>

@endsection