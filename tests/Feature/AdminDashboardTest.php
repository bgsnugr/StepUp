<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-23 12:00:00');

        $admin = Admin::create([
            'nama_admin' => 'Test Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($admin, 'admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_uses_paid_orders_for_revenue_and_top_sellers(): void
    {
        $ids = $this->createSalesData();

        $response = $this->get(route('admin.dashboard', [
            'period' => 'daily',
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-23',
        ]));

        $response->assertOk()
            ->assertSee('Rp100.000')
            ->assertSee('Nike Runner')
            ->assertSee('Dikirim')
            ->assertSee(route('admin.orders.show', $ids['paidOrder']), false)
            ->assertSee('const values = [100000,0];', false)
            ->assertViewHas('totalPendapatan', fn ($total) => (float) $total === 100000.0);
    }

    public function test_dashboard_supports_monthly_sales_chart_filtering(): void
    {
        $this->createSalesData();

        $this->get(route('admin.dashboard', [
            'period' => 'monthly',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-23',
        ]))
            ->assertOk()
            ->assertSee('const labels = ["Nov 2026","Des 2026"];', false)
            ->assertSee('const values = [0,100000];', false);
    }

    public function test_dashboard_displays_order_times_in_western_indonesia_time(): void
    {
        $this->createSalesData();

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('22 Desember 2026, 17:00 WIB');
    }

    public function test_order_date_cast_keeps_utc_storage_and_returns_jakarta_time(): void
    {
        $pesanan = new Pesanan;
        $pesanan->tgl_pesanan = Carbon::parse(
            '2026-12-28 21:10:00',
            'Asia/Jakarta'
        );

        $this->assertSame(
            '2026-12-28 14:10:00',
            $pesanan->getAttributes()['tgl_pesanan']
        );
        $this->assertSame(
            '2026-12-28 21:10:00 +07:00',
            $pesanan->tgl_pesanan->format('Y-m-d H:i:s P')
        );
    }

    public function test_dashboard_filters_utc_order_dates_by_wib_calendar_day(): void
    {
        $ids = $this->createSalesData();
        DB::table('pesanan')
            ->where('id_pesanan', $ids['paidOrder'])
            ->update(['tgl_pesanan' => '2026-12-21 17:00:00']);

        $this->get(route('admin.dashboard', [
            'period' => 'daily',
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-22',
        ]))
            ->assertOk()
            ->assertSee('const values = [100000];', false);
    }

    public function test_invalid_dashboard_date_ranges_return_validation_errors(): void
    {
        $this->get(route('admin.dashboard', [
            'period' => 'daily',
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-22',
        ]))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('end_date');
    }

    private function createSalesData(): array
    {
        $now = now();
        $userId = DB::table('users')->insertGetId([
            'nama' => 'Test Customer',
            'email' => 'customer@example.test',
            'password' => 'password',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $adminId = Admin::query()->value('id_admin');
        $merkId = DB::table('merk')->insertGetId([
            'nama_merk' => 'Test Brand',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $productIds = [];
        foreach (['Nike Runner', 'StepUp Classic'] as $index => $name) {
            $productIds[] = DB::table('produk_sepatu')->insertGetId([
                'id_merk' => $merkId,
                'id_admin' => $adminId,
                'nama_sepatu' => $name,
                'ukuran' => '40',
                'warna' => 'Hitam',
                'harga' => 250000,
                'stok' => 10,
                'slug' => 'test-shoe-' . $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $paidOrderId = DB::table('pesanan')->insertGetId([
            'id_user' => $userId,
            'tgl_pesanan' => '2026-12-22 10:00:00',
            'total_harga' => 100000,
            'status_pengiriman' => 'Dikirim',
            'status_bayar' => 'Lunas',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $pendingOrderId = DB::table('pesanan')->insertGetId([
            'id_user' => $userId,
            'tgl_pesanan' => '2026-12-23 10:00:00',
            'total_harga' => 900000,
            'status_pengiriman' => 'Diproses',
            'status_bayar' => 'Pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('pesanan')->insert([
            'id_user' => $userId,
            'tgl_pesanan' => '2026-12-23 11:00:00',
            'total_harga' => 700000,
            'status_pengiriman' => 'Dibatalkan',
            'status_bayar' => 'Lunas',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            [$paidOrderId, $productIds[0], 2],
            [$paidOrderId, $productIds[1], 1],
            [$pendingOrderId, $productIds[1], 9],
        ] as [$orderId, $productId, $quantity]) {
            DB::table('detail_pesanan')->insert([
                'id_pesanan' => $orderId,
                'id_produk' => $productId,
                'jumlah' => $quantity,
                'harga_satuan' => 100000,
                'subtotal' => 100000 * $quantity,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return ['paidOrder' => $paidOrderId];
    }
}
