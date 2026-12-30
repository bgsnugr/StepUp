<?php

namespace Tests\Feature;

use App\Models\Admin;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPaymentReportTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-24 12:00:00');

        $this->admin = Admin::create([
            'nama_admin' => 'Payment Report Admin',
            'email' => 'payment-report-admin@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_report_aggregates_only_midtrans_linked_orders_from_the_database(): void
    {
        $this->createPaymentOrder('Paid Customer', 'Lunas', 'transfer_bank', '2026-12-22 10:00:00', 150000);
        $this->createPaymentOrder('Pending Customer', 'Pending', 'ewallet', '2026-12-23 10:00:00', 80000);
        $this->createPaymentOrder('Failed Customer', 'Gagal', 'transfer_bank', '2026-12-23 11:00:00', 30000);
        $this->createPaymentOrder('Review Customer', 'Perlu Pemeriksaan', 'ewallet', '2026-12-24 10:00:00', 50000);
        $this->createPaymentOrder('COD Customer', 'Lunas', 'cod', '2026-12-24 11:00:00', 90000, false);

        $this->get(route('admin.payment-report.index', [
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-24',
        ]))
            ->assertOk()
            ->assertSee('ID transaksi eksternal')
            ->assertSee('Midtrans Order ID, bukan ID transaksi eksternal')
            ->assertSee('Paid Customer')
            ->assertDontSee('COD Customer')
            ->assertViewHas('summary', function ($summary) {
                return (int) $summary->total_transactions === 4
                    && (int) $summary->successful_transactions === 1
                    && (int) $summary->pending_transactions === 1
                    && (int) $summary->failed_transactions === 1
                    && (float) $summary->paid_amount === 150000.0;
            })
            ->assertViewHas('chartTransactionCounts', [1, 2, 1]);
    }

    public function test_filters_find_midtrans_order_and_stepup_order_ids_without_treating_them_as_external_ids(): void
    {
        $targetId = $this->createPaymentOrder(
            'Filtered Customer',
            'Pending',
            'ewallet',
            '2026-12-23 10:00:00',
            65000
        );
        $this->createPaymentOrder(
            'Other Customer',
            'Lunas',
            'transfer_bank',
            '2026-12-23 11:00:00',
            90000
        );

        $this->get(route('admin.payment-report.index', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-24',
            'payment_method' => 'ewallet',
            'payment_status' => 'Pending',
            'midtrans_order_id' => 'STEPUP-' . $targetId,
            'order_id' => '#SU-' . str_pad($targetId, 6, '0', STR_PAD_LEFT),
        ]))
            ->assertOk()
            ->assertSee('Filtered Customer')
            ->assertDontSee('Other Customer')
            ->assertViewHas('transactions', function ($transactions) use ($targetId) {
                return $transactions->total() === 1
                    && $transactions->getCollection()->first()->id_pesanan === $targetId;
            });
    }

    public function test_legacy_bank_transfer_orders_match_the_transfer_bank_filter(): void
    {
        $orderId = $this->createPaymentOrder(
            'Legacy Bank Customer',
            'Lunas',
            'bank_transfer',
            '2026-12-23 10:00:00',
            65000
        );

        $this->get(route('admin.payment-report.index', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-24',
            'payment_method' => 'transfer_bank',
        ]))
            ->assertOk()
            ->assertSee('Legacy Bank Customer')
            ->assertSee('Transfer bank')
            ->assertViewHas('transactions', function ($transactions) use ($orderId) {
                return $transactions->total() === 1
                    && $transactions->getCollection()->first()->id_pesanan === $orderId;
            });
    }

    public function test_detail_is_read_only_and_discloses_unavailable_external_and_settlement_data(): void
    {
        $orderId = $this->createPaymentOrder(
            'Detail Customer',
            'Lunas',
            'transfer_bank',
            '2026-12-22 09:30:00',
            125000
        );

        $this->get(route('admin.payment-report.show', $orderId))
            ->assertOk()
            ->assertDontSee('admin-back-button', false)
            ->assertSee('STEPUP-' . $orderId)
            ->assertSee('ID transaksi eksternal')
            ->assertSee('Tidak tersimpan di database')
            ->assertSee('Data settlement Midtrans')
            ->assertSee('Detail Customer');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $orderId,
            'status_bayar' => 'Lunas',
        ]);
    }

    public function test_csv_export_uses_active_filters_and_labels_stored_ids_accurately(): void
    {
        $orderId = $this->createPaymentOrder(
            'Export Customer',
            'Lunas',
            'transfer_bank',
            '2026-12-22 09:30:00',
            125000
        );
        $this->createPaymentOrder(
            'Excluded COD Customer',
            'Lunas',
            'cod',
            '2026-12-22 10:30:00',
            99000,
            false
        );

        $response = $this->get(route('admin.payment-report.export', [
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-24',
        ]));

        $response->assertOk()
            ->assertDownload('stepup-payment-gateway-20261222-20261224.csv');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('ID transaksi eksternal (tidak tersimpan)', $csv);
        $this->assertStringContainsString('Midtrans Order ID bukan ID transaksi eksternal', $csv);
        $this->assertStringContainsString('STEPUP-' . $orderId, $csv);
        $this->assertStringContainsString('Export Customer', $csv);
        $this->assertStringNotContainsString('Excluded COD Customer', $csv);
    }

    private function createPaymentOrder(
        string $customer,
        string $paymentStatus,
        string $paymentMethod,
        string $date,
        int $total,
        bool $midtransLinked = true
    ): int {
        $now = now();
        $slug = strtolower(str_replace(' ', '-', $customer));
        $userId = DB::table('users')->insertGetId([
            'nama' => $customer,
            'email' => $slug . '@example.test',
            'password' => 'password',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $orderId = DB::table('pesanan')->insertGetId([
            'id_user' => $userId,
            'tgl_pesanan' => $date,
            'total_harga' => $total,
            'metode_bayar' => $paymentMethod,
            'status_bayar' => $paymentStatus,
            'status_pengiriman' => 'Diproses',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($midtransLinked) {
            DB::table('pesanan')
                ->where('id_pesanan', $orderId)
                ->update(['midtrans_order_id' => 'STEPUP-' . $orderId]);
        }

        return $orderId;
    }
}
