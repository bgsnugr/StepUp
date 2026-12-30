
@extends('admin.layouts.app')

@section('title', 'Dashboard Admin | StepUp')
@section('page-heading', 'Dashboard')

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
            transition: .2s;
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

        .period-label {
            border: 1px solid #e8e8e8;
            background: white;
            padding: 9px 12px;
            border-radius: 5px;
            font-size: 10px;
            color: #555;
        }

        .stat-card {
            background: white;
            border: 1px solid #ededed;
            border-radius: 7px;
            padding: 17px;
            height: 100%;
            min-height: 115px;
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-label {
            font-size: 10px;
            color: #888;
        }

        .stat-icon {
            font-size: 15px;
            color: #777;
        }

        .stat-value {
            font-size: 22px;
            font-weight: 700;
            margin: 0;
        }

        .stat-description {
            font-size: 9px;
            color: #999;
            margin-top: 6px;
        }

        .panel {
            background: #fff;
            border: 1px solid #ededed;
            border-radius: 7px;
            padding: 17px;
            height: 100%;
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 17px;
        }

        .panel-title {
            font-size: 13px;
            font-weight: 600;
            margin: 0;
        }

        .panel-subtitle {
            font-size: 10px;
            color: #999;
            margin-top: 5px;
        }

        .chart-container {
            position: relative;
            height: 235px;
            width: 100%;
        }

        .table {
            font-size: 10px;
            white-space: nowrap;
            margin-bottom: 0;
        }

        .table thead th {
            color: #888;
            font-weight: 500;
            border-bottom: 1px solid #eee;
            padding: 11px 8px;
        }

        .table tbody td {
            padding: 12px 8px;
            border-bottom: 1px solid #f1f1f1;
            vertical-align: middle;
        }

        .status {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 20px;
            font-size: 9px;
        }

        .status-lunas {
            background: #e8f5ec;
            color: #238348;
        }

        .status-pending {
            background: #fff4df;
            color: #a56a00;
        }

        .status-gagal {
            background: #fdeaea;
            color: #c0392b;
        }

        .status-proses {
            background: #fff4df;
            color: #a56a00;
        }

        .status-kirim {
            background: #e8f0ff;
            color: #3565b5;
        }

        .status-selesai {
            background: #e8f5ec;
            color: #238348;
        }

        .product-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #f1f1f1;
        }

        .product-image {
            width: 43px;
            height: 43px;
            border-radius: 5px;
            background: #f5f5f5;
            object-fit: contain;
            padding: 3px;
        }

        .product-name {
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .product-price {
            color: #999;
            font-size: 9px;
        }

        .product-sold {
            margin-left: auto;
            text-align: right;
            font-size: 12px;
            font-weight: 700;
        }

        .product-sold small {
            display: block;
            color: #999;
            font-size: 9px;
            font-weight: 400;
        }

        .empty-state {
            text-align: center;
            color: #999;
            padding: 25px 10px;
            font-size: 11px;
        }

        .footer {
            padding: 20px 0 5px;
            color: #999;
            font-size: 9px;
            display: flex;
            justify-content: space-between;
        }

        .dashboard-filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 8px;
        }

        .dashboard-filter-field label {
            display: block;
            margin-bottom: 4px;
            color: #777;
            font-size: 9px;
        }

        .dashboard-filter-field .form-control,
        .dashboard-filter-field .form-select {
            min-width: 125px;
            height: 34px;
            padding-top: 5px;
            padding-bottom: 5px;
            font-size: 10px;
        }

        .stat-description strong {
            color: #555;
            font-weight: 600;
        }

        .order-detail-link {
            display: inline-flex;
            width: 30px;
            height: 30px;
            align-items: center;
            justify-content: center;
            border: 1px solid #e8e8e8;
            border-radius: 5px;
            color: #444;
            text-decoration: none;
        }

        .order-detail-link:hover {
            background: #171717;
            color: #fff;
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
            }

            .content {
                padding: 22px 18px;
            }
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
                gap: 10px;
            }

            .heading h2 {
                font-size: 17px;
            }

            .stat-value {
                font-size: 17px;
            }

            .chart-container {
                height: 190px;
            }

            .panel-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .dashboard-filter-form {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')

            <!-- HEADING -->
            <div class="heading">
                <div>
                    <h2>Ringkasan bisnis</h2>
                    <p>Pantau penjualan dan operasional StepUp dalam satu tempat.</p>
                </div>

                <div class="period-label">
                    <i class="bi bi-calendar3 me-1"></i>
                    {{ now()->locale('id')->translatedFormat('F Y') }}
                </div>
            </div>


            <!-- STATISTIK -->
            <div class="row g-3 mb-4">

                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Total Pendapatan</span>
                            <i class="bi bi-wallet2 stat-icon"></i>
                        </div>

                        <h3 class="stat-value">
                            Rp{{ number_format($totalPendapatan, 0, ',', '.') }}
                        </h3>

                        <div class="stat-description">
                            Dari pesanan yang sudah dibayar
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Jumlah Pesanan</span>
                            <i class="bi bi-bag-check stat-icon"></i>
                        </div>

                        <h3 class="stat-value">
                            {{ number_format($totalPesanan, 0, ',', '.') }}
                        </h3>

                        <div class="stat-description">
                            Seluruh pesanan pelanggan
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Produk Terjual</span>
                            <i class="bi bi-box-seam stat-icon"></i>
                        </div>

                        <h3 class="stat-value">
                            {{ number_format($produkTerjual, 0, ',', '.') }}
                        </h3>

                        <div class="stat-description">
                            Unit dari pesanan lunas
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Produk Terlaris</span>
                            <i class="bi bi-trophy stat-icon"></i>
                        </div>

                        <h3 class="stat-value">
                            {{ number_format($produkTeratas->jumlah_terjual ?? 0, 0, ',', '.') }}
                            <small class="fs-6 text-muted">unit</small>
                        </h3>

                        <div class="stat-description">
                            {{ $produkTeratas->nama_sepatu ?? 'Belum ada produk terjual' }}
                        </div>
                    </div>
                </div>

            </div>


            <!-- GRAFIK PENJUALAN -->
            <div class="panel mb-4">
                <div class="panel-heading flex-wrap">
                    <div>
                        <h5 class="panel-title">Grafik Penjualan</h5>
                        <div class="panel-subtitle">
                            Pendapatan {{ $period === 'daily' ? 'harian' : 'bulanan' }}
                            dari {{ $startDate->locale('id')->translatedFormat('d M Y') }}
                            sampai
                            {{ $endDate->locale('id')->translatedFormat('d M Y') }}
                        </div>
                    </div>

                    <form
                        action="{{ route('admin.dashboard') }}"
                        method="GET"
                        class="dashboard-filter-form"
                    >
                        <div class="dashboard-filter-field">
                            <label for="period">Periode</label>
                            <select id="period" name="period" class="form-select">
                                <option value="daily" @selected($period === 'daily')>Harian</option>
                                <option value="monthly" @selected($period === 'monthly')>Bulanan</option>
                            </select>
                        </div>
                        <div class="dashboard-filter-field">
                            <label for="start_date">Dari tanggal</label>
                            <input
                                id="start_date"
                                type="date"
                                name="start_date"
                                class="form-control @error('start_date') is-invalid @enderror"
                                value="{{ $startDate->toDateString() }}"
                                max="{{ $endDate->toDateString() }}"
                            >
                        </div>
                        <div class="dashboard-filter-field">
                            <label for="end_date">Sampai tanggal</label>
                            <input
                                id="end_date"
                                type="date"
                                name="end_date"
                                class="form-control @error('end_date') is-invalid @enderror"
                                value="{{ $endDate->toDateString() }}"
                                min="{{ $startDate->toDateString() }}"
                                max="{{ now()->toDateString() }}"
                            >
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm">
                            <i class="bi bi-funnel me-1"></i> Terapkan
                        </button>
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                            Reset
                        </a>
                    </form>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger py-2 small mb-3">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>

            </div>


            <!-- PESANAN DAN PRODUK TERLARIS -->
            <div class="row g-3">

                <div class="col-xl-8">

                    <div class="panel">

                        <div class="panel-heading">
                            <div>
                                <h5 class="panel-title">Pesanan terbaru</h5>
                                <div class="panel-subtitle">
                                    Daftar pesanan terbaru di toko Anda.
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No. Pesanan</th>
                                        <th>Pelanggan</th>
                                        <th>Tanggal</th>
                                        <th>Total</th>
                                        <th>Status Pesanan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($pesananTerbaru as $pesanan)
                                        <tr>
                                            <td>
                                                #SU-{{ str_pad($pesanan->id_pesanan, 6, '0', STR_PAD_LEFT) }}
                                            </td>

                                            <td>
                                                {{ $pesanan->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}
                                            </td>

                                            <td>
                                                {{ \App\Support\UtcOrderDate::format($pesanan->tgl_pesanan) }}
                                            </td>

                                            <td class="fw-semibold">
                                                Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}
                                            </td>

                                            <td>
                                                @php
                                                    $statusKirim = $pesanan->status_pengiriman ?? '-';
                                                    $kelasStatus = match ($statusKirim) {
                                                        'Dikirim' => 'status-kirim',
                                                        'Selesai' => 'status-selesai',
                                                        'Dibatalkan' => 'status-gagal',
                                                        default => 'status-proses',
                                                    };
                                                @endphp
                                                <span class="status {{ $kelasStatus }}">{{ $statusKirim }}</span>
                                                <small class="d-block text-muted mt-1">
                                                    Bayar: {{ $pesanan->status_bayar ?? '-' }}
                                                </small>
                                            </td>

                                            <td>
                                                <a
                                                    href="{{ route('admin.orders.show', $pesanan->id_pesanan) }}"
                                                    class="order-detail-link"
                                                    title="Lihat detail pesanan"
                                                    aria-label="Lihat detail pesanan {{ $pesanan->id_pesanan }}"
                                                >
                                                    <i class="bi bi-arrow-up-right"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="empty-state">
                                                Belum ada pesanan.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="panel-subtitle mt-3">
                            Menampilkan maksimal 6 pesanan terbaru.
                        </div>

                    </div>

                </div>


                <!-- PRODUK TERLARIS -->
                <div class="col-xl-4">

                    <div class="panel">

                        <div class="panel-heading">
                            <div>
                                <h5 class="panel-title">Produk terlaris</h5>
                                <div class="panel-subtitle">
                                    Berdasarkan jumlah unit terjual.
                                </div>
                            </div>
                        </div>

                        @forelse($produkTerlaris as $produk)
                            <div class="product-row">

                                @if($produk->gambar)
                                    <img
                                        src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($produk->gambar) }}"
                                        alt="{{ $produk->nama_sepatu }}"
                                        class="product-image"
                                    >
                                @else
                                    <div class="product-image d-flex align-items-center justify-content-center">
                                        <i class="bi bi-image text-secondary"></i>
                                    </div>
                                @endif

                                <div>
                                    <div class="product-name">
                                        {{ $produk->nama_sepatu }}
                                    </div>

                                    <div class="product-price">
                                        Rp{{ number_format($produk->harga, 0, ',', '.') }}
                                    </div>
                                </div>

                                <div class="product-sold">
                                    {{ number_format($produk->jumlah_terjual) }}
                                    <small>terjual</small>
                                </div>

                            </div>
                        @empty
                            <div class="empty-state">
                                Belum ada data produk terjual.
                            </div>
                        @endforelse

                    </div>

                </div>

            </div>


            <!-- FOOTER -->
            <footer class="footer">
                <span>© {{ date('Y') }} StepUp. Seluruh hak dilindungi.</span>
                <span>Administrator Workspace</span>
            </footer>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- GRAFIK CHART.JS -->
    <script>
        const labels = @json($labelGrafik);
        const values = @json($nilaiGrafik);
        const seriesLabel = @json($period === 'daily' ? 'Pendapatan Harian' : 'Pendapatan Bulanan');

        const context = document.getElementById('salesChart');

        new Chart(context, {
            type: 'line',

            data: {
                labels: labels,

                datasets: [{
                    label: seriesLabel,
                    data: values,
                    borderColor: '#171717',
                    backgroundColor: 'rgba(0, 0, 0, 0.04)',
                    borderWidth: 1.7,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 0,
                    pointHoverRadius: 4
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    },

                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Rp' + new Intl.NumberFormat('id-ID').format(context.raw);
                            }
                        }
                    }
                },

                scales: {
                    x: {
                        grid: {
                            display: false
                        },

                        ticks: {
                            maxTicksLimit: 10,
                            font: {
                                size: 9
                            }
                        }
                    },

                    y: {
                        beginAtZero: true,

                        grid: {
                            color: '#f1f1f1'
                        },

                        ticks: {
                            font: {
                                size: 9
                            },

                            callback: function(value) {
                                return 'Rp' + new Intl.NumberFormat('id-ID', {
                                    notation: 'compact'
                                }).format(value);
                            }
                        }
                    }
                }
            }
        });
    </script>
@endpush
