<?php

namespace Tests\Feature;

use App\Models\Admin;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSalesReportTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private int $adminId;

    private int $brandId;

    private int $runnerId;

    private int $classicId;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-24 12:00:00');

        $this->admin = Admin::create([
            'nama_admin' => 'Sales Report Admin',
            'email' => 'sales-report-admin@example.test',
            'password' => 'password',
        ]);
        $this->adminId = $this->admin->id_admin;

        $this->brandId = DB::table('merk')->insertGetId([
            'nama_merk' => 'Report Brand',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->runnerId = $this->createProduct('Report Runner', 'report-runner');
        $this->classicId = $this->createProduct('Report Classic', 'report-classic');

        $this->actingAs($this->admin, 'admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_daily_report_counts_only_paid_orders_and_avoids_duplicate_revenue(): void
    {
        $this->createReportData();

        $this->get(route('admin.sales-report.index', [
            'period' => 'daily',
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-24',
        ]))
            ->assertOk()
            ->assertSee('Total Pendapatan')
            ->assertSee('Rata-rata Nilai Pesanan')
            ->assertViewHas('report', function ($report) {
                $runner = $report['top_products']->first();

                return (int) $report['summary']->order_count === 2
                    && (float) $report['summary']->total_revenue === 150000.0
                    && (int) $report['summary']->products_sold === 4
                    && (float) $report['summary']->average_order_value === 75000.0
                    && count($report['period_rows']) === 2
                    && $report['period_rows'][0]->products_sold === 3
                    && $runner->nama_sepatu === 'Report Runner'
                    && (int) $runner->units_sold === 3
                    && (float) $runner->product_revenue === 110000.0
                    && round((float) $runner->average_unit_price, 2) === 36666.67;
            });
    }

    public function test_monthly_report_aggregates_orders_units_and_revenue(): void
    {
        $this->createReportData();

        $this->get(route('admin.sales-report.index', [
            'period' => 'monthly',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-24',
        ]))
            ->assertOk()
            ->assertViewHas('report', function ($report) {
                return $report['chart_labels'] === ['Nov 2026', 'Des 2026']
                    && $report['chart_order_counts'] === [0, 2]
                    && $report['chart_product_counts'] === [0, 4]
                    && $report['chart_revenue'] === [0, 150000.0]
                    && count($report['period_rows']) === 1
                    && $report['period_rows'][0]->label === 'Des 2026';
            });
    }

    public function test_csv_export_uses_selected_period_and_real_report_values(): void
    {
        $this->createReportData();

        $response = $this->get(route('admin.sales-report.export', [
            'period' => 'daily',
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-24',
        ]));

        $response->assertOk()
            ->assertDownload('stepup-sales-report-20261222-20261224.csv');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('"Total pendapatan",150000', $csv);
        $this->assertStringContainsString('"Jumlah pesanan lunas",2', $csv);
        $this->assertStringContainsString('"Produk terjual",4', $csv);
        $this->assertStringContainsString('Report Runner', $csv);
        $this->assertStringNotContainsString('Pending Customer', $csv);
    }

    public function test_invalid_date_range_returns_validation_error(): void
    {
        $this->get(route('admin.sales-report.index', [
            'period' => 'daily',
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-22',
        ]))
            ->assertRedirect(route('admin.sales-report.index'))
            ->assertSessionHasErrors('end_date');
    }

    private function createReportData(): void
    {
        $this->createOrder(
            'Paid Customer One',
            'Lunas',
            'Dikirim',
            '2026-12-22 10:00:00',
            100000,
            [
                [$this->runnerId, 2, 30000, 60000],
                [$this->classicId, 1, 40000, 40000],
            ]
        );
        $this->createOrder(
            'Paid Customer Two',
            'Lunas',
            'Diproses',
            '2026-12-23 11:00:00',
            50000,
            [
                [$this->runnerId, 1, 50000, 50000],
            ]
        );
        $this->createOrder(
            'Pending Customer',
            'Pending',
            'Diproses',
            '2026-12-23 12:00:00',
            800000,
            [
                [$this->runnerId, 10, 80000, 800000],
            ]
        );
        $this->createOrder(
            'Failed Customer',
            'Gagal',
            'Dibatalkan',
            '2026-12-23 13:00:00',
            20000,
            [
                [$this->classicId, 1, 20000, 20000],
            ]
        );
        $this->createOrder(
            'Cancelled Paid Customer',
            'Lunas',
            'Dibatalkan',
            '2026-12-23 14:00:00',
            90000,
            [
                [$this->classicId, 2, 45000, 90000],
            ]
        );
    }

    private function createProduct(string $name, string $slug): int
    {
        return DB::table('produk_sepatu')->insertGetId([
            'id_merk' => $this->brandId,
            'id_admin' => $this->adminId,
            'nama_sepatu' => $name,
            'ukuran' => '42',
            'warna' => 'Hitam',
            'harga' => 100000,
            'stok' => 20,
            'slug' => $slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createOrder(
        string $customer,
        string $paymentStatus,
        string $shippingStatus,
        string $date,
        int $total,
        array $details
    ): void {
        $now = now();
        $customerSlug = strtolower(str_replace(' ', '-', $customer));
        $userId = DB::table('users')->insertGetId([
            'nama' => $customer,
            'email' => $customerSlug . '@example.test',
            'password' => 'password',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $orderId = DB::table('pesanan')->insertGetId([
            'id_user' => $userId,
            'tgl_pesanan' => $date,
            'total_harga' => $total,
            'status_pengiriman' => $shippingStatus,
            'status_bayar' => $paymentStatus,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($details as [$productId, $quantity, $unitPrice, $subtotal]) {
            DB::table('detail_pesanan')->insert([
                'id_pesanan' => $orderId,
                'id_produk' => $productId,
                'jumlah' => $quantity,
                'harga_satuan' => $unitPrice,
                'subtotal' => $subtotal,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
