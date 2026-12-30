@extends('admin.layouts.app')

@section('title', 'Laporan Penjualan | StepUp')
@section('page-heading', 'Laporan Penjualan')

@push('styles')
    <style>
        .sales-report-chart {
            position: relative;
            height: 290px;
        }

        .sales-report-product-image {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 6px;
            background: #f2f2f2;
        }

        .sales-report-product-placeholder {
            display: inline-flex;
            width: 48px;
            height: 48px;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            background: #f2f2f2;
            color: #777;
        }
    </style>
@endpush

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Penjualan</h4>
        <p class="text-muted mb-0">
            Ringkasan transaksi lunas berdasarkan periode yang dipilih.
        </p>
    </div>
    <a
        href="{{ route('admin.sales-report.export', [
            'period' => $filters['period'],
            'start_date' => $filters['start_date']->toDateString(),
            'end_date' => $filters['end_date']->toDateString(),
        ]) }}"
        class="btn btn-outline-dark"
    >
        <i class="bi bi-download me-1"></i> Export Report (CSV)
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold mb-3">Filter Periode</h5>
        <form action="{{ route('admin.sales-report.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-sm-6 col-xl-3">
                <label for="reportPeriod" class="form-label">Jenis laporan</label>
                <select id="reportPeriod" name="period" class="form-select">
                    <option value="daily" @selected($filters['period'] === 'daily')>Harian</option>
                    <option value="monthly" @selected($filters['period'] === 'monthly')>Bulanan</option>
                </select>
            </div>
            <div class="col-sm-6 col-xl-3">
                <label for="reportStart" class="form-label">Tanggal mulai</label>
                <input
                    id="reportStart"
                    type="date"
                    name="start_date"
                    class="form-control"
                    value="{{ $filters['start_date']->toDateString() }}"
                    max="{{ $filters['end_date']->toDateString() }}"
                >
            </div>
            <div class="col-sm-6 col-xl-3">
                <label for="reportEnd" class="form-label">Tanggal akhir</label>
                <input
                    id="reportEnd"
                    type="date"
                    name="end_date"
                    class="form-control"
                    value="{{ $filters['end_date']->toDateString() }}"
                    min="{{ $filters['start_date']->toDateString() }}"
                    max="{{ now()->toDateString() }}"
                >
            </div>
            <div class="col-sm-6 col-xl-3">
                <button type="submit" class="btn btn-dark w-100">
                    <i class="bi bi-funnel me-1"></i> Terapkan Filter
                </button>
            </div>
        </form>
        <div class="form-text mt-3">
            Rentang maksimal 366 hari untuk laporan harian dan 60 bulan untuk laporan bulanan.
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Total Pendapatan</small>
                    <i class="bi bi-wallet2 text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">
                    Rp{{ number_format($report['summary']->total_revenue, 0, ',', '.') }}
                </h4>
                <small class="text-muted">Transaksi lunas</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Jumlah Pesanan</small>
                    <i class="bi bi-receipt text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">
                    {{ number_format($report['summary']->order_count) }}
                </h4>
                <small class="text-muted">Pesanan lunas</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Produk Terjual</small>
                    <i class="bi bi-box-seam text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">
                    {{ number_format($report['summary']->products_sold) }}
                </h4>
                <small class="text-muted">Unit pada pesanan lunas</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Rata-rata Nilai Pesanan</small>
                    <i class="bi bi-calculator text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">
                    Rp{{ number_format($report['summary']->average_order_value, 0, ',', '.') }}
                </h4>
                <small class="text-muted">Pendapatan ÷ pesanan lunas</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-6">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="mb-3">
                    <h5 class="fw-bold mb-1">
                        Penjualan {{ $filters['period'] === 'daily' ? 'Harian' : 'Bulanan' }}
                    </h5>
                    <small class="text-muted">Jumlah pesanan lunas dan unit terjual.</small>
                </div>
                <div class="sales-report-chart">
                    <canvas id="salesVolumeChart" aria-label="Grafik jumlah pesanan dan produk terjual"></canvas>
                </div>
            </div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="mb-3">
                    <h5 class="fw-bold mb-1">Tren Pendapatan</h5>
                    <small class="text-muted">
                        Pendapatan per {{ $filters['period'] === 'daily' ? 'hari' : 'bulan' }}.
                    </small>
                </div>
                <div class="sales-report-chart">
                    <canvas id="salesRevenueChart" aria-label="Grafik tren pendapatan"></canvas>
                </div>
            </div>
        </section>
    </div>
