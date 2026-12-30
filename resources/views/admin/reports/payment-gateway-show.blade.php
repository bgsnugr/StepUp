@extends('admin.layouts.app')

@section('title', 'Detail Pembayaran | StepUp')
@section('page-heading', 'Detail Pembayaran')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Detail Catatan Pembayaran</h4>
        <p class="text-muted mb-0">
            #SU-{{ str_pad($transaction->id_pesanan, 6, '0', STR_PAD_LEFT) }}
        </p>
    </div>
</div>

<div class="alert alert-light border">
    Detail ini hanya membaca catatan database. Tidak ada status pembayaran yang diubah dari halaman laporan.
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Informasi Pembayaran</h5>
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-muted">Midtrans Order ID</dt>
                    <dd class="col-sm-7 fw-semibold">{{ $transaction->midtrans_order_id }}</dd>

                    <dt class="col-sm-5 text-muted">ID transaksi eksternal</dt>
                    <dd class="col-sm-7">Tidak tersimpan di database</dd>

                    <dt class="col-sm-5 text-muted">Nomor pesanan StepUp</dt>
                    <dd class="col-sm-7">
                        #SU-{{ str_pad($transaction->id_pesanan, 6, '0', STR_PAD_LEFT) }}
                    </dd>

                    <dt class="col-sm-5 text-muted">Metode pembayaran</dt>
                    <dd class="col-sm-7">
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
                    </dd>

                    <dt class="col-sm-5 text-muted">Nominal pesanan</dt>
                    <dd class="col-sm-7 fw-semibold">
                        Rp{{ number_format($transaction->total_harga, 0, ',', '.') }}
                    </dd>

                    <dt class="col-sm-5 text-muted">Status pembayaran internal</dt>
                    <dd class="col-sm-7">{{ $transaction->status_bayar }}</dd>

                    <dt class="col-sm-5 text-muted">Tanggal pesanan</dt>
                    <dd class="col-sm-7">
                        {{ \App\Support\UtcOrderDate::format($transaction->tgl_pesanan) }}
                    </dd>

                    <dt class="col-sm-5 text-muted">Waktu transaksi Midtrans</dt>
                    <dd class="col-sm-7">Tidak tersimpan di database</dd>

                    <dt class="col-sm-5 text-muted">Data settlement Midtrans</dt>
                    <dd class="col-sm-7">Tidak tersimpan di database</dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Informasi Pelanggan</h5>
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-muted">Nama</dt>
                    <dd class="col-sm-7">{{ $transaction->nama_pelanggan ?? 'Tidak tersedia' }}</dd>

                    <dt class="col-sm-5 text-muted">Email</dt>
                    <dd class="col-sm-7">{{ $transaction->email_pelanggan ?? 'Tidak tersedia' }}</dd>
                </dl>
            </div>
        </section>
    </div>
</div>

<div class="small text-muted mt-3">
    Status Lunas menunjukkan status internal yang diterima melalui webhook terverifikasi. Status ini tidak
    menyimpan rincian settlement provider dan tidak ditafsirkan sebagai konfirmasi settlement terpisah.
</div>

@endsection
