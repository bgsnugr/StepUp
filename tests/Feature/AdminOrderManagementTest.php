<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private int $adminId;

    private int $merkId;

    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nama_admin' => 'Test Admin',
            'email' => 'admin-orders@example.test',
            'password' => 'password',
        ]);
        $this->adminId = $this->admin->id_admin;

        $this->merkId = DB::table('merk')->insertGetId([
            'nama_merk' => 'StepUp Order Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->productId = DB::table('produk_sepatu')->insertGetId([
            'id_merk' => $this->merkId,
            'id_admin' => $this->adminId,
            'nama_sepatu' => 'StepUp Trail',
            'ukuran' => '42',
            'warna' => 'Hitam',
            'harga' => 250000,
            'stok' => 20,
            'slug' => 'stepup-trail-order-test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    public function test_index_shows_four_summaries_and_separates_pending_from_processing(): void
    {
        $this->createOrder('Pending Customer', 'Pending', 'Diproses');
        $this->createOrder('Ready Customer', 'Lunas', 'Diproses');
        $this->createOrder('Shipped Customer', 'Lunas', 'Dikirim');
        $this->createOrder('Completed Customer', 'Lunas', 'Selesai');
        $this->createOrder('Cancelled Customer', 'Gagal', 'Dibatalkan');

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Total Pesanan')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Perlu Diproses')
            ->assertSee('COD atau Lunas, siap diproses')
            ->assertSee('Selesai')
            ->assertViewHas('summary', function ($summary) {
                return (int) $summary->total_pesanan === 5
                    && (int) $summary->menunggu_pembayaran === 1
                    && (int) $summary->perlu_diproses === 1
                    && (int) $summary->selesai === 1;
            });

        $this->get(route('admin.orders.index', ['order_status' => 'processing']))
            ->assertOk()
            ->assertSee('Ready Customer')
            ->assertDontSee('Pending Customer');

        $this->get(route('admin.orders.index', ['order_status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending Customer')
            ->assertDontSee('Ready Customer');
    }

    public function test_order_list_searches_and_filters_independent_fields(): void
    {
        $target = $this->createOrder(
            'Unique Customer',
            'Lunas',
            'Dikirim',
            '2026-12-21 17:00:00'
        );
        $other = $this->createOrder(
            'Other Customer',
            'Pending',
            'Diproses',
            '2026-12-23 10:00:00'
        );

        $this->get(route('admin.orders.index', [
            'order_number' => '#SU-'.str_pad($target, 6, '0', STR_PAD_LEFT),
        ]))
            ->assertOk()
            ->assertSee('Unique Customer')
            ->assertDontSee('Other Customer');

        $this->get(route('admin.orders.index', ['customer' => 'Unique']))
            ->assertOk()
            ->assertSee('Unique Customer')
            ->assertDontSee('Other Customer');

        $this->get(route('admin.orders.index', ['payment' => 'Pending']))
            ->assertOk()
            ->assertSee('Other Customer')
            ->assertDontSee('Unique Customer');

        $this->get(route('admin.orders.index', ['shipping' => 'Dikirim']))
            ->assertOk()
            ->assertSee('Unique Customer')
            ->assertDontSee('Other Customer');

        $this->get(route('admin.orders.index', ['date' => '2026-12-22']))
            ->assertOk()
            ->assertSee('Unique Customer')
            ->assertDontSee('Other Customer');

        $this->assertDatabaseHas('pesanan', ['id_pesanan' => $other]);
    }

    public function test_shipping_page_only_lists_paid_active_orders(): void
    {
        $unpaidId = $this->createOrder(
            'Unpaid Shipping Customer',
            'Pending',
            'Diproses'
        );
        $processingId = $this->createOrder(
            'Processing Shipping Customer',
            'Lunas',
            'Diproses'
        );
        $this->createOrder('Shipped Shipping Customer', 'Lunas', 'Dikirim');
        $this->createOrder('Completed Shipping Customer', 'Lunas', 'Selesai');
        $cancelledId = $this->createOrder(
            'Cancelled Shipping Customer',
            'Gagal',
            'Dibatalkan'
        );

        $this->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertSee('Processing Shipping Customer')
            ->assertSee('Shipped Shipping Customer')
            ->assertDontSee('Unpaid Shipping Customer')
            ->assertDontSee('Completed Shipping Customer')
            ->assertDontSee('Cancelled Shipping Customer')
            ->assertViewHas('summary', function ($summary) {
                return (int) $summary->total_pengiriman === 2
                    && (int) $summary->perlu_diproses === 1
                    && (int) $summary->sedang_dikirim === 1;
            });

        $this->get(route('admin.shipping.show', $processingId))
            ->assertOk()
            ->assertDontSee('admin-back-button', false)
            ->assertDontSee('data-admin-back', false)
            ->assertSee('Informasi Penerima')
            ->assertSee('Informasi Kurir')
            ->assertSee('Tanggal pengiriman')
            ->assertSee('Catatan pengiriman')
            ->assertSee('Belum tersedia pada skema database.');

        $this->get(route('admin.shipping.show', $unpaidId))
            ->assertNotFound();

        $this->get(route('admin.shipping.show', $cancelledId))
            ->assertNotFound();
    }

    public function test_order_pagination_keeps_applied_search_filters(): void
    {
        for ($index = 1; $index <= 11; $index++) {
            $this->createOrder(
                'Paginated Customer '.$index,
                'Lunas',
                'Dikirim'
            );
        }

        $this->get(route('admin.orders.index', [
            'customer' => 'Paginated',
            'payment' => 'Lunas',
        ]))
            ->assertOk()
            ->assertViewHas('pesanan', function ($orders) {
                return $orders->total() === 11
                    && $orders->count() === 10;
            })
            ->assertSee('customer=Paginated', false)
            ->assertSee('payment=Lunas', false);

        $this->get(route('admin.orders.index', [
            'customer' => 'Paginated',
            'payment' => 'Lunas',
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('Paginated Customer 1')
            ->assertDontSee('Paginated Customer 2');
    }

    public function test_order_detail_shows_customer_products_payment_and_shipping(): void
    {
        $orderId = $this->createOrder(
            'Detail Customer',
            'Lunas',
            'Dikirim',
            '2026-12-22 10:00:00',
            true
        );

        DB::table('pesanan')
            ->where('id_pesanan', $orderId)
            ->update([
                'resi' => 'RESI-STEPUP-123',
                'midtrans_order_id' => 'MIDTRANS-ORDER-123',
                'metode_bayar' => 'bank_transfer',
            ]);

        $this->get(route('admin.orders.show', $orderId))
            ->assertOk()
            ->assertDontSee('admin-back-button', false)
            ->assertDontSee('Kembali ke Pesanan')
            ->assertSee('Detail Customer')
            ->assertSee('detail-customer@example.test')
            ->assertSee(DB::table('users')
                ->where('email', 'detail-customer@example.test')
                ->value('no_hp'))
            ->assertSee('StepUp Trail')
            ->assertSee('42')
            ->assertSee('Hitam')
            ->assertSee('22 Desember 2026, 17:00 WIB')
            ->assertSee('2')
            ->assertSee('Rp250.000')
            ->assertSee('Rp500.000')
            ->assertSee('Lunas')
            ->assertSee('Dikirim')
            ->assertDontSee('Pemeriksaan terakhir')
            ->assertDontSee('Periksa Status Pembayaran')
            ->assertSee('Bank transfer')
            ->assertSee('Jl. StepUp No. 1')
            ->assertSee('RESI-STEPUP-123')
            ->assertSee('MIDTRANS-ORDER-123')
            ->assertSee('Tandai Selesai');

        $this->get(route('admin.shipping.show', $orderId))
            ->assertOk()
            ->assertSee('StepUp Trail')
            ->assertSee('RESI-STEPUP-123')
            ->assertSee('name="kurir"', false)
            ->assertSee('Tanggal pengiriman')
            ->assertSee('Tanggal dan catatan pengiriman belum tersedia pada skema database.');
    }

    public function test_shipping_requires_payment_and_preserves_the_payment_status(): void
    {
        $pendingId = $this->createOrder(
            'Pending Shipping Customer',
            'Pending',
            'Diproses'
        );

        $this->put(route('admin.orders.shipping.update', $pendingId), [
            'resi' => 'RESI-PENDING',
            'status_pengiriman' => 'Dikirim',
        ])->assertSessionHasErrors('status_pengiriman');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pendingId,
            'status_bayar' => 'Pending',
            'status_pengiriman' => 'Diproses',
            'resi' => null,
        ]);

        $paidId = $this->createOrder(
            'Paid Shipping Customer',
            'Lunas',
            'Diproses'
        );

        $userId = DB::table('pesanan')
            ->where('id_pesanan', $paidId)
            ->value('id_user');

        $this->put(route('admin.shipping.update', $paidId), [
            'resi' => 'RESI-PAID-123',
            'status_pengiriman' => 'Dikirim',
        ])->assertRedirect(route('admin.shipping.show', $paidId));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $paidId,
            'status_bayar' => 'Lunas',
            'status_pengiriman' => 'Dikirim',
            'resi' => 'RESI-PAID-123',
        ]);

        $this->actingAs(User::query()->findOrFail($userId))
            ->get(route('account.orders.show', $paidId))
            ->assertOk()
            ->assertSee('Dikirim')
            ->assertSee('RESI-PAID-123');

        $this->actingAs($this->admin, 'admin');
        $this->put(route('admin.shipping.update', $paidId), [
            'resi' => 'RESI-PAID-123',
            'status_pengiriman' => 'Selesai',
        ])->assertRedirect(route('admin.orders.show', $paidId));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $paidId,
            'status_bayar' => 'Lunas',
            'status_pengiriman' => 'Selesai',
        ]);

        $this->get(route('admin.orders.show', $paidId))
            ->assertOk()
            ->assertSee('Selesai');
    }

    public function test_order_detail_only_offers_completion_when_order_is_paid_shipped_and_has_receipt(): void
    {
        $eligibleId = $this->createOrder(
            'Complete Eligible Customer',
            'Lunas',
            'Dikirim'
        );
        DB::table('pesanan')
            ->where('id_pesanan', $eligibleId)
            ->update(['resi' => 'RESI-COMPLETE-123']);

        $this->get(route('admin.orders.show', $eligibleId))
            ->assertOk()
            ->assertSee('Tandai Selesai');

        $this->put(route('admin.orders.shipping.update', $eligibleId), [
            'resi' => 'RESI-COMPLETE-123',
            'status_pengiriman' => 'Selesai',
        ])->assertRedirect(route('admin.orders.show', $eligibleId));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $eligibleId,
            'status_bayar' => 'Lunas',
            'status_pengiriman' => 'Selesai',
            'resi' => 'RESI-COMPLETE-123',
        ]);

        $pendingId = $this->createOrder(
            'Complete Pending Customer',
            'Pending',
            'Dikirim'
        );
        DB::table('pesanan')
            ->where('id_pesanan', $pendingId)
            ->update(['resi' => 'RESI-PENDING-123']);

        $this->get(route('admin.orders.show', $pendingId))
            ->assertOk()
            ->assertDontSee('Tandai Selesai');

        $this->put(route('admin.orders.shipping.update', $pendingId), [
            'resi' => 'RESI-PENDING-123',
            'status_pengiriman' => 'Selesai',
        ])->assertSessionHasErrors('status_pengiriman');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pendingId,
            'status_bayar' => 'Pending',
            'status_pengiriman' => 'Dikirim',
        ]);
    }

    public function test_cancelled_orders_and_skipped_shipping_steps_are_rejected(): void
    {
        $cancelledId = $this->createOrder(
            'Cancelled Shipping Customer',
            'Gagal',
            'Dibatalkan'
        );

        $this->put(route('admin.orders.shipping.update', $cancelledId), [
            'resi' => 'RESI-CANCELLED',
            'status_pengiriman' => 'Dikirim',
        ])->assertSessionHasErrors('status_pengiriman');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $cancelledId,
            'status_bayar' => 'Gagal',
            'status_pengiriman' => 'Dibatalkan',
        ]);

        $paidId = $this->createOrder(
            'Skipped Step Customer',
            'Lunas',
            'Diproses'
        );

        $this->put(route('admin.orders.shipping.update', $paidId), [
            'resi' => 'RESI-SKIPPED',
            'status_pengiriman' => 'Selesai',
        ])->assertSessionHasErrors('status_pengiriman');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $paidId,
            'status_pengiriman' => 'Diproses',
        ]);
    }

    private function createOrder(
        string $customerName,
        string $paymentStatus,
        string $shippingStatus,
        string $orderDate = '2026-12-23 10:00:00',
        bool $withProduct = false
    ): int {
        $now = now();
        $emailSlug = strtolower(str_replace(' ', '-', $customerName));
        $phone = '08'.str_pad((string) crc32($emailSlug), 10, '0', STR_PAD_LEFT);
        $userId = DB::table('users')->insertGetId([
            'nama' => $customerName,
            'email' => $emailSlug.'@example.test',
            'password' => 'password',
            'no_hp' => $phone,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $orderId = DB::table('pesanan')->insertGetId([
            'id_user' => $userId,
            'alamat_pengiriman' => 'Jl. StepUp No. 1',
            'tgl_pesanan' => $orderDate,
            'total_harga' => $withProduct ? 500000 : 100000,
            'status_pengiriman' => $shippingStatus,
            'status_bayar' => $paymentStatus,
            'metode_bayar' => 'bank_transfer',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($withProduct) {
            DB::table('detail_pesanan')->insert([
                'id_pesanan' => $orderId,
                'id_produk' => $this->productId,
                'jumlah' => 2,
                'harga_satuan' => 250000,
                'subtotal' => 500000,
                'ukuran' => '42',
                'warna' => 'Hitam',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $orderId;
    }
}