</div>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="mb-3">
            <h5 class="fw-bold mb-1">Produk Terlaris</h5>
            <small class="text-muted">Peringkat berdasarkan jumlah unit yang terjual pada periode ini.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Rank</th>
                        <th>Produk</th>
                        <th>Harga Satuan Rata-rata</th>
                        <th>Jumlah Terjual</th>
                        <th>Total Pendapatan Produk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['top_products'] as $index => $product)
                        <tr>
                            <td class="fw-semibold">{{ $index + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($product->gambar)
                                        <img
                                            src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($product->gambar) }}"
                                            alt="{{ $product->nama_sepatu }}"
                                            class="sales-report-product-image"
                                        >
                                    @else
                                        <span class="sales-report-product-placeholder" aria-label="Foto tidak tersedia">
                                            <i class="bi bi-image"></i>
                                        </span>
                                    @endif
                                    <span class="fw-semibold">{{ $product->nama_sepatu }}</span>
                                </div>
                            </td>
                            <td>Rp{{ number_format($product->average_unit_price, 0, ',', '.') }}</td>
                            <td>{{ number_format($product->units_sold) }}</td>
                            <td class="fw-semibold">
                                Rp{{ number_format($product->product_revenue, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                Belum ada produk terjual dari pesanan lunas pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="mb-3">
            <h5 class="fw-bold mb-1">Rekap Penjualan</h5>
            <small class="text-muted">
                Rekap {{ $filters['period'] === 'daily' ? 'per tanggal' : 'per bulan' }}.
            </small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>{{ $filters['period'] === 'daily' ? 'Tanggal' : 'Bulan' }}</th>
                        <th>Jumlah Pesanan</th>
                        <th>Produk Terjual</th>
                        <th>Total Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['period_rows'] as $row)
                        <tr>
                            <td>{{ $row->label }}</td>
                            <td>{{ number_format($row->order_count) }}</td>
                            <td>{{ number_format($row->products_sold) }}</td>
                            <td class="fw-semibold">
                                Rp{{ number_format($row->revenue, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-5">
                                Tidak ada transaksi lunas pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const reportLabels = @json($report['chart_labels']);
        const orderCounts = @json($report['chart_order_counts']);
        const productCounts = @json($report['chart_product_counts']);
        const revenueValues = @json($report['chart_revenue']);
        const currencyLabel = (value) => 'Rp' + Number(value).toLocaleString('id-ID');

        new Chart(document.getElementById('salesVolumeChart'), {
            type: 'bar',
            data: {
                labels: reportLabels,
                datasets: [
                    {
                        label: 'Jumlah Pesanan',
                        data: orderCounts,
                        backgroundColor: '#222222',
                        borderRadius: 4,
                    },
                    {
                        label: 'Produk Terjual',
                        data: productCounts,
                        backgroundColor: '#a3a3a3',
                        borderRadius: 4,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });

        new Chart(document.getElementById('salesRevenueChart'), {
            type: 'line',
            data: {
                labels: reportLabels,
                datasets: [{
                    label: 'Pendapatan',
                    data: revenueValues,
                    borderColor: '#222222',
                    backgroundColor: 'rgba(34, 34, 34, 0.08)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 3,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (value) => currencyLabel(value) },
                    },
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.label + ': ' + currencyLabel(context.raw),
                        },
                    },
                },
            },
        });
    </script>
@endpush
