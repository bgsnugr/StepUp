<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Models\ProdukSepatu;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class MidtransPaymentService
{
    public function applyStatus(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $transactionStatus,
        ?string $fraudStatus = null,
        ?string $transactionTime = null,
        ?string $paymentType = null
    ): string {
        return DB::transaction(function () use (
            $orderId,
            $statusCode,
            $grossAmount,
            $transactionStatus,
            $fraudStatus,
            $transactionTime,
            $paymentType
        ) {
            $pesanan = Pesanan::where('midtrans_order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $pesanan) {
                throw new MidtransPaymentException(
                    'Pesanan Midtrans tidak ditemukan.'
                );
            }

            if (
                $this->normalizeAmount($grossAmount) !==
                $this->normalizeAmount((string) $pesanan->total_harga)
            ) {
                throw new MidtransPaymentException(
                    'Nominal pembayaran tidak sesuai dengan pesanan.'
                );
            }

            $updates = [];
            $fraudAccepted = $fraudStatus === null
                || $fraudStatus === ''
                || $fraudStatus === 'accept';
            $isPaid = $statusCode === '200'
                && $fraudAccepted
                && (
                    $transactionStatus === 'settlement'
                    || (
                        $transactionStatus === 'capture'
                        && $fraudStatus === 'accept'
                    )
                );

            if ($isPaid) {
                if ($pesanan->status_bayar !== 'Lunas') {
                    $updates['status_bayar'] = 'Lunas';
                }

                if (! $pesanan->paid_at && $transactionTime) {
                    $paidAt = $this->parseTransactionTime($transactionTime);

                    if ($paidAt) {
                        $updates['paid_at'] = $paidAt;
                    }
                }

                $message = $pesanan->status_pengiriman === 'Dibatalkan'
                    ? 'Pembayaran terkonfirmasi Lunas, tetapi pesanan telah dibatalkan dan perlu ditinjau sebelum tindakan lanjutan.'
                    : 'Pembayaran terkonfirmasi Lunas oleh Midtrans.';
            } elseif ($transactionStatus === 'pending') {
                if (! in_array($pesanan->status_bayar, ['Lunas', 'Gagal'], true)) {
                    $updates['status_bayar'] = 'Pending';
                }

                $message = $pesanan->status_bayar === 'Lunas'
                    ? 'Pembayaran sudah Lunas; notifikasi Pending yang terlambat diabaikan.'
                    : ($pesanan->status_bayar === 'Gagal'
                        ? 'Pesanan sudah berstatus Gagal; notifikasi Pending yang terlambat diabaikan.'
                        : 'Transaksi Midtrans masih Pending.');
            } elseif (in_array($transactionStatus, [
                'deny',
                'cancel',
                'expire',
            ], true)) {
                if ($pesanan->status_bayar === 'Lunas') {
                    $message = 'Pembayaran sudah Lunas; notifikasi gagal yang terlambat diabaikan.';
                } else {
                    if ($pesanan->status_pengiriman !== 'Dibatalkan') {
                        $this->restoreReservedStock($pesanan->id_pesanan);
                    }

                    $updates['status_bayar'] = 'Gagal';
                    $updates['status_pengiriman'] = 'Dibatalkan';
                    $message = 'Transaksi Midtrans gagal atau kedaluwarsa; pesanan dibatalkan dan stok dikembalikan satu kali.';
                }
            } else {
                $message = 'Midtrans melaporkan status '.$transactionStatus
                    .'; status pembayaran tidak diubah.';
            }

            if ($paymentType) {
                $updates['midtrans_payment_type'] = $paymentType;
            }

            if ($updates) {
                $pesanan->forceFill($updates)->save();
            }

            return $message;
        });
    }

    private function restoreReservedStock(int $pesananId): void
    {
        $details = DB::table('detail_pesanan')
            ->where('id_pesanan', $pesananId)
            ->lockForUpdate()
            ->get();

        if ($details->isEmpty()) {
            throw new MidtransPaymentException(
                'Detail pesanan tidak ditemukan saat mengembalikan stok.'
            );
        }

        foreach ($details as $detail) {
            $produk = ProdukSepatu::where('id_produk', $detail->id_produk)
                ->lockForUpdate()
                ->first();

            if (! $produk) {
                throw new MidtransPaymentException(
                    'Produk tidak ditemukan saat mengembalikan stok.'
                );
            }

            $produk->increment('stok', $detail->jumlah);
        }
    }

    private function normalizeAmount(string $amount): string
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new MidtransPaymentException(
                'Nominal transaksi tidak valid.'
            );
        }

        $parts = explode('.', $amount, 2);
        $whole = ltrim($parts[0], '0') ?: '0';
        $fraction = str_pad($parts[1] ?? '', 2, '0');

        return $whole.'.'.$fraction;
    }

    private function parseTransactionTime(string $transactionTime): ?CarbonImmutable
    {
        $parsed = date_parse($transactionTime);

        if ($parsed['error_count'] > 0 || $parsed['warning_count'] > 0) {
            return null;
        }

        return CarbonImmutable::instance(
            new DateTimeImmutable($transactionTime)
        )->setTimezone(config('app.timezone'));
    }
}
