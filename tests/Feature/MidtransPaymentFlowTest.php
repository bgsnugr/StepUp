<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MidtransPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => 'midtrans-test-server-key',
            'services.midtrans.signature_key' => 'midtrans-test-server-key',
            'services.midtrans.is_production' => false,
        ]);

        $this->admin = Admin::create([
            'nama_admin' => 'Payment Test Admin',
            'email' => 'payment-admin@example.test',
            'password' => 'password',
        ]);

        $merkId = DB::table('merk')->insertGetId([
            'nama_merk' => 'Payment Test Brand',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->productId = DB::table('produk_sepatu')->insertGetId([
            'id_merk' => $merkId,
            'id_admin' => $this->admin->id_admin,
            'nama_sepatu' => 'Payment Test Shoe',
            'ukuran' => '42',
            'warna' => 'Hitam',
            'harga' => 50000,
            'stok' => 20,
            'slug' => 'payment-test-shoe',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_shipping_list_contains_only_paid_active_orders_and_counts_match(): void
    {
        $this->createOrder('Pending', 'Diproses', 'Pending Shipping');
        $this->createOrder('Lunas', 'Diproses', 'Ready Shipping');
        $this->createOrder('Lunas', 'Dikirim', 'Shipped Shipping');
        $this->createOrder('Gagal', 'Dibatalkan', 'Failed Shipping');
        $this->createOrder('Lunas', 'Selesai', 'Completed Shipping');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertSee('Ready Shipping')
            ->assertSee('Shipped Shipping')
            ->assertDontSee('Pending Shipping')
            ->assertDontSee('Failed Shipping')
            ->assertDontSee('Completed Shipping')
            ->assertViewHas('summary', function ($summary) {
                return (int) $summary->total_pengiriman === 2
                    && (int) $summary->perlu_diproses === 1
                    && (int) $summary->sedang_dikirim === 1;
            })
            ->assertViewHas('pesanan', function ($pesanan) {
                return $pesanan->total() === 2;
            });
    }

    public function test_settlement_updates_payment_and_late_notifications_cannot_downgrade_it(): void
    {
        $orderId = $this->createOrder('Pending', 'Diproses', 'Paid Customer');

        $this->notify(
            $orderId,
            'settlement',
            '200',
            null,
            '2026-12-28T08:15:00+00:00'
        )
            ->assertOk();

        $paidAt = DB::table('pesanan')
            ->where('id_pesanan', $orderId)
            ->value('paid_at');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $orderId,
            'status_bayar' => 'Lunas',
            'status_pengiriman' => 'Diproses',
            'paid_at' => '2026-12-28 15:15:00',
        ]);

        $this->notify($orderId, 'pending', '201')->assertOk();
        $this->notify($orderId, 'expire', '202')->assertOk();

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $orderId,
            'status_bayar' => 'Lunas',
            'status_pengiriman' => 'Diproses',
            'paid_at' => $paidAt,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertSee('Paid Customer');

        $userId = DB::table('pesanan')
            ->where('id_pesanan', $orderId)
            ->value('id_user');

        $this->actingAs(User::query()->findOrFail($userId))
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Diproses');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Diproses');
    }

    public function test_pending_and_unaccepted_capture_do_not_enable_shipping(): void
    {
        $pendingId = $this->createOrder('Pending', 'Diproses', 'Still Pending');
        $challengeId = $this->createOrder('Pending', 'Diproses', 'Capture Challenge');
        $settlementChallengeId = $this->createOrder(
            'Pending',
            'Diproses',
            'Settlement Challenge'
        );
        $acceptedCaptureId = $this->createOrder(
            'Pending',
            'Diproses',
            'Accepted Capture'
        );

        $this->notify($pendingId, 'pending', '201')->assertOk();
        $this->notify($challengeId, 'capture', '200', 'challenge')->assertOk();
        $this->notify($settlementChallengeId, 'settlement', '200', 'challenge')->assertOk();
        $this->notify($acceptedCaptureId, 'capture', '200', 'accept')->assertOk();

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pendingId,
            'status_bayar' => 'Pending',
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $challengeId,
            'status_bayar' => 'Pending',
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $settlementChallengeId,
            'status_bayar' => 'Pending',
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $acceptedCaptureId,
            'status_bayar' => 'Lunas',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertDontSee('Still Pending')
            ->assertDontSee('Capture Challenge')
            ->assertDontSee('Settlement Challenge')
            ->assertSee('Accepted Capture');
    }

    public function test_repeated_failure_notifications_restore_stock_only_once(): void
    {
        $orderId = $this->createOrder('Pending', 'Diproses', 'Failed Customer');
        $cancelledOrderId = $this->createOrder(
            'Pending',
            'Diproses',
            'Cancelled Customer'
        );
        $stockBefore = DB::table('produk_sepatu')
            ->where('id_produk', $this->productId)
            ->value('stok');

        $this->notify($orderId, 'deny', '202')->assertOk();
        $this->notify($orderId, 'deny', '202')->assertOk();
        $this->notify($cancelledOrderId, 'cancel', '200')->assertOk();

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $orderId,
            'status_bayar' => 'Gagal',
            'status_pengiriman' => 'Dibatalkan',
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $cancelledOrderId,
            'status_bayar' => 'Gagal',
            'status_pengiriman' => 'Dibatalkan',
        ]);
        $this->assertSame(
            $stockBefore + 4,
            (int) DB::table('produk_sepatu')
                ->where('id_produk', $this->productId)
                ->value('stok')
        );

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertDontSee('Failed Customer');
    }

    public function test_notification_rejects_invalid_signature_and_amount(): void
    {
        $orderId = $this->createOrder('Pending', 'Diproses', 'Signature Customer');
        $payload = $this->notificationPayload($orderId, 'settlement', '200');
        $payload['signature_key'] = str_repeat('0', 128);

        $this->postJson(route('midtrans.notification'), $payload)
            ->assertForbidden();

        $this->notify($orderId, 'settlement', '200', null, null, '200000.00')
            ->assertStatus(500);
        $this->notify($orderId, 'settlement', '200', null, null, '100000.001')
            ->assertStatus(500);

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $orderId,
            'status_bayar' => 'Pending',
        ]);
    }

    public function test_notification_uses_server_key_when_signature_key_is_missing(): void
    {
        $orderId = $this->createOrder(
            'Pending',
            'Diproses',
            'Server Key Fallback Customer'
        );
        config()->set('services.midtrans.signature_key', null);
        config()->set(
            'services.midtrans.server_key',
            'midtrans-test-server-key'
        );

        $notification = [
            'order_id' => 'STEPUP-'.$orderId,
            'status_code' => '200',
            'gross_amount' => '100000',
            'transaction_status' => 'settlement',
            'signature_key' => hash(
                'sha512',
                'STEPUP-'.$orderId.'200100000'
                .'midtrans-test-server-key'
            ),
        ];

        $this->postJson(
            route('midtrans.notification'),
            $notification
        )
            ->assertOk()
            ->assertJson([
                'message' => 'Notifikasi berhasil diproses.',
            ]);
    }

    public function test_order_detail_keeps_payment_information_without_manual_status_check(): void
    {
        $orderId = $this->createOrder('Pending', 'Diproses', 'Payment Details Customer');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Payment Details Customer')
            ->assertSee('Pending')
            ->assertSee('Transfer bank')
            ->assertSee('STEPUP-'.$orderId)
            ->assertDontSee('Periksa Status Pembayaran')
            ->assertDontSee('Pemeriksaan terakhir')
            ->assertDontSee('HTTP 403')
            ->assertDontSee('MIDTRANS_IS_PRODUCTION');

        $this->post('/admin/orders/'.$orderId.'/payment-status')
            ->assertNotFound();
    }

    private function notify(
        int $orderId,
        string $transactionStatus,
        string $statusCode,
        ?string $fraudStatus = null,
        ?string $transactionTime = null,
        string $grossAmount = '100000.00'
    ) {
        $payload = $this->notificationPayload(
            $orderId,
            $transactionStatus,
            $statusCode,
            $fraudStatus,
            $transactionTime,
            $grossAmount
        );

        return $this->postJson(route('midtrans.notification'), $payload);
    }

    private function notificationPayload(
        int $orderId,
        string $transactionStatus,
        string $statusCode,
        ?string $fraudStatus = null,
        ?string $transactionTime = null,
        string $grossAmount = '100000.00'
    ): array {
        $orderReference = 'STEPUP-'.$orderId;
        $payload = [
            'order_id' => $orderReference,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $transactionStatus,
        ];

        if ($fraudStatus !== null) {
            $payload['fraud_status'] = $fraudStatus;
        }

        if ($transactionTime !== null) {
            $payload['transaction_time'] = $transactionTime;
        }

        $payload['signature_key'] = hash(
            'sha512',
            $orderReference
                .$statusCode
                .$grossAmount
                .config('services.midtrans.signature_key')
        );

        return $payload;
    }

    private function createOrder(
        string $paymentStatus,
        string $shippingStatus,
        string $customerName
    ): int {
        $now = now();
        $email = strtolower(str_replace(' ', '-', $customerName))
            .'@example.test';
        $phone = '08'.str_pad((string) crc32($email), 10, '0', STR_PAD_LEFT);
        $userId = DB::table('users')->insertGetId([
            'nama' => $customerName,
            'email' => $email,
            'password' => 'password',
            'no_hp' => $phone,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $orderId = DB::table('pesanan')->insertGetId([
            'id_user' => $userId,
            'alamat_pengiriman' => 'Jl. StepUp No. 1',
            'tgl_pesanan' => $now->copy()->utc(),
            'total_harga' => 100000,
            'status_pengiriman' => $shippingStatus,
            'metode_bayar' => 'transfer_bank',
            'status_bayar' => $paymentStatus,
            'midtrans_order_id' => null,
            'snap_token' => 'snap-token-test',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('pesanan')
            ->where('id_pesanan', $orderId)
            ->update(['midtrans_order_id' => 'STEPUP-'.$orderId]);

        DB::table('detail_pesanan')->insert([
            'id_pesanan' => $orderId,
            'id_produk' => $this->productId,
            'ukuran' => '42',
            'warna' => 'Hitam',
            'jumlah' => 2,
            'harga_satuan' => 50000,
            'subtotal' => 100000,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $orderId;
    }
}
