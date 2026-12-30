<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CodShippingFlowTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nama_admin' => 'COD Test Admin',
            'email' => 'cod-admin@example.test',
            'password' => 'password',
        ]);

        $merkId = DB::table('merk')->insertGetId([
            'nama_merk' => 'COD Test Brand',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->productId = DB::table('produk_sepatu')->insertGetId([
            'id_merk' => $merkId,
            'id_admin' => $this->admin->id_admin,
            'nama_sepatu' => 'COD Test Shoe',
            'ukuran' => '42',
            'warna' => 'Hitam',
            'harga' => 50000,
            'stok' => 20,
            'slug' => 'cod-test-shoe',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_checkout_cod_can_ship_while_pending_and_payment_is_confirmed_separately(): void
    {
        $customer = $this->createCustomer('COD Checkout Customer');

        $this->actingAs($customer)
            ->withSession([
                'cart' => [[
                    'product_id' => $this->productId,
                    'price' => 50000,
                    'quantity' => 1,
                    'size' => '42',
                    'color' => 'Hitam',
                ]],
                'checkout.metode_bayar' => 'cod',
            ])
            ->post(route('checkout.place'))
            ->assertRedirect();

        $pesanan = DB::table('pesanan')
            ->where('id_user', $customer->id_user)
            ->first();

        $this->assertNotNull($pesanan);
        $this->assertSame('cod', $pesanan->metode_bayar);
        $this->assertSame('Pending', $pesanan->status_bayar);
        $this->assertSame('Diproses', $pesanan->status_pengiriman);
        $expectedOrderTime = Carbon::parse(
            $pesanan->tgl_pesanan,
            'UTC'
        )
            ->setTimezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y, H:i').' WIB';

        $this->actingAs($customer)
            ->get(route('checkout.success', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Pesanan Berhasil Dibuat!')
            ->assertSee($expectedOrderTime)
            ->assertSee('COD Test Shoe')
            ->assertSee('Ukuran: 42')
            ->assertSee('Warna: Hitam')
            ->assertSee('Jumlah: 1')
            ->assertSee('Rp 50.000')
            ->assertSee('COD');

        $this->assertSame(
            1,
            DB::table('pesanan')->where('id_user', $customer->id_user)->count()
        );
        $this->assertSame(
            19,
            (int) DB::table('produk_sepatu')
                ->where('id_produk', $this->productId)
                ->value('stok')
        );

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertSee('COD Checkout Customer')
            ->assertSee('COD');

        $this->get(route('admin.shipping.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('COD')
            ->assertSee('Pending')
            ->assertSee('Pembaruan Pengiriman')
            ->assertSee('Isi resi sebelum mengirim');

        $this->put(route('admin.shipping.update', $pesanan->id_pesanan), [
            'kurir' => 'JNE',
            'resi' => 'COD-RESI-0001',
            'status_pengiriman' => 'Dikirim',
        ])->assertRedirect(route('admin.shipping.show', $pesanan->id_pesanan));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'metode_bayar' => 'cod',
            'status_bayar' => 'Pending',
            'status_pengiriman' => 'Dikirim',
            'kurir' => 'JNE',
            'resi' => 'COD-RESI-0001',
        ]);

        $this->put(route('admin.orders.shipping.update', $pesanan->id_pesanan), [
            'resi' => 'COD-RESI-0001',
            'status_pengiriman' => 'Selesai',
        ])->assertSessionHasErrors('status_pengiriman');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status_bayar' => 'Pending',
            'status_pengiriman' => 'Dikirim',
        ]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Pending')
            ->assertSee('Dikirim')
            ->assertSee($expectedOrderTime);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.orders.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Konfirmasi Pembayaran COD')
            ->assertSee('confirm(');

        $this->post(route(
            'admin.orders.cod-payment.confirm',
            $pesanan->id_pesanan
        ))
            ->assertRedirect(route('admin.orders.show', $pesanan->id_pesanan))
            ->assertSessionHas('success', 'Pembayaran COD berhasil dikonfirmasi.');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status_bayar' => 'Lunas',
            'status_pengiriman' => 'Dikirim',
            'kurir' => 'JNE',
            'resi' => 'COD-RESI-0001',
        ]);

        $paidAt = DB::table('pesanan')
            ->where('id_pesanan', $pesanan->id_pesanan)
            ->value('paid_at');
        $this->assertNotNull($paidAt);

        $this->put(route('admin.orders.shipping.update', $pesanan->id_pesanan), [
            'resi' => 'COD-RESI-0001',
            'status_pengiriman' => 'Selesai',
        ])->assertRedirect(route('admin.orders.show', $pesanan->id_pesanan));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status_bayar' => 'Lunas',
            'status_pengiriman' => 'Selesai',
            'paid_at' => $paidAt,
        ]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Selesai');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertDontSee('COD Checkout Customer');
    }

    public function test_shipping_list_uses_cod_and_midtrans_eligibility_without_duplicates(): void
    {
        $this->createOrder('cod', 'Pending', 'Diproses', 'COD Ready');
        $this->createOrder('cod', 'Pending', 'Dikirim', 'COD Shipped');
        $this->createOrder('cod', 'Pending', 'Dibatalkan', 'COD Cancelled');
        $this->createOrder('cod', 'Pending', 'Selesai', 'COD Completed');
        $this->createOrder('transfer_bank', 'Pending', 'Diproses', 'Bank Pending');
        $this->createOrder('ewallet', 'Pending', 'Dikirim', 'Wallet Pending');
        $this->createOrder('transfer_bank', 'Lunas', 'Diproses', 'Bank Paid');
        $this->createOrder('ewallet', 'Lunas', 'Dikirim', 'Wallet Paid');
        $this->createOrder('transfer_bank', 'Gagal', 'Dibatalkan', 'Bank Failed');

        for ($index = 1; $index <= 8; $index++) {
            $this->createOrder(
                'cod',
                'Pending',
                'Diproses',
                'Extra COD '.$index
            );
        }

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertSee('Bank Paid')
            ->assertSee('Wallet Paid')
            ->assertSee('Extra COD 8')
            ->assertDontSee('COD Cancelled')
            ->assertDontSee('COD Completed')
            ->assertDontSee('Bank Pending')
            ->assertDontSee('Wallet Pending')
            ->assertDontSee('Bank Failed')
            ->assertViewHas('summary', function ($summary) {
                return (int) $summary->total_pengiriman === 12
                    && (int) $summary->perlu_diproses === 10
                    && (int) $summary->sedang_dikirim === 2;
            })
            ->assertViewHas('pesanan', function ($pesanan) {
                $ids = $pesanan->getCollection()->pluck('id_pesanan');

                return $pesanan->total() === 12
                    && $ids->unique()->count() === $ids->count();
            });

        $this->get(route('admin.shipping.index', ['status' => 'Dikirim']))
            ->assertOk()
            ->assertSee('COD Shipped')
            ->assertSee('Wallet Paid')
            ->assertDontSee('COD Ready')
            ->assertViewHas('pesanan', function ($pesanan) {
                return $pesanan->total() === 2;
            });

        $this->get(route('admin.shipping.index', ['search' => 'COD Ready']))
            ->assertOk()
            ->assertSee('COD Ready')
            ->assertViewHas('pesanan', function ($pesanan) {
                return $pesanan->total() === 1;
            });

        $this->get(route('admin.shipping.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('COD Ready')
            ->assertSee('COD Shipped')
            ->assertViewHas('pesanan', function ($pesanan) {
                return $pesanan->total() === 12
                    && $pesanan->currentPage() === 2
                    && $pesanan->count() === 2;
            });
    }

    public function test_cod_confirmation_is_admin_only_and_rejects_non_cod_or_cancelled_orders(): void
    {
        $bankOrderId = $this->createOrder(
            'transfer_bank',
            'Pending',
            'Diproses',
            'Pending Bank'
        );
        $cancelledCodId = $this->createOrder(
            'cod',
            'Pending',
            'Dibatalkan',
            'Cancelled COD'
        );

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.orders.show', $bankOrderId))
            ->assertOk()
            ->assertDontSee('Konfirmasi Pembayaran COD');

        $this->post(route(
            'admin.orders.cod-payment.confirm',
            $bankOrderId
        ))->assertSessionHasErrors('status_bayar');

        $this->post(route(
            'admin.orders.cod-payment.confirm',
            $cancelledCodId
        ))->assertSessionHasErrors('status_bayar');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $bankOrderId,
            'status_bayar' => 'Pending',
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $cancelledCodId,
            'status_bayar' => 'Pending',
            'status_pengiriman' => 'Dibatalkan',
        ]);

        auth('admin')->logout();
        $this->post(route(
            'admin.orders.cod-payment.confirm',
            $bankOrderId
        ))->assertRedirect(route('admin.login'));
    }

    private function createCustomer(string $name): User
    {
        $now = now();
        $email = strtolower(str_replace(' ', '-', $name)).'@example.test';
        $phone = '08'.str_pad((string) crc32($email), 10, '0', STR_PAD_LEFT);
        $userId = DB::table('users')->insertGetId([
            'nama' => $name,
            'email' => $email,
            'password' => 'password',
            'no_hp' => $phone,
            'alamat' => 'Jl. StepUp No. 1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::query()->findOrFail($userId);
    }

    private function createOrder(
        string $method,
        string $paymentStatus,
        string $shippingStatus,
        string $customerName
    ): int {
        $customer = $this->createCustomer($customerName);
        $now = now();

        return DB::table('pesanan')->insertGetId([
            'id_user' => $customer->id_user,
            'alamat_pengiriman' => 'Jl. StepUp No. 1',
            'tgl_pesanan' => $now->copy()->utc(),
            'total_harga' => 100000,
            'status_pengiriman' => $shippingStatus,
            'metode_bayar' => $method,
            'status_bayar' => $paymentStatus,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
