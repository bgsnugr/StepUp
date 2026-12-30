@extends('admin.layouts.app')

@section('title', 'Laporan Payment Gateway | StepUp')
@section('page-heading', 'Laporan Payment Gateway')

@push('styles')
    <style>
        .payment-report-chart {
            position: relative;
            height: 280px;
        }
    </style>
@endpush

@section('content')

@php
    $reportQuery = [
        'start_date' => $filters['start_date']->toDateString(),
        'end_date' => $filters['end_date']->toDateString(),
        'payment_method' => $filters['payment_method'],
        'payment_status' => $filters['payment_status'],
        'midtrans_order_id' => $filters['midtrans_order_id'],
        'order_id' => $filters['order_id'],
    ];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Payment Gateway</h4>
        <p class="text-muted mb-0">
            Catatan pesanan yang memiliki Midtrans Order ID, dibaca langsung dari database.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a
            href="{{ route('admin.payment-report.index', $reportQuery) }}"
            class="btn btn-outline-secondary"
            title="Memuat ulang catatan pembayaran yang tersimpan di database"
        >
            <i class="bi bi-arrow-clockwise me-1"></i> Refresh Data
        </a>
        <a
            href="{{ route('admin.payment-report.export', $reportQuery) }}"
            class="btn btn-outline-dark"
        >
            <i class="bi bi-download me-1"></i> Export Report (CSV)
        </a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="alert alert-light border mb-4">
    <div class="fw-semibold mb-1">
        <i class="bi bi-info-circle me-1"></i> Batasan data yang tersedia
    </div>
    <div class="small text-muted">
        Database menyimpan Midtrans Order ID, bukan ID transaksi eksternal. Waktu transaksi dan
        detail settlement Midtrans juga tidak disimpan. Tanggal dan grafik di bawah memakai
        tanggal pesanan; status pembayaran merupakan status internal yang diperbarui melalui webhook.
        Refresh Data hanya memuat ulang catatan database, bukan meminta sinkronisasi ke Midtrans.
        Pesanan COD tidak ditampilkan karena tidak diproses melalui Midtrans.
    </div>
