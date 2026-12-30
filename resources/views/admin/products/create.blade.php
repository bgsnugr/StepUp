
@extends('admin.layouts.app')

@section('title', 'Tambah Produk | StepUp')
@section('page-heading', 'Tambah Produk')

@push('styles')
<style>
        * { box-sizing: border-box; }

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
            background: white;
            border-right: 1px solid #eaeaea;
            padding: 22px 15px;
            display: flex;
            flex-direction: column;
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

        .brand-name span { color: #dc3545; }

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

        .sidebar-link i { font-size: 15px; }

        .sidebar-link.active {
            background: #171717;
            color: white;
        }

        .sidebar-link:not(.active):hover {
            background: #f2f2f2;
            color: #111;
        }

        .sidebar-bottom { margin-top: auto; }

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
            background: white;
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

        .admin-name { font-size: 11px; font-weight: 600; }
        .admin-role { font-size: 10px; color: #888; }

        .content { padding: 27px 30px; }

        .heading { margin-bottom: 22px; }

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
            background: white;
            border: 1px solid #ededed;
            border-radius: 7px;
            padding: 24px;
        }

        .form-label {
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-control, .form-select {
            font-size: 12px;
            min-height: 39px;
        }

        textarea.form-control { min-height: 110px; }

        .form-text {
            font-size: 10px;
            color: #999;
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

            .brand-name { font-size: 14px; }

            .brand-subtitle,
            .sidebar-label,
            .sidebar-link span,
            .logout-button span,
            .sidebar-note {
                display: none;
            }

            .sidebar-link, .logout-button {
                justify-content: center;
                padding: 12px 5px;
            }

            .main-content { margin-left: 65px; }
            .topbar { padding: 0 15px; }
            .content { padding: 20px 12px; }
        }
    </style>
@endpush

@section('content')

        <div class="heading">
            <h2>Tambah Produk</h2>
            <p>Masukkan informasi produk sepatu baru ke dalam katalog StepUp.</p>
        </div>

        <div class="panel">

            @if($errors->any())
                <div class="alert alert-danger small">
                    <strong>Periksa kembali data berikut:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <div class="col-12">
                        <h5 class="fw-semibold mb-0">Informasi Produk</h5>
                    </div>

                    <div class="col-md-6">
                        <label for="nama_sepatu" class="form-label">Nama Produk *</label>
                        <input
                            type="text"
                            name="nama_sepatu"
                            id="nama_sepatu"
                            class="form-control"
                            placeholder="Contoh: Nike Air Max"
                            value="{{ old('nama_sepatu') }}"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="id_merk" class="form-label">Merek *</label>
                        <select name="id_merk" id="id_merk" class="form-select" required>
                            <option value="">Pilih merek</option>
                            @foreach($merks as $merk)
                                <option value="{{ $merk->id_merk }}"
                                    {{ old('id_merk') == $merk->id_merk ? 'selected' : '' }}>
                                    {{ $merk->nama_merk }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="ukuran" class="form-label">Ukuran *</label>
                        <input
                            type="text"
                            name="ukuran"
                            id="ukuran"
                            class="form-control"
                            placeholder="Contoh: 38-42 EU"
                            value="{{ old('ukuran') }}"
                            maxlength="10"
                            required
                        >
                        <div class="form-text">Masukkan format ukuran seperti produk yang sudah ada.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="warna" class="form-label">Warna *</label>
                        <input
                            type="text"
                            name="warna"
                            id="warna"
                            class="form-control"
                            placeholder="Contoh: Black, White"
                            value="{{ old('warna') }}"
                            maxlength="50"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="harga" class="form-label">Harga Jual (Rp) *</label>
                        <input
                            type="number"
                            name="harga"
                            id="harga"
                            class="form-control"
                            placeholder="Contoh: 1500000"
                            value="{{ old('harga') }}"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="stok" class="form-label">Jumlah Stok *</label>
                        <input
                            type="number"
                            name="stok"
                            id="stok"
                            class="form-control"
                            placeholder="Contoh: 10"
                            value="{{ old('stok') }}"
                            min="0"
                            max="999999"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <label for="deskripsi" class="form-label">Deskripsi Produk</label>
                        <textarea
                            name="deskripsi"
                            id="deskripsi"
                            class="form-control"
                            placeholder="Tuliskan deskripsi produk..."
                        >{{ old('deskripsi') }}</textarea>
                    </div>

                    <div class="col-12">
                        <hr class="my-2">
                        <h5 class="fw-semibold">Foto Produk Utama</h5>
                        <label for="gambar" class="form-label">Pilih foto utama *</label>
                        <input
                            type="file"
                            name="gambar"
                            id="gambar"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.webp"
                            data-image-preview-input
                            data-image-preview-target="#new-product-image-preview"
                            required
                        >
                        <div class="form-text">
                            Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                        </div>
                        <img
                            id="new-product-image-preview"
                            class="img-thumbnail mt-3 d-none"
                            style="width: 150px; height: 130px; object-fit: contain;"
                            alt="Preview foto produk"
                        >
                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.products.index') }}"
                       class="btn btn-outline-secondary btn-sm px-4">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-dark btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i>
                        Simpan Produk
                    </button>
                </div>

            </form>
        </div>

        <footer class="footer">
            <span>© {{ date('Y') }} StepUp. Seluruh hak dilindungi.</span>
            <span>Administrator Workspace</span>
        </footer>

@endsection

@push('scripts')
    <script src="{{ asset('js/admin-product-image-preview.js') }}"></script>
@endpush
