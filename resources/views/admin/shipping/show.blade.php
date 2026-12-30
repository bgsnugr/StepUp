@extends('admin.layouts.app')

@section('title', 'Detail Pengiriman | StepUp')
@section('page-heading', 'Detail Pengiriman')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Detail Pengiriman</h4>
        <p class="text-muted mb-0">
            Pesanan #SU-{{ str_pad($pesanan->id_pesanan, 6, '0', STR_PAD_LEFT) }}
        </p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="row g-3">
    <div class="col-xl-8">
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <small class="text-muted">Tanggal Pesanan</small>
                        <div class="fw-semibold">
                            {{ $pesanan->tgl_pesanan
                                ? $pesanan->tgl_pesanan->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                                : '-' }}
                        </div>
                    </div>
                    <div>
                        <small class="text-muted d-block mb-1">Status Pembayaran</small>
                        @if($pesanan->status_bayar === 'Lunas')
                            <span class="badge bg-success">{{ $pesanan->status_bayar }}</span>
                        @else
                            <span class="badge bg-warning text-dark">{{ $pesanan->status_bayar }}</span>
                        @endif
                    </div>
                    <div>
                        <small class="text-muted d-block mb-1">Status Pengiriman</small>
                        @if($pesanan->status_pengiriman === 'Dikirim')
                            <span class="badge bg-primary">Dikirim</span>
                        @elseif($pesanan->status_pengiriman === 'Selesai')
                            <span class="badge bg-success">Selesai</span>
                        @elseif($pesanan->status_pengiriman === 'Dibatalkan')
                            <span class="badge bg-danger">Dibatalkan</span>
                        @else
                            <span class="badge bg-secondary">Diproses</span>
                        @endif
                    </div>
                    <div>
                        <small class="text-muted d-block mb-1">Metode Pembayaran</small>
                        @if($pesanan->metode_bayar === 'cod')
                            <span class="badge bg-info text-dark">COD</span>
                        @else
                            <span class="fw-semibold">
                                {{ ucfirst(str_replace('_', ' ', $pesanan->metode_bayar ?? '-')) }}
                            </span>
                        @endif
                    </div>
                    <div class="text-xl-end">
                        <small class="text-muted">Total Pembayaran</small>
                        <div class="fw-bold">
                            Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <hr>

                <h6 class="fw-bold mb-3">Produk yang Dibeli</h6>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th>Ukuran / Warna</th>
                                <th>Jumlah</th>
                                <th>Harga Satuan</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pesanan->detailPesanan as $detail)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">
                                            {{ $detail->produk->nama_sepatu ?? 'Produk tidak ditemukan' }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $detail->produk->merk->nama_merk ?? '-' }}
                                        </small>
                                    </td>
                                    <td>
                                        {{ $detail->ukuran ?? '-' }} /
                                        {{ $detail->warna ?? '-' }}
                                    </td>
                                    <td>{{ $detail->jumlah }}</td>
                                    <td>Rp{{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="fw-semibold">
                                        Rp{{ number_format($detail->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Detail produk tidak ditemukan.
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
                @if($pesanan->status_pengiriman === 'Dibatalkan')
                    <h6 class="fw-bold mb-3">Pengiriman Tidak Tersedia</h6>
                    <div class="alert alert-danger mb-0">
                        Pesanan dibatalkan dan tidak dapat dikirim.
                    </div>
                @elseif(
                    $pesanan->metode_bayar === 'cod' &&
                    !in_array($pesanan->status_bayar, ['Pending', 'Lunas'], true)
                )
                    <h6 class="fw-bold mb-3">Pengiriman Belum Dapat Diproses</h6>
                    <div class="alert alert-warning mb-0">
                        Status pembayaran COD tidak valid untuk diproses.
                    </div>
                @elseif(
                    $pesanan->metode_bayar !== 'cod' &&
                    $pesanan->status_bayar !== 'Lunas'
                )
                    <h6 class="fw-bold mb-3">Pengiriman Belum Dapat Diproses</h6>
                    <div class="alert alert-warning mb-0">
                        Pesanan hanya dapat diproses setelah pembayaran lunas.
                    </div>
                @elseif($pesanan->status_pengiriman === 'Selesai')
                    <h6 class="fw-bold mb-3">Pengiriman Selesai</h6>
                    <div class="alert alert-success mb-0">
                        Pesanan ini telah selesai dikirim dan tidak dapat diperbarui lagi.
                    </div>
                @else
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold mb-0">Pembaruan Pengiriman</h6>
                        @if($pesanan->metode_bayar === 'cod')
                            <span class="badge bg-info text-dark">
                                COD — Pembayaran {{ $pesanan->status_bayar }}
                            </span>
                        @else
                            <span class="badge bg-success">
                                Pembayaran {{ $pesanan->status_bayar }}
                            </span>
                        @endif
                    </div>

                    @if($pesanan->metode_bayar === 'cod' && $pesanan->status_bayar === 'Pending')
                        <div class="alert alert-info">
                            Pesanan COD dapat dikirim sebelum pembayaran diterima. Konfirmasi pembayaran
                            dilakukan terpisah setelah uang COD benar-benar diterima.
                        </div>
                    @endif

                    <form
                        action="{{ route('admin.shipping.update', $pesanan->id_pesanan) }}"
                        method="POST"
                    >
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="shippingCourier" class="form-label">Kurir</label>
                                <input
                                    id="shippingCourier"
                                    type="text"
                                    name="kurir"
                                    maxlength="100"
                                    class="form-control @error('kurir') is-invalid @enderror"
                                    value="{{ old('kurir', $pesanan->kurir) }}"
                                    placeholder="Contoh: JNE, J&T, SiCepat"
                                >
                                @error('kurir')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="shippingReceipt" class="form-label">Nomor Resi</label>
                                <input
                                    id="shippingReceipt"
                                    type="text"
                                    name="resi"
                                    maxlength="50"
                                    class="form-control @error('resi') is-invalid @enderror"
                                    value="{{ old('resi', $pesanan->resi) }}"
                                    placeholder="Isi resi sebelum mengirim"
                                    @if($pesanan->status_pengiriman === 'Diproses') required @endif
                                >
                                @error('resi')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Maksimal 50 karakter.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="shippingStatus" class="form-label">Status Pengiriman</label>
                                <select
                                    id="shippingStatus"
                                    name="status_pengiriman"
                                    class="form-select @error('status_pengiriman') is-invalid @enderror"
                                    required
                                >
                                    <option
                                        value="Diproses"
                                        @selected(old('status_pengiriman', $pesanan->status_pengiriman) === 'Diproses')
                                    >
                                        Diproses
                                    </option>
                                    <option
                                        value="Dikirim"
                                        @selected(old('status_pengiriman', $pesanan->status_pengiriman) === 'Dikirim')
                                    >
                                        Dikirim
                                    </option>
                                    @if($pesanan->status_bayar === 'Lunas')
                                        <option
                                            value="Selesai"
                                            @selected(old('status_pengiriman', $pesanan->status_pengiriman) === 'Selesai')
                                        >
                                            Selesai
                                        </option>
                                    @endif
                                </select>
                                @error('status_pengiriman')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="alert alert-light border small text-muted mt-3 mb-3">
                            Status wajib berurutan: Diproses → Dikirim → Selesai.
                            Status pembayaran tidak diubah saat status pengiriman diperbarui.
                        </div>

                        <button type="submit" class="btn btn-dark">
                            <i class="bi bi-save me-1"></i> Simpan Pengiriman
                        </button>
                    </form>
                @endif
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Informasi Penerima</h6>
                <div class="mb-3">
                    <small class="text-muted">Nama pelanggan</small>
                    <div class="fw-semibold">
                        {{ $pesanan->user->nama ?? 'Pelanggan tidak ditemukan' }}
                    </div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Nomor telepon</small>
                    <div>{{ $pesanan->user->no_hp ?? 'Belum tersedia' }}</div>
                </div>
                <div>
                    <small class="text-muted">Alamat pengiriman</small>
                    <div class="mt-1">{{ $pesanan->alamat_pengiriman ?: 'Alamat belum tersedia.' }}</div>
                </div>
                <div class="alert alert-light border small text-muted mt-3 mb-0">
                    Nama dan telepon berasal dari profil pelanggan saat ini. Skema pesanan belum
                    menyimpan snapshot penerima.
                </div>
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Informasi Kurir</h6>
                <div class="mb-3">
                    <small class="text-muted">Kurir</small>
                    <div>{{ $pesanan->kurir ?: 'Belum tersedia' }}</div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Nomor resi</small>
                    <div>{{ $pesanan->resi ?: 'Belum tersedia' }}</div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Tanggal pengiriman</small>
                    <div>Belum tersedia pada skema database.</div>
                </div>
                <div>
                    <small class="text-muted">Catatan pengiriman</small>
                    <div>Belum tersedia pada skema database.</div>
                </div>
                <hr>
                <small class="text-muted">
                    Tanggal dan catatan pengiriman belum tersedia pada skema database.
                </small>
            </div>
        </section>
    </div>
</div>

<div class="alert alert-info mt-3 mb-0 small">
    Perubahan status disimpan pada pesanan yang sama dan akan terlihat di riwayat pesanan pelanggan.
</div>

@endsection