</div>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold mb-3">Filter Transaksi</h5>
        <form action="{{ route('admin.payment-report.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-sm-6 col-xl-3">
                <label for="paymentStartDate" class="form-label">Tanggal pesanan mulai</label>
                <input
                    id="paymentStartDate"
                    type="date"
                    name="start_date"
                    class="form-control"
                    value="{{ $filters['start_date']->toDateString() }}"
                    max="{{ $filters['end_date']->toDateString() }}"
                >
            </div>
            <div class="col-sm-6 col-xl-3">
                <label for="paymentEndDate" class="form-label">Tanggal pesanan akhir</label>
                <input
                    id="paymentEndDate"
                    type="date"
                    name="end_date"
                    class="form-control"
                    value="{{ $filters['end_date']->toDateString() }}"
                    min="{{ $filters['start_date']->toDateString() }}"
                    max="{{ now()->toDateString() }}"
                >
            </div>
            <div class="col-sm-6 col-xl-3">
                <label for="paymentMethod" class="form-label">Metode pembayaran</label>
                <select id="paymentMethod" name="payment_method" class="form-select">
                    <option value="">Semua metode Midtrans</option>
                    <option value="transfer_bank" @selected($filters['payment_method'] === 'transfer_bank')>
                        Transfer bank
                    </option>
                    <option value="ewallet" @selected($filters['payment_method'] === 'ewallet')>
                        E-wallet
                    </option>
                </select>
            </div>
            <div class="col-sm-6 col-xl-3">
                <label for="paymentStatus" class="form-label">Status transaksi</label>
                <select id="paymentStatus" name="payment_status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach(['Lunas', 'Pending', 'Gagal', 'Perlu Pemeriksaan'] as $status)
                        <option value="{{ $status }}" @selected($filters['payment_status'] === $status)>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-xl-4">
                <label for="midtransOrderId" class="form-label">Pencarian Midtrans Order ID</label>
                <input
                    id="midtransOrderId"
                    type="search"
                    name="midtrans_order_id"
                    class="form-control"
                    placeholder="Contoh: STEPUP-123"
                    value="{{ $filters['midtrans_order_id'] }}"
                >
            </div>
            <div class="col-sm-6 col-xl-4">
                <label for="stepupOrderId" class="form-label">Pencarian ID pesanan StepUp</label>
                <input
                    id="stepupOrderId"
                    type="search"
                    name="order_id"
                    class="form-control"
                    placeholder="Contoh: 123 atau #SU-000123"
                    value="{{ request('order_id') }}"
                >
            </div>
            <div class="col-sm-6 col-xl-4">
                <label for="externalTransactionId" class="form-label">ID transaksi eksternal</label>
                <input
                    id="externalTransactionId"
                    type="search"
                    class="form-control"
                    placeholder="Tidak tersedia di database"
                    disabled
                    aria-describedby="externalTransactionHelp"
                >
                <div id="externalTransactionHelp" class="form-text">
                    Tidak dapat dicari karena ID ini belum disimpan.
                </div>
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-dark">
                    <i class="bi bi-funnel me-1"></i> Terapkan Filter
                </button>
                <a href="{{ route('admin.payment-report.index') }}" class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>
        </form>
        <div class="form-text mt-3">
            Periode memakai tanggal pesanan, bukan waktu pembayaran. Rentang maksimal 366 hari.
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Total catatan Midtrans</small>
                    <i class="bi bi-receipt text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">{{ number_format($summary->total_transactions) }}</h4>
                <small class="text-muted">Pesanan dengan Midtrans Order ID</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Pembayaran berhasil</small>
                    <i class="bi bi-check-circle text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">{{ number_format($summary->successful_transactions) }}</h4>
                <small class="text-muted">Status internal Lunas</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Menunggu pembayaran</small>
                    <i class="bi bi-hourglass-split text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">{{ number_format($summary->pending_transactions) }}</h4>
                <small class="text-muted">Status internal Pending</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <small class="text-muted">Pembayaran gagal</small>
                    <i class="bi bi-x-circle text-secondary"></i>
                </div>
                <h4 class="fw-bold mt-2 mb-1">{{ number_format($summary->failed_transactions) }}</h4>
                <small class="text-muted">Status internal Gagal</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-7">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Jumlah transaksi harian</h5>
                <small class="text-muted">Jumlah catatan Midtrans berdasarkan tanggal pesanan.</small>
                <div class="payment-report-chart mt-3">
                    <canvas id="paymentDailyChart" aria-label="Grafik jumlah catatan Midtrans harian"></canvas>
                </div>
            </div>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Status pembayaran</h5>
                <small class="text-muted">Distribusi status internal dari filter aktif.</small>
                <div class="payment-report-chart mt-3">
                    <canvas id="paymentStatusChart" aria-label="Grafik status pembayaran"></canvas>
                </div>
            </div>
        </section>
    </div>
</div>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold mb-1">Ringkasan Nominal & Status</h5>
        <small class="text-muted">
            Angka berikut dihitung dari status internal database dan bukan konfirmasi settlement provider.
        </small>
        <div class="row g-3 mt-1">
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 bg-light rounded h-100">
                    <small class="text-muted">Nominal pesanan berstatus Lunas</small>
                    <div class="fw-bold mt-1">Rp{{ number_format($summary->paid_amount, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 bg-light rounded h-100">
                    <small class="text-muted">Transaksi berhasil (Lunas)</small>
                    <div class="fw-bold mt-1">{{ number_format($summary->successful_transactions) }}</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 bg-light rounded h-100">
                    <small class="text-muted">Transaksi Pending</small>
                    <div class="fw-bold mt-1">{{ number_format($summary->pending_transactions) }}</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 bg-light rounded h-100">
                    <small class="text-muted">Transaksi Gagal</small>
                    <div class="fw-bold mt-1">{{ number_format($summary->failed_transactions) }}</div>
                </div>
            </div>
        </div>
        @php
            $reviewCount = (int) ($statusCounts->firstWhere('status_bayar', 'Perlu Pemeriksaan')->total ?? 0);
        @endphp
        @if($reviewCount > 0)
            <div class="small text-muted mt-3">
                Status Perlu Pemeriksaan: {{ number_format($reviewCount) }} catatan.
            </div>
        @endif
    </div>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="mb-3">
            <h5 class="fw-bold mb-1">Daftar Catatan Pembayaran Midtrans</h5>
            <small class="text-muted">
                Setiap baris adalah catatan pesanan di database, bukan rekaman ID transaksi eksternal.
            </small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID transaksi eksternal</th>
                        <th>Midtrans Order ID</th>
                        <th>ID pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal pesanan</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Status pembayaran</th>
                        <th>Status settlement</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        @php
                            $statusClass = match ($transaction->status_bayar) {
                                'Lunas' => 'text-bg-success',
                                'Pending' => 'text-bg-warning',
                                'Gagal' => 'text-bg-danger',
                                default => 'text-bg-secondary',
                            };
                            $detailQuery = array_merge(
                                ['id' => $transaction->id_pesanan],
                                request()->query()
                            );
                        @endphp
                        <tr>
                            <td><span class="text-muted small">Tidak tersimpan</span></td>
                            <td class="fw-semibold">{{ $transaction->midtrans_order_id }}</td>
                            <td>#SU-{{ str_pad($transaction->id_pesanan, 6, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $transaction->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}</td>
                            <td>{{ \App\Support\UtcOrderDate::format($transaction->tgl_pesanan) }}</td>
                            <td>
                                @switch($transaction->metode_bayar)
                                    @case('transfer_bank')
                                    @case('bank_transfer')
                                        Transfer bank
                                        @break
                                    @case('ewallet')
                                        E-wallet
                                        @break
                                    @default
                                        {{ $transaction->metode_bayar ?: 'Tidak tersedia' }}
                                @endswitch
                            </td>
                            <td>Rp{{ number_format($transaction->total_harga, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $statusClass }}">{{ $transaction->status_bayar }}</span></td>
                            <td><span class="text-muted small">Tidak tersimpan</span></td>
                            <td>
                                <a
                                    href="{{ route('admin.payment-report.show', $detailQuery) }}"
                                    class="btn btn-sm btn-outline-dark"
                                >
                                    <i class="bi bi-eye me-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                Tidak ada catatan Midtrans sesuai filter periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $transactions->links() }}
        </div>
    </div>
</section>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const paymentChartLabels = @json($chartLabels);
        const paymentDailyCounts = @json($chartTransactionCounts);
        const paymentStatusLabels = @json($statusCounts->pluck('status_bayar')->values());
        const paymentStatusCounts = @json($statusCounts->pluck('total')->map(fn ($count) => (int) $count)->values());
        const paymentStatusColors = paymentStatusLabels.map((status) => ({
            'Lunas': '#333333',
            'Pending': '#a3a3a3',
            'Gagal': '#666666',
            'Perlu Pemeriksaan': '#c7c7c7',
        }[status] || '#888888'));

        new Chart(document.getElementById('paymentDailyChart'), {
            type: 'bar',
            data: {
                labels: paymentChartLabels,
                datasets: [{
                    label: 'Catatan Midtrans',
                    data: paymentDailyCounts,
                    backgroundColor: '#333333',
                    borderRadius: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });

        new Chart(document.getElementById('paymentStatusChart'), {
            type: 'doughnut',
            data: {
                labels: paymentStatusLabels,
                datasets: [{
                    data: paymentStatusCounts,
                    backgroundColor: paymentStatusColors,
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                },
            },
        });
    </script>
@endpush
